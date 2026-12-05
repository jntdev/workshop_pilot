<?php

namespace App\Models;

use App\Enums\CommandeStatut;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Changement de statut d'une demande de commande du site public : qui, quand, et si l'e-mail au client est parti.
 */
class CommandeChangementStatut extends Model
{
    /** @use HasFactory<\Database\Factories\CommandeChangementStatutFactory> */
    use HasFactory;

    public const UPDATED_AT = null;

    protected $table = 'commande_changements_statut';

    protected $fillable = [
        'commande_id',
        'ancien_statut',
        'nouveau_statut',
        'user_id',
        'email_client_envoye_le',
    ];

    protected function casts(): array
    {
        return [
            'commande_id' => 'integer',
            'ancien_statut' => CommandeStatut::class,
            'nouveau_statut' => CommandeStatut::class,
            'email_client_envoye_le' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
