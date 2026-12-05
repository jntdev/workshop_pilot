<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Question d'une fiche du site public marquée « traitée » par le magasin. Revenir à « non traitée » supprime la ligne.
 */
class DemandeRecontactTraitement extends Model
{
    /** @use HasFactory<\Database\Factories\DemandeRecontactTraitementFactory> */
    use HasFactory;

    protected $fillable = [
        'demande_recontact_id',
        'user_id',
        'traitee_le',
    ];

    protected function casts(): array
    {
        return [
            'demande_recontact_id' => 'integer',
            'traitee_le' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
