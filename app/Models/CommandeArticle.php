<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Ligne d'une demande de commande du site public (connexion `tracking`) : copie figée de la ligne du panier
 * au moment de l'envoi, jamais modifiée ensuite. Prix unitaire en euros TTC entiers.
 */
class CommandeArticle extends Model
{
    /** @use HasFactory<\Database\Factories\CommandeArticleFactory> */
    use HasFactory;

    protected $connection = 'tracking';

    protected $table = 'commandes_articles';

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

    public function commande(): BelongsTo
    {
        return $this->belongsTo(Commande::class);
    }

    /**
     * Vélo configurable (Adris) : son prix est calculé par la page du site, qui vérifie seulement qu'il n'est pas
     * sous la version la moins chère. Le magasin doit le contrôler en ouvrant `lien`.
     * Format propre à ces vélos : options numérotées (`slug|v:…|1:…,4:…,`) ; les fiches à sélecteur n'ont que des
     * clés en lettres (`v:`, `c:`, `t:`, `s:`).
     */
    public function estConfigurableAdris(): bool
    {
        return preg_match('/\|\d+:/', $this->configuration) === 1;
    }
}
