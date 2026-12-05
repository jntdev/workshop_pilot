<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Facture d'une commande web, figée à l'émission. Tout ce qui s'imprime vient de `instantane`, jamais des données
 * courantes (configuration, fiche client, commande). Numéro dans la série commune avec l'atelier (AAAAMMJJ-N).
 *
 * @property array{
 *     vendeur: array<string, string|null>,
 *     client: array{nom: string, adresse: string|null, adresse_masquee: bool, professionnel: bool, raison_sociale: string|null, siren: string|null, tva: string|null, email: string|null, telephone: string|null},
 *     commande: array{numero: string|null, date: string|null},
 *     lignes: list<array{designation: string, details: list<string>, reference: string|null, quantite: int, prix_unitaire_ht: float, taux_tva: float, total_ht: float, total_ttc: float}>,
 *     tva: list<array{taux: float, base_ht: float, montant: float}>,
 *     paiements: list<array{date: string, mode: string, montant: float}>,
 *     total_regle: float,
 *     mentions: array<string, string|null>
 * } $instantane
 */
class CommandeFacture extends Model
{
    /** @use HasFactory<\Database\Factories\CommandeFactureFactory> */
    use HasFactory;

    protected $fillable = [
        'commande_id',
        'numero',
        'emise_le',
        'client_id',
        'user_id',
        'total_ht',
        'total_tva',
        'total_ttc',
        'instantane',
        'pdf_chemin',
        'deposee_sur_site_le',
        'avoir_a_etablir_le',
    ];

    protected function casts(): array
    {
        return [
            'commande_id' => 'integer',
            'emise_le' => 'datetime',
            'total_ht' => 'decimal:2',
            'total_tva' => 'decimal:2',
            'total_ttc' => 'decimal:2',
            'instantane' => 'array',
            'deposee_sur_site_le' => 'datetime',
            'avoir_a_etablir_le' => 'datetime',
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function estAcquittee(): bool
    {
        return $this->instantane['total_regle'] >= (float) $this->total_ttc;
    }
}
