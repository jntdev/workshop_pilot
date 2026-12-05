<?php

namespace App\Http\Controllers\Api;

use App\Enums\CommandeStatut;
use App\Enums\NatureArticle;
use App\Enums\PaymentMethod;
use App\Http\Controllers\Api\Concerns\PresentsCommandes;
use App\Http\Controllers\Api\Concerns\UsesTrackingDatabase;
use App\Http\Controllers\Controller;
use App\Http\Requests\ChangeCommandeStatutRequest;
use App\Http\Requests\EmettreFactureCommandeRequest;
use App\Http\Requests\ListCommandesRequest;
use App\Http\Requests\UpdateCommandeCoutsRequest;
use App\Http\Requests\UpdateCommandeReceptionRequest;
use App\Http\Requests\UpdateCommandeSuiviRequest;
use App\Models\Commande;
use App\Models\CommandeArticleCout;
use App\Models\CommandeChangementStatut;
use App\Models\CommandeFacture;
use App\Models\CommandeSuivi;
use App\Models\DemandeRecontact;
use App\Models\DemandeRecontactTraitement;
use App\Services\Commandes\CalculRentabilite;
use App\Services\Commandes\ClientRapprocheur;
use App\Services\Commandes\CommandeStatutUpdater;
use App\Services\Commandes\DepotFactureSite;
use App\Services\Commandes\EmissionFactureCommande;
use App\Services\Commandes\ReceptionCommande;
use App\Services\Kpis\MonthlyKpiUpdater;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Demandes de commande du site public : liste, détail, changement de statut et suivi magasin.
 */
class CommandeController extends Controller
{
    use PresentsCommandes, UsesTrackingDatabase;

    private const PAR_PAGE = 50;

    public function index(ListCommandesRequest $request): JsonResponse
    {
        return $this->surBaseDuSite(function () use ($request) {
            $commandes = Commande::query()
                ->with('articles:id,commande_id,velo,quantite')
                ->recherche($request->input('q'))
                ->when($request->statut(), fn (Builder $query, CommandeStatut $statut) => $query->where('statut', $statut))
                ->latest('id')
                ->paginate(self::PAR_PAGE);

            $compteursParStatut = Commande::query()
                ->recherche($request->input('q'))
                ->toBase()
                ->selectRaw('statut, COUNT(*) as nombre')
                ->groupBy('statut')
                ->pluck('nombre', 'statut');

            return response()->json([
                'configured' => true,
                'commandes' => $commandes->getCollection()->map(fn (Commande $commande) => $this->formatCommandeResume($commande))->values(),
                'pagination' => [
                    'current_page' => $commandes->currentPage(),
                    'last_page' => $commandes->lastPage(),
                    'total' => $commandes->total(),
                ],
                'compteurs' => collect(CommandeStatut::cases())
                    ->mapWithKeys(fn (CommandeStatut $statut) => [$statut->value => (int) ($compteursParStatut[$statut->value] ?? 0)])
                    ->put('toutes', (int) $compteursParStatut->sum()),
                'email_vente_non_parti' => Commande::query()->whereNull('email_envoye_le')->count(),
                'statuts' => CommandeStatut::options(),
            ]);
        });
    }

    /**
     * Badge de navigation et encart du dashboard.
     */
    public function compteurs(): JsonResponse
    {
        return $this->surBaseDuSite(fn () => response()->json([
            'configured' => true,
            'nouvelles' => Commande::query()->where('statut', CommandeStatut::Nouvelle)->count(),
            'email_vente_non_parti' => Commande::query()->whereNull('email_envoye_le')->count(),
            'questions_non_traitees' => DemandeRecontact::query()
                ->whereNotIn('id', DemandeRecontactTraitement::query()->pluck('demande_recontact_id'))
                ->count(),
        ]));
    }

    public function show(int $commande, ClientRapprocheur $clientRapprocheur, CalculRentabilite $calculRentabilite, ReceptionCommande $reception): JsonResponse
    {
        return $this->surBaseDuSite(function () use ($commande, $clientRapprocheur, $calculRentabilite, $reception) {
            $commande = Commande::query()
                ->with(['articles', 'compteClient', 'suivi.client', 'paiements', 'changementsStatut.user:id,name', 'couts', 'facture', 'receptions', 'bonLivraison'])
                ->findOrFail($commande);

            return response()->json([
                'configured' => true,
                'commande' => [
                    ...$this->formatCommandeDetail($commande, $clientRapprocheur),
                    'rentabilite' => $calculRentabilite->detail($commande, $commande->couts),
                    'reception' => $reception->detail($commande),
                    'bon_livraison' => $this->formatBonLivraison($commande->bonLivraison),
                ],
                'natures' => NatureArticle::options(),
                'statuts' => CommandeStatut::options(),
                'modes_paiement' => array_map(fn (PaymentMethod $method) => ['value' => $method->value, 'label' => $method->label()], PaymentMethod::cases()),
            ]);
        });
    }

