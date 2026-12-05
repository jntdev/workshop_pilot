<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Coûts internes d'une ligne de commande web : prix d'achat HT unitaire et frais de livraison HT de la ligne.
 * Jamais montrés au client ni sur la facture. `quantite` est recopiée de la ligne du site (figée).
 */
class CommandeArticleCout extends Model
{
    /** @use HasFactory<\Database\Factories\CommandeArticleCoutFactory> */
    use HasFactory;

    protected $fillable = [
        'commande_id',
        'commande_article_id',
        'quantite',
        'prix_achat_ht',
        'frais_livraison_ht',
    ];

    protected function casts(): array
    {
        return [
            'commande_id' => 'integer',
            'commande_article_id' => 'integer',
            'quantite' => 'integer',
            'prix_achat_ht' => 'decimal:2',
            'frais_livraison_ht' => 'decimal:2',
        ];
    }

    public function totalAchatHt(): float
    {
        return round((float) ($this->prix_achat_ht ?? 0) * $this->quantite, 2);
    }

    public function fraisLivraisonHt(): float
    {
        return round((float) ($this->frais_livraison_ht ?? 0), 2);
    }
}
