<?php

namespace App\Http\Controllers\Api\Concerns;

use App\Services\Tracking\TrackingConnection;
use Closure;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;

/**
 * Écrans qui lisent la base du site public (connexion `tracking`) : réponse « non configuré » sans
 * `DB_TRACKING_DATABASE`, et 503 explicite si la base ne répond pas, au lieu d'une erreur 500.
 */
trait UsesTrackingDatabase
{
    /**
     * @param  Closure(): JsonResponse  $callback
     */
    protected function surBaseDuSite(Closure $callback, bool $estUneLecture = true): JsonResponse
    {
        if (! app(TrackingConnection::class)->isConfigured()) {
            return $estUneLecture
                ? response()->json(['configured' => false])
                : response()->json(['message' => 'La base du site public n\'est pas configurée sur cet environnement.'], 503);
        }

        try {
            return $callback();
        } catch (QueryException $exception) {
            if ($exception->getConnectionName() !== 'tracking') {
                throw $exception;
            }

            report($exception);

            return response()->json(['message' => 'Impossible de joindre la base du site public.'], 503);
        }
    }
}
