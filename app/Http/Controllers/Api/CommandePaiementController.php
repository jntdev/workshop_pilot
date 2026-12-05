<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\PresentsCommandes;
use App\Http\Controllers\Api\Concerns\UsesTrackingDatabase;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCommandePaiementRequest;
use App\Models\Commande;
use App\Models\CommandePaiement;
use App\Services\Kpis\MonthlyKpiUpdater;
use Illuminate\Http\JsonResponse;

/**
 * Règlements reçus pour une demande de commande du site public. Atteindre le montant dû ne change pas le statut :
 * c'est l'écran qui propose de passer à « Réglée ». Chaque paiement compte dans le CA Web du mois où il est reçu.
 */
class CommandePaiementController extends Controller
{
    use PresentsCommandes, UsesTrackingDatabase;

    public function store(StoreCommandePaiementRequest $request, int $commande, MonthlyKpiUpdater $kpiUpdater): JsonResponse
    {
        return $this->surBaseDuSite(function () use ($request, $commande, $kpiUpdater) {
            $commande = Commande::query()->findOrFail($commande);

            $paiement = CommandePaiement::query()->create([
                ...$request->validated(),
                'commande_id' => $commande->id,
                'user_id' => $request->user()->id,
            ]);
            $kpiUpdater->rebuildWebKpiForDate($paiement->paid_at);

            return response()->json([
                'paiement' => $this->formatPaiement($paiement),
                ...$this->formatTotaux($commande->load('paiements')),
            ], 201);
        }, estUneLecture: false);
    }

    public function destroy(int $commande, CommandePaiement $paiement, MonthlyKpiUpdater $kpiUpdater): JsonResponse
    {
        abort_unless($paiement->commande_id === $commande, 404);

        return $this->surBaseDuSite(function () use ($commande, $paiement, $kpiUpdater) {
            $commande = Commande::query()->findOrFail($commande);
            $paiement->delete();
            $kpiUpdater->rebuildWebKpiForDate($paiement->paid_at);

            return response()->json($this->formatTotaux($commande->load('paiements')));
        }, estUneLecture: false);
    }
}