    public function changerStatut(ChangeCommandeStatutRequest $request, int $commande, CommandeStatutUpdater $updater): JsonResponse
    {
        return $this->surBaseDuSite(function () use ($request, $commande, $updater) {
            $commande = Commande::query()->with(['articles', 'paiements', 'suivi', 'facture', 'receptions', 'bonLivraison'])->findOrFail($commande);

            $resultat = $updater->changer($commande, $request->statut(), $request->user(), $request->donnees());

            $message = match ($resultat['email_envoye']) {
                true => 'Statut mis à jour, e-mail envoyé au client.',
                false => 'Statut mis à jour, mais l\'e-mail au client n\'a pas pu partir. Prévenez-le autrement.',
                null => 'Statut mis à jour.',
            };

            return response()->json([
                'message' => $message,
                'email_envoye' => $resultat['email_envoye'],
                'statut' => $commande->statut->value,
                'facture' => $this->formatFacture($resultat['facture']),
                'bon_livraison' => $this->formatBonLivraison($resultat['bon_livraison']),
            ]);
        }, estUneLecture: false);
    }

    /**
     * Nature et numéros de série des articles, saisis à la réception des vélos (avant « Prête à retirer »).
     */
    public function mettreAJourReception(UpdateCommandeReceptionRequest $request, int $commande, ReceptionCommande $reception): JsonResponse
    {
        return $this->surBaseDuSite(function () use ($request, $commande, $reception) {
            $commande = Commande::query()->with(['articles', 'receptions', 'bonLivraison'])->findOrFail($commande);

            $reception->enregistrer($commande, $request->lignes(), $request->user());

            return response()->json(['reception' => $reception->detail($commande)]);
        }, estUneLecture: false);
    }

    /**
     * Émission manuelle de la facture d'une commande déjà vendue qui n'en a pas (par exemple vendue avant la mise en
     * place des factures). Le cas courant est l'émission automatique au passage à « Réglée ».
     */
    public function emettreFacture(EmettreFactureCommandeRequest $request, int $commande, EmissionFactureCommande $emission, DepotFactureSite $depot): JsonResponse
    {
        return $this->surBaseDuSite(function () use ($request, $commande, $emission, $depot) {
            $commande = Commande::query()->with(['articles', 'paiements', 'suivi.client', 'facture'])->findOrFail($commande);

            if (! $commande->statut->estVendue()) {
                throw ValidationException::withMessages(['facture' => 'La facture s\'émet quand la commande est réglée (ou à un statut ultérieur).']);
            }

            if ($commande->facture !== null) {
                throw ValidationException::withMessages(['facture' => "Cette commande a déjà la facture {$commande->facture->numero}."]);
            }

            $facture = DB::transaction(fn () => $emission->emettre($commande, $request->client(), $request->user()));

            try {
                $emission->archiverPdf($facture);
            } catch (Throwable $exception) {
                report($exception);
            }

            $depot->tenterDeposer($facture);

            return response()->json(['facture' => $this->formatFacture($facture)], 201);
        }, estUneLecture: false);
    }

    /**
     * Dépose (à nouveau) la copie de la facture dans « Mon compte » du site, après un échec à l'émission.
     */
    public function deposerFacture(int $commande, DepotFactureSite $depot): JsonResponse
    {
        return $this->surBaseDuSite(function () use ($commande, $depot) {
            $facture = CommandeFacture::query()->where('commande_id', $commande)->firstOrFail();

            $depot->deposer($facture);

            return response()->json(['facture' => $this->formatFacture($facture)]);
        }, estUneLecture: false);
    }

    public function mettreAJourSuivi(UpdateCommandeSuiviRequest $request, int $commande): JsonResponse
    {
        return $this->surBaseDuSite(function () use ($request, $commande) {
            $commande = Commande::query()->findOrFail($commande);

            $suivi = CommandeSuivi::query()->firstOrNew(['commande_id' => $commande->id]);
            $suivi->fill($request->validated())->save();

            return response()->json([
                'note_interne' => $suivi->note_interne,
                'delai_semaines' => $suivi->delai_semaines,
            ]);
        }, estUneLecture: false);
    }

