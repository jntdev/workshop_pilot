<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Bon de livraison d'une commande web, émis au retrait et figé (`instantane`) : il porte les numéros de série
 * des vélos remis. Numéro : « BL- » suivi du numéro de commande.
 */
class CommandeBonLivraison extends Model
{
    protected $table = 'commande_bons_livraison';

    protected $fillable = [
        'commande_id',
        'numero',
        'emis_le',
        'user_id',
        'instantane',
        'pdf_chemin',
    ];

    protected function casts(): array
    {
        return [
            'commande_id' => 'integer',
            'emis_le' => 'datetime',
            'instantane' => 'array',
        ];
    }
}
