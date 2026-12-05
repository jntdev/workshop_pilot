<?php

namespace App\Services\Tracking;

/**
 * Connexion `tracking` vers la base du site public (visites des fiches, commandes, questions, paniers).
 * Sans `DB_TRACKING_DATABASE`, les écrans qui en dépendent affichent « non configuré » au lieu de planter.
 */
class TrackingConnection
{
    public function isConfigured(): bool
    {
        return filled(config('database.connections.tracking.database'));
    }
}
