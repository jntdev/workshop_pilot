<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Panier en cours du site public, pas encore envoyé (connexion `tracking`).
 * Le site efface les paniers sans compte inactifs depuis 45 jours. `updated_at` n'est rafraîchi qu'à l'ajout
 * d'un article : c'est une dernière activité approximative.
 */
class Panier extends Model
{
    /** @use HasFactory<\Database\Factories\PanierFactory> */
    use HasFactory;

    protected $connection = 'tracking';

    protected $table = 'paniers';

    public function articles(): HasMany
    {
        return $this->hasMany(PanierArticle::class)->orderBy('id');
    }

    public function compteClient(): BelongsTo
    {
        return $this->belongsTo(CompteClient::class, 'user_id');
    }
}
