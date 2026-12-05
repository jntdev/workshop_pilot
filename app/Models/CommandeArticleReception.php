<?php

namespace App\Models;

use App\Enums\NatureArticle;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Réception d'une ligne de commande web : nature confirmée par le magasin et numéros de chaque exemplaire.
 *
 * @property list<array{velo: string|null, batterie: string|null, marquage: string|null}> $unites
 */
class CommandeArticleReception extends Model
{
    /** @use HasFactory<\Database\Factories\CommandeArticleReceptionFactory> */
    use HasFactory;

    protected $fillable = [
        'commande_id',
        'commande_article_id',
        'nature',
        'unites',
        'user_id',
    ];

    protected function casts(): array
    {
        return [
            'commande_id' => 'integer',
            'commande_article_id' => 'integer',
            'nature' => NatureArticle::class,
            'unites' => 'array',
        ];
    }
}
