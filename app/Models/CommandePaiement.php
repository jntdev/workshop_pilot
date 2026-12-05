<?php

namespace App\Models;

use App\Enums\PaymentMethod;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Règlement reçu pour une demande de commande du site public (montant en euros).
 */
class CommandePaiement extends Model
{
    /** @use HasFactory<\Database\Factories\CommandePaiementFactory> */
    use HasFactory;

    protected $fillable = [
        'commande_id',
        'amount',
        'method',
        'paid_at',
        'note',
        'user_id',
    ];

    protected function casts(): array
    {
        return [
            'commande_id' => 'integer',
            'amount' => 'decimal:2',
            'method' => PaymentMethod::class,
            'paid_at' => 'datetime',
        ];
    }

    public function commande(): BelongsTo
    {
        return $this->belongsTo(Commande::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
