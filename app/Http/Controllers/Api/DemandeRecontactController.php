<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\UsesTrackingDatabase;
use App\Http\Controllers\Controller;
use App\Http\Requests\ListDemandesRecontactRequest;
use App\Models\DemandeRecontact;
use App\Models\DemandeRecontactTraitement;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Questions posées depuis les fiches du site public, et leur traitement par le magasin.
 */
class DemandeRecontactController extends Controller
{
    use UsesTrackingDatabase;

    private const PAR_PAGE = 50;

    public function index(ListDemandesRecontactRequest $request): JsonResponse
    {
        return $this->surBaseDuSite(function () use ($request) {
            $idsTraites = DemandeRecontactTraitement::query()->pluck('demande_recontact_id');

            $demandes = DemandeRecontact::query()
                ->with('traitement.user:id,name')
                ->when($request->seulementNonTraitees(), fn (Builder $query) => $query->whereNotIn('id', $idsTraites))
                ->latest('id')
                ->paginate(self::PAR_PAGE);

            return response()->json([
                'configured' => true,
                'questions' => $demandes->getCollection()->map(fn (DemandeRecontact $demande) => $this->formatDemande($demande))->values(),
                'pagination' => [
                    'current_page' => $demandes->currentPage(),
                    'last_page' => $demandes->lastPage(),
                    'total' => $demandes->total(),
                ],
            ]);
        });
    }

    public function traiter(Request $request, int $demande): JsonResponse
    {
        return $this->surBaseDuSite(function () use ($request, $demande) {
            $demande = DemandeRecontact::query()->findOrFail($demande);

            DemandeRecontactTraitement::query()->firstOrCreate(
                ['demande_recontact_id' => $demande->id],
                ['user_id' => $request->user()->id, 'traitee_le' => now()],
            );

            return response()->json($this->formatDemande($demande->load('traitement.user:id,name')));
        }, estUneLecture: false);
    }

    public function annulerTraitement(int $demande): JsonResponse
    {
        DemandeRecontactTraitement::query()->where('demande_recontact_id', $demande)->delete();

        return response()->json(['id' => $demande, 'traitement' => null]);
    }

    /**
     * Marque d'un coup toutes les questions encore non traitées (par exemple l'historique d'avant cet écran).
     */
    public function traiterTout(Request $request): JsonResponse
    {
        return $this->surBaseDuSite(function () use ($request) {
            $idsTraites = DemandeRecontactTraitement::query()->pluck('demande_recontact_id');
            $maintenant = now();

            $lignes = DemandeRecontact::query()
                ->whereNotIn('id', $idsTraites)
                ->pluck('id')
                ->map(fn (int $id) => [
                    'demande_recontact_id' => $id,
                    'user_id' => $request->user()->id,
                    'traitee_le' => $maintenant,
                    'created_at' => $maintenant,
                    'updated_at' => $maintenant,
                ]);

            $lignes->chunk(500)->each(fn ($paquet) => DemandeRecontactTraitement::query()->insertOrIgnore($paquet->values()->all()));

            return response()->json(['traitees' => $lignes->count()]);
        }, estUneLecture: false);
    }

    /**
     * @return array<string, mixed>
     */
    private function formatDemande(DemandeRecontact $demande): array
    {
        return [
            'id' => $demande->id,
            'created_at' => $demande->created_at?->toIso8601String(),
            'objet' => $demande->objet,
            'immat' => $demande->immat,
            'velo' => $demande->velo,
            'prix' => $demande->prix,
            'details' => $demande->details ?? [],
            'lien' => $demande->lien,
            'email' => $demande->email,
            'telephone' => $demande->telephone,
            'message' => $demande->message,
            'locale' => $demande->locale,
            'email_vente_non_parti' => $demande->email_envoye_le === null,
            'traitement' => $demande->traitement === null ? null : [
                'traitee_le' => $demande->traitement->traitee_le->toIso8601String(),
                'par' => $demande->traitement->user?->name,
            ],
        ];
    }
}
