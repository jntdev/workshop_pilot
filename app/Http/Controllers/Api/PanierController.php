<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\PresentsCommandes;
use App\Http\Controllers\Api\Concerns\UsesTrackingDatabase;
use App\Http\Controllers\Controller;
use App\Models\Panier;
use App\Models\PanierArticle;
use Illuminate\Http\JsonResponse;

/**
 * Paniers en cours du site public (pas encore envoyés), pour repérer les paniers abandonnés.
 */
class PanierController extends Controller
{
    use PresentsCommandes, UsesTrackingDatabase;

    private const LIMITE = 100;

    public function index(): JsonResponse
    {
        return $this->surBaseDuSite(fn () => response()->json([
            'configured' => true,
            'paniers' => Panier::query()
                ->has('articles')
                ->with(['articles', 'compteClient'])
                ->latest('updated_at')
                ->limit(self::LIMITE)
                ->get()
                ->map(fn (Panier $panier) => [
                    'id' => $panier->id,
                    'created_at' => $panier->created_at?->toIso8601String(),
                    'updated_at' => $panier->updated_at?->toIso8601String(),
                    'compte_client' => $panier->compteClient === null ? null : [
                        'name' => $panier->compteClient->name,
                        'email' => $panier->compteClient->email,
                        'telephone' => $panier->compteClient->telephone,
                    ],
                    'articles' => $panier->articles->map(fn (PanierArticle $article) => $this->formatArticle($article))->values(),
                    'total' => $panier->articles->sum(fn (PanierArticle $article) => $article->prix * $article->quantite),
                ])
                ->values(),
        ]));
    }
}
