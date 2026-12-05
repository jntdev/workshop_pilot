<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Ligne d'un panier en cours du site public (connexion `tracking`). Mêmes colonnes que `CommandeArticle`, plus `empreinte`.
 */
class PanierArticle extends Model
{
    /** @use HasFactory<\Database\Factories\PanierArticleFactory> */
    use HasFactory;

    protected $connection = 'tracking';

    protected $table = 'paniers_articles';

    protected function casts(): array
    {
        return [
            'details' => 'array',
            'resume' => 'array',
            'options' => 'array',
            'prix' => 'integer',
            'quantite' => 'integer',
        ];
    }

    public function panier(): BelongsTo
    {
        return $this->belongsTo(Panier::class);
    }
}
