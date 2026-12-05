<?php

namespace App\Services\Commandes;

use App\Models\Commande;
use App\Models\CommandeArticle;
use App\Models\CommandeFacture;
use App\Models\CommandePaiement;
use App\Models\User;
use App\Services\Facturation\IdentiteVendeur;
use App\Services\Facturation\NumerotationFactures;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;

/**
 * Émet la facture d'une commande web : numéro dans la série commune avec l'atelier, instantané figé de toutes les
 * mentions obligatoires (voir features/30-commande-site-public/03-facture-mentions-legales.md), puis PDF archivé.
 * La facture est en français, quelle que soit la langue du client.
 */
class EmissionFactureCommande
{
    private const DISQUE = 'local';

    public function __construct(
        private NumerotationFactures $numerotation,
        private CalculRentabilite $calculRentabilite,
        private IdentiteVendeur $identiteVendeur,
    ) {}

    /**
     * À appeler dans une transaction (le numéro est attribué sous verrou jusqu'à sa validation).
     *
     * @param  array{nom: string, adresse?: string|null, adresse_masquee?: bool, professionnel?: bool, raison_sociale?: string|null, siren?: string|null, tva?: string|null}  $client
     */
    public function emettre(Commande $commande, array $client, User $user): CommandeFacture
    {
        $commande->loadMissing(['articles', 'paiements', 'suivi.client']);

        $tauxTva = $this->calculRentabilite->tauxTva();
        $lignes = $this->lignes($commande, $tauxTva);
        $totalTtc = (float) $commande->montantDu();
        $totalHt = round(array_sum(array_column($lignes, 'total_ht')), 2);
        $totalTva = round($totalTtc - $totalHt, 2);
        $paiements = $commande->paiements->map(fn (CommandePaiement $paiement) => [
            'date' => $paiement->paid_at->toDateString(),
            'mode' => $paiement->method->label(),
            'montant' => round((float) $paiement->amount, 2),
        ])->values()->all();
        $emiseLe = now();
        $clientFige = $this->client($commande, $client);

        $facture = CommandeFacture::query()->create([
            'commande_id' => $commande->id,
            'numero' => $this->numerotation->attribuer($emiseLe),
            'emise_le' => $emiseLe,
            'client_id' => $commande->suivi?->client_id,
            'user_id' => $user->id,
            'total_ht' => $totalHt,
            'total_tva' => $totalTva,
            'total_ttc' => $totalTtc,
            'instantane' => [
                'vendeur' => $this->identiteVendeur->instantane(),
                'client' => $clientFige,
                'commande' => [
                    'numero' => $commande->numero,
                    'date' => $commande->created_at?->toDateString(),
                ],
                'lignes' => $lignes,
                'tva' => [['taux' => $tauxTva, 'base_ht' => $totalHt, 'montant' => $totalTva]],
                'paiements' => $paiements,
                'total_regle' => round(array_sum(array_column($paiements, 'montant')), 2),
                'mentions' => $this->mentions($clientFige['professionnel'], $emiseLe->toDateString()),
            ],
        ]);

        $this->completerFicheClient($commande, $clientFige);

        return $facture;
    }

    /**
     * Contenu du PDF : le fichier archivé à l'émission, ou le PDF produit depuis l'instantané s'il manque.
     */
    public function contenuPdf(CommandeFacture $facture): string
    {
        if ($facture->pdf_chemin !== null && Storage::disk(self::DISQUE)->exists($facture->pdf_chemin)) {
            return Storage::disk(self::DISQUE)->get($facture->pdf_chemin);
        }

        return $this->archiverPdf($facture);
    }

    public function archiverPdf(CommandeFacture $facture): string
    {
        $contenu = Pdf::loadView('pdf.commande-facture', ['facture' => $facture])->output();
        $chemin = 'factures/commandes/'.$facture->emise_le->format('Y').'/facture-'.$facture->numero.'.pdf';

        Storage::disk(self::DISQUE)->put($chemin, $contenu);
        $facture->forceFill(['pdf_chemin' => $chemin])->save();

        return $contenu;
    }

    public function nomFichier(CommandeFacture $facture): string
    {
        return 'facture-'.$facture->numero.'.pdf';
    }

