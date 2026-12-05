<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Suivi magasin d'une demande de commande du site public : fiche Client rattachée, délai annoncé, note interne.
 * `vendue_le` / `montant_vendu_ttc` : passage à « Réglée », moment où la marge est comptée dans le dashboard.
 * `commande_id` pointe vers la base du site (connexion `tracking`).
 */
class CommandeSuivi extends Model
{
    /** @use HasFactory<\Database\Factories\CommandeSuiviFactory> */
    use HasFactory;

    protected $fillable = [
        'commande_id',
        'client_id',
        'delai_semaines',
        'note_interne',
        'vendue_le',
        'montant_vendu_ttc',
    ];

    protected function casts(): array
    {
        return [
            'commande_id' => 'integer',
            'delai_semaines' => 'integer',
            'vendue_le' => 'datetime',
            'montant_vendu_ttc' => 'integer',
        ];
    }

    public function commande(): BelongsTo
    {
        return $this->belongsTo(Commande::class);
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function couts(): HasMany
    {
        return $this->hasMany(CommandeArticleCout::class, 'commande_id', 'commande_id');
    }
}