    /**
     * Prix d'achat et frais de livraison des lignes : coûts internes, jamais montrés au client. Si la commande est déjà
     * vendue, la marge du mois de vente est recalculée dans le dashboard.
     */
    public function mettreAJourCouts(UpdateCommandeCoutsRequest $request, int $commande, CalculRentabilite $calculRentabilite, MonthlyKpiUpdater $kpiUpdater): JsonResponse
    {
        return $this->surBaseDuSite(function () use ($request, $commande, $calculRentabilite, $kpiUpdater) {
            $commande = Commande::query()->with(['articles', 'suivi'])->findOrFail($commande);
            $articles = $commande->articles->keyBy('id');

            foreach ($request->lignes() as $index => $ligne) {
                if (! $articles->has($ligne['id'])) {
                    throw ValidationException::withMessages(["articles.{$index}.id" => 'Cet article n\'appartient pas à la commande.']);
                }
            }

            foreach ($request->lignes() as $ligne) {
                CommandeArticleCout::query()->updateOrCreate(
                    ['commande_article_id' => $ligne['id']],
                    [
                        'commande_id' => $commande->id,
                        'quantite' => $articles->get($ligne['id'])->quantite,
                        'prix_achat_ht' => $ligne['prix_achat_ht'],
                        'frais_livraison_ht' => $ligne['frais_livraison_ht'],
                    ],
                );
            }

            $kpiUpdater->rebuildWebKpiForDate($commande->suivi?->vendue_le);

            return response()->json([
                'rentabilite' => $calculRentabilite->detail($commande, $commande->couts()->get()),
            ]);
        }, estUneLecture: false);
    }

    /**
     * @return array<string, mixed>
     */
    private function formatCommandeDetail(Commande $commande, ClientRapprocheur $clientRapprocheur): array
    {
        $clientRattache = $commande->suivi?->client;
        $clientTrouve = $clientRattache === null ? $clientRapprocheur->trouver($commande) : null;

        return [
            ...$this->formatCommandeResume($commande),
            'message' => $commande->message,
            'email_envoye_le' => $commande->email_envoye_le?->toIso8601String(),
            'updated_at' => $commande->updated_at?->toIso8601String(),
            'articles' => $commande->articles->map(fn ($article) => $this->formatArticle($article))->values(),
            'compte_client' => $commande->compteClient === null ? null : [
                'name' => $commande->compteClient->name,
                'email' => $commande->compteClient->email,
                'telephone' => $commande->compteClient->telephone,
                'confirme' => $commande->compteClient->email_verified_at !== null,
            ],
            'suivi' => [
                'delai_semaines' => $commande->suivi?->delai_semaines,
                'note_interne' => $commande->suivi?->note_interne,
                'client' => $this->formatClient($clientRattache),
                'vendue_le' => $commande->suivi?->vendue_le?->toIso8601String(),
            ],
            'rapprochement' => [
                'client_trouve' => $this->formatClient($clientTrouve),
                'identite_proposee' => $clientRapprocheur->proposerIdentite($commande->nom),
            ],
            'facture' => $this->formatFacture($commande->facture),
            'facture_prefill' => [
                'nom' => $clientRattache !== null ? trim($clientRattache->prenom.' '.$clientRattache->nom) : $commande->nom,
                'adresse' => $clientRattache?->adresse,
            ],
            'paiements' => $commande->paiements->map(fn ($paiement) => $this->formatPaiement($paiement))->values(),
            ...$this->formatTotaux($commande),
            'historique' => $commande->changementsStatut->map(fn (CommandeChangementStatut $changement) => $this->formatChangementStatut($changement))->values(),
            'autres_commandes' => $this->autresCommandes($commande),
        ];
    }

    /**
     * Autres demandes du même client, par adresse e-mail ou par compte.
     *
     * @return list<array{id: int, numero: string|null, created_at: string|null, statut_label: string, montant_du: int}>
     */
    private function autresCommandes(Commande $commande): array
    {
        return Commande::query()
            ->whereKeyNot($commande->id)
            ->where(fn (Builder $query) => $query
                ->where('email', $commande->email)
                ->when($commande->user_id !== null, fn (Builder $query) => $query->orWhere('user_id', $commande->user_id)))
            ->latest('id')
            ->limit(20)
            ->get()
            ->map(fn (Commande $autre) => [
                'id' => $autre->id,
                'numero' => $autre->numero,
                'created_at' => $autre->created_at?->toIso8601String(),
                'statut_label' => $autre->statut->label(),
                'montant_du' => $autre->montantDu(),
            ])
            ->all();
    }
}