    /**
     * Une ligne par article (prix TTC du site ramené en HT), plus une ligne d'écart si le prix confirmé diffère du
     * total demandé : « Remise accordée » s'il est inférieur, « Ajustement de prix » s'il est supérieur.
     *
     * @return list<array{designation: string, details: list<string>, reference: string|null, quantite: int, prix_unitaire_ht: float, taux_tva: float, total_ht: float, total_ttc: float}>
     */
    private function lignes(Commande $commande, float $tauxTva): array
    {
        $diviseur = 1 + $tauxTva / 100;

        $lignes = $commande->articles->map(function (CommandeArticle $article) use ($diviseur, $tauxTva) {
            $details = array_values(array_filter([
                implode(' · ', $article->resume ?: ($article->details ?? [])),
                $article->options ? 'Options choisies : '.implode(' ; ', $article->options) : null,
            ]));
            $totalTtc = (float) ($article->prix * $article->quantite);

            return [
                'designation' => $article->velo,
                'details' => $details,
                'reference' => $article->immat,
                'quantite' => $article->quantite,
                'prix_unitaire_ht' => round($article->prix / $diviseur, 2),
                'taux_tva' => $tauxTva,
                'total_ht' => round($totalTtc / $diviseur, 2),
                'total_ttc' => $totalTtc,
            ];
        })->values()->all();

        $ecartTtc = (float) ($commande->montantDu() - $commande->total);

        if ($ecartTtc !== 0.0) {
            $ecartHt = round($ecartTtc / $diviseur, 2);
            $lignes[] = [
                'designation' => $ecartTtc < 0 ? 'Remise accordée' : 'Ajustement de prix (configuration confirmée)',
                'details' => [],
                'reference' => null,
                'quantite' => 1,
                'prix_unitaire_ht' => $ecartHt,
                'taux_tva' => $tauxTva,
                'total_ht' => $ecartHt,
                'total_ttc' => $ecartTtc,
            ];
        }

        return $lignes;
    }

    /**
     * Un particulier peut s'opposer à ce que son adresse figure sur la facture ; un professionnel, non.
     *
     * @param  array{nom: string, adresse?: string|null, adresse_masquee?: bool, professionnel?: bool, raison_sociale?: string|null, siren?: string|null, tva?: string|null}  $client
     * @return array{nom: string, adresse: string|null, adresse_masquee: bool, professionnel: bool, raison_sociale: string|null, siren: string|null, tva: string|null, email: string|null, telephone: string|null}
     */
    private function client(Commande $commande, array $client): array
    {
        $professionnel = (bool) ($client['professionnel'] ?? false);
        $adresseMasquee = ! $professionnel && (bool) ($client['adresse_masquee'] ?? false);
        $siren = preg_replace('/\D/', '', (string) ($client['siren'] ?? ''));
        $tva = strtoupper(preg_replace('/\s/', '', (string) ($client['tva'] ?? '')));

        return [
            'nom' => trim($client['nom']),
            'adresse' => $adresseMasquee ? null : (trim((string) ($client['adresse'] ?? '')) ?: null),
            'adresse_masquee' => $adresseMasquee,
            'professionnel' => $professionnel,
            'raison_sociale' => $professionnel ? (trim((string) ($client['raison_sociale'] ?? '')) ?: null) : null,
            'siren' => $professionnel && $siren !== '' ? implode(' ', str_split($siren, 3)) : null,
            'tva' => $professionnel && $tva !== '' ? $tva : null,
            'email' => $commande->email,
            'telephone' => $commande->telephone,
        ];
    }

    /**
     * Textes figés avec la facture. Pénalités et escompte : mentions des factures entre professionnels, affichées
     * pour tous comme sur les factures atelier ; indemnité de 40 € : clients professionnels uniquement ; garantie
     * légale de conformité : consommateurs.
     *
     * @return array<string, string|null>
     */
    private function mentions(bool $professionnel, string $dateEmission): array
    {
        $magasin = $this->identiteVendeur->adresseMagasin();

        return [
            'nature' => 'Livraison de biens',
            'livraison' => 'Retrait au magasin : '.$magasin,
            'conditions' => 'Paiement comptant, à la commande',
            'echeance' => $dateEmission,
            'escompte' => 'Escompte pour paiement anticipé : néant.',
            'penalites' => 'En cas de retard de paiement, pénalités exigibles au taux annuel de '
                .config('company.late_payment_penalty_rate').' % (article L. 441-10 du code de commerce).',
            'indemnite' => $professionnel
                ? 'Indemnité forfaitaire pour frais de recouvrement due en cas de retard de paiement : '
                    .config('company.late_payment_fixed_compensation').' € (article D. 441-5 du code de commerce).'
                : null,
            'garantie' => $professionnel
                ? null
                : 'Les biens vendus bénéficient de la garantie légale de conformité pendant 2 ans à compter de leur remise '
                    .'(articles L. 217-3 et suivants du code de la consommation) et de la garantie des vices cachés '
                    .'(articles 1641 et suivants du code civil).',
        ];
    }

    /**
     * Reporte l'adresse saisie sur la fiche Client rattachée si elle n'en avait pas.
     *
     * @param  array{adresse: string|null}  $clientFige
     */
    private function completerFicheClient(Commande $commande, array $clientFige): void
    {
        $fiche = $commande->suivi?->client;

        if ($fiche !== null && $clientFige['adresse'] !== null && blank($fiche->adresse)) {
            $fiche->update(['adresse' => $clientFige['adresse']]);
        }
    }
}
