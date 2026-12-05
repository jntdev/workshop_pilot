<?php

namespace App\Services\Commandes;

use App\Enums\CommandeStatut;
use App\Mail\CommandeStatutMail;
use App\Models\Client;
use App\Models\Commande;
use App\Models\CommandeBonLivraison;
use App\Models\CommandeChangementStatut;
use App\Models\CommandeFacture;
use App\Models\CommandeSuivi;
use App\Models\User;
use App\Services\Kpis\MonthlyKpiUpdater;
use Carbon\CarbonInterface;
use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Change le statut d'une demande de commande du site public.
 *
 * Côté site, seuls `statut`, `total_confirme` et `updated_at` sont écrits (contrat de `documentation.md`).
 * Les deux bases n'ont pas de transaction commune : le suivi et l'historique du backoffice sont écrits dans une
 * transaction qui englobe l'écriture côté site, pour qu'un échec côté site ne laisse rien côté backoffice.
 * L'e-mail au client part après coup : son échec ne défait pas le changement de statut.
 *
 * Entrer dans un statut « vendu » (réglée, commandée, prête, retirée) date la vente et retient le montant dû :
 * la marge est comptée ce mois-là dans le KPI Web du dashboard. En sortir (retour à nouvelle, confirmée ou annulée)
 * la retire.
 *
 * Le passage d'un statut non vendu à un statut vendu émet la facture (informations client exigées) s'il n'y en a pas
 * encore ; elle est déposée dans « Mon compte » du site et jointe à l'e-mail « Réglée ». En sortir avec une facture émise signale qu'un avoir est à établir
 * (fait à la main pour l'instant) ; y revenir lève ce signalement et garde la même facture.
 *
 * « Prête à retirer » et « Retirée » exigent la réception complète (numéros de série des vélos et des batteries,
 * relevés à l'arrivée des vélos). Le passage à « Retirée » émet le bon de livraison, avec ces numéros.
 */
class CommandeStatutUpdater
{
    public function __construct(
        private ClientRapprocheur $clientRapprocheur,
        private MonthlyKpiUpdater $kpiUpdater,
        private EmissionFactureCommande $emissionFacture,
        private ReceptionCommande $reception,
        private EmissionBonLivraison $emissionBonLivraison,
        private DepotFactureSite $depotFactureSite,
    ) {}

    /**
     * @param  array{total_confirme?: int|null, delai_semaines?: int|null, client_id?: int|null, client?: array{prenom: string, nom: string}|null, facture?: array<string, mixed>|null, reception?: list<array<string, mixed>>|null}  $donnees
     * @return array{changement: CommandeChangementStatut, email_envoye: bool|null, facture: CommandeFacture|null, bon_livraison: CommandeBonLivraison|null}
     */
    public function changer(Commande $commande, CommandeStatut $nouveauStatut, User $user, array $donnees = []): array
    {
        $ancienStatut = $commande->statut;
        $moisDeVenteAvant = null;
        $commande->loadMissing(['facture', 'bonLivraison']);
        $doitEmettreFacture = $nouveauStatut->estVendue() && ! $ancienStatut->estVendue() && $commande->facture === null;
        $doitEmettreBonLivraison = $nouveauStatut === CommandeStatut::Retiree && $commande->bonLivraison === null;

        if ($doitEmettreFacture && empty($donnees['facture'])) {
            throw ValidationException::withMessages([
                'facture' => 'Renseignez les informations de facturation : la facture est émise au passage à ce statut.',
            ]);
        }

        $changement = DB::transaction(function () use ($commande, $nouveauStatut, $ancienStatut, $user, $donnees, $doitEmettreFacture, $doitEmettreBonLivraison, &$moisDeVenteAvant) {
            $this->verifierReception($commande, $nouveauStatut, $donnees['reception'] ?? null, $user);

            if ($nouveauStatut === CommandeStatut::Confirmee) {
                $this->enregistrerConfirmation($commande, $donnees);
            }

            $moisDeVenteAvant = $this->enregistrerVente($commande, $nouveauStatut);

            if ($doitEmettreFacture) {
                $commande->setRelation('facture', $this->emissionFacture->emettre($commande, $donnees['facture'], $user));
            }

            $this->signalerAvoir($commande->facture, $nouveauStatut);

            if ($doitEmettreBonLivraison) {
                $commande->setRelation('bonLivraison', $this->emissionBonLivraison->emettre($commande, $user));
            }

            $changement = CommandeChangementStatut::query()->create([
                'commande_id' => $commande->id,
                'ancien_statut' => $ancienStatut,
                'nouveau_statut' => $nouveauStatut,
                'user_id' => $user->id,
            ]);

            $commande->forceFill(['statut' => $nouveauStatut])->save();

            return $changement;
        });

        $this->kpiUpdater->rebuildWebKpiForDate($moisDeVenteAvant);
        $this->kpiUpdater->rebuildWebKpiForDate($commande->suivi?->vendue_le);

        if ($doitEmettreFacture) {
            $this->archiverPdf(fn () => $this->emissionFacture->archiverPdf($commande->facture));
            $this->depotFactureSite->tenterDeposer($commande->facture);
        }

        if ($doitEmettreBonLivraison) {
            $this->archiverPdf(fn () => $this->emissionBonLivraison->archiverPdf($commande->bonLivraison));
        }

        $emailEnvoye = null;

        if ($nouveauStatut->notifieLeClient()) {
            $emailEnvoye = $this->envoyerEmail($commande, $nouveauStatut);

            if ($emailEnvoye) {
                $changement->update(['email_client_envoye_le' => now()]);
            }
        }

        return [
            'changement' => $changement,
            'email_envoye' => $emailEnvoye,
            'facture' => $commande->facture,
            'bon_livraison' => $commande->bonLivraison,
        ];
    }

    /**
     * Enregistre la réception saisie dans la fenêtre (tant que le bon de livraison n'est pas émis), puis exige qu'elle
     * soit complète pour « Prête à retirer » et « Retirée ».
     *
     * @param  list<array<string, mixed>>|null  $reception
     */
    private function verifierReception(Commande $commande, CommandeStatut $nouveauStatut, ?array $reception, User $user): void
    {
        if (! empty($reception) && $commande->bonLivraison === null) {
            $this->reception->enregistrer($commande, $reception, $user);
        }

        if (! in_array($nouveauStatut, [CommandeStatut::Prete, CommandeStatut::Retiree], true)) {
            return;
        }

        $manquants = $this->reception->manquants($commande);

        if ($manquants !== []) {
            throw ValidationException::withMessages([
                'reception' => 'Numéros à saisir avant « '.$nouveauStatut->label().' » : '.implode(' ; ', $manquants).'.',
            ]);
        }
    }

    /**
     * Une facture émise ne s'annule que par un avoir : on le signale quand la commande sort des statuts vendus,
     * et on lève le signalement si elle y revient (la facture d'origine reste alors valable).
     */
    private function signalerAvoir(?CommandeFacture $facture, CommandeStatut $nouveauStatut): void
    {
        if ($facture === null) {
            return;
        }

        if (! $nouveauStatut->estVendue() && $facture->avoir_a_etablir_le === null) {
            $facture->forceFill(['avoir_a_etablir_le' => now()])->save();
        } elseif ($nouveauStatut->estVendue() && $facture->avoir_a_etablir_le !== null) {
            $facture->forceFill(['avoir_a_etablir_le' => null])->save();
        }
    }

    /**
     * Les PDF se produisent après la validation : en cas d'échec, le document existe et son PDF sera produit à la demande.
     *
     * @param  Closure(): string  $archivage
     */
    private function archiverPdf(Closure $archivage): void
    {
        try {
            $archivage();
        } catch (Throwable $exception) {
            report($exception);
        }
    }

    /**
     * Date la vente en entrant dans un statut « vendu », l'annule en en sortant. Rien ne change d'un statut vendu à
     * un autre (réglée → commandée → prête → retirée) : la marge reste comptée au mois du passage à « Réglée ».
     *
     * @return CarbonInterface|null Ancienne date de vente si elle vient d'être annulée (mois à recalculer)
     */
    private function enregistrerVente(Commande $commande, CommandeStatut $nouveauStatut): ?CarbonInterface
    {
        $suivi = $commande->suivi ?? CommandeSuivi::query()->firstOrNew(['commande_id' => $commande->id]);
        $commande->setRelation('suivi', $suivi);

        if ($nouveauStatut->estVendue() && $suivi->vendue_le === null) {
            $suivi->fill(['vendue_le' => now(), 'montant_vendu_ttc' => $commande->montantDu()])->save();

            return null;
        }

        if (! $nouveauStatut->estVendue() && $suivi->vendue_le !== null) {
            $ancienneDate = $suivi->vendue_le;
            $suivi->fill(['vendue_le' => null, 'montant_vendu_ttc' => null])->save();

            return $ancienneDate;
        }

        return null;
    }

    /**
     * @param  array{total_confirme?: int|null, delai_semaines?: int|null, client_id?: int|null, client?: array{prenom: string, nom: string}|null}  $donnees
     */
    private function enregistrerConfirmation(Commande $commande, array $donnees): void
    {
        $commande->forceFill(['total_confirme' => $donnees['total_confirme'] ?? $commande->total]);

        $suivi = CommandeSuivi::query()->firstOrNew(['commande_id' => $commande->id]);

        if (array_key_exists('delai_semaines', $donnees)) {
            $suivi->delai_semaines = $donnees['delai_semaines'];
        }

        $suivi->client_id = $this->clientPourConfirmation($commande, $suivi, $donnees)->id;
        $suivi->save();

        $commande->setRelation('suivi', $suivi);
    }

    /**
     * Fiche choisie dans la fenêtre de confirmation, ou fiche à créer avec l'identité saisie ; à défaut, fiche déjà
     * rattachée, puis rapprochement automatique, puis création avec l'identité proposée.
     *
     * @param  array{client_id?: int|null, client?: array{prenom: string, nom: string}|null}  $donnees
     */
    private function clientPourConfirmation(Commande $commande, CommandeSuivi $suivi, array $donnees): Client
    {
        if (! empty($donnees['client_id'])) {
            return Client::query()->findOrFail($donnees['client_id']);
        }

        if (! empty($donnees['client'])) {
            return $this->clientRapprocheur->creer($commande, $donnees['client']['prenom'], $donnees['client']['nom']);
        }

        if ($suivi->client_id !== null && ($clientRattache = Client::query()->find($suivi->client_id)) !== null) {
            return $clientRattache;
        }

        if (($clientTrouve = $this->clientRapprocheur->trouver($commande)) !== null) {
            return $clientTrouve;
        }

        $identite = $this->clientRapprocheur->proposerIdentite($commande->nom);

        return $this->clientRapprocheur->creer($commande, $identite['prenom'], $identite['nom']);
    }

    private function envoyerEmail(Commande $commande, CommandeStatut $statut): bool
    {
        $commande->loadMissing(['articles', 'paiements', 'suivi', 'facture']);

        try {
            Mail::to($commande->email)
                ->locale(CommandeStatutMail::localePour($commande))
                ->send(new CommandeStatutMail($commande, $statut));

            return true;
        } catch (Throwable $exception) {
            report($exception);

            return false;
        }
    }
}
