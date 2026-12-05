<?php

namespace App\Models;

use App\Enums\CommandeStatut;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Demande de commande envoyée depuis le panier du site public (connexion `tracking`).
 * Le site est propriétaire de la table : le backoffice n'y écrit que `statut`, `total_confirme` et `updated_at`
 * (voir `CommandeStatutUpdater`). Le suivi interne du magasin vit dans les tables `commande_*` du backoffice.
 * Montants en euros TTC entiers.
 */
class Commande extends Model
{
    /** @use HasFactory<\Database\Factories\CommandeFactory> */
    use HasFactory;

    protected $connection = 'tracking';

    protected $table = 'commandes';

    protected function casts(): array
    {
        return [
            'statut' => CommandeStatut::class,
            'total' => 'integer',
            'total_confirme' => 'integer',
            'email_envoye_le' => 'datetime',
        ];
    }

    public function articles(): HasMany
    {
        return $this->hasMany(CommandeArticle::class)->orderBy('id');
    }

    public function compteClient(): BelongsTo
    {
        return $this->belongsTo(CompteClient::class, 'user_id');
    }

    /**
     * Suivi magasin, dans la base du backoffice (relation entre deux bases : à charger avec `with()`, jamais en jointure).
     */
    public function suivi(): HasOne
    {
        return $this->newHasOne((new CommandeSuivi)->newQuery(), $this, 'commande_id', 'id');
    }

    public function paiements(): HasMany
    {
        return $this->newHasMany((new CommandePaiement)->newQuery()->orderBy('paid_at'), $this, 'commande_id', 'id');
    }

    public function changementsStatut(): HasMany
    {
        return $this->newHasMany((new CommandeChangementStatut)->newQuery()->latest('id'), $this, 'commande_id', 'id');
    }

    /**
     * Facture émise au premier passage à un statut vendu, dans la base du backoffice.
     */
    public function facture(): HasOne
    {
        return $this->newHasOne((new CommandeFacture)->newQuery(), $this, 'commande_id', 'id');
    }

    /**
     * Réception des lignes (nature, numéros de série), dans la base du backoffice.
     */
    public function receptions(): HasMany
    {
        return $this->newHasMany((new CommandeArticleReception)->newQuery(), $this, 'commande_id', 'id');
    }

    /**
     * Bon de livraison émis au retrait, dans la base du backoffice.
     */
    public function bonLivraison(): HasOne
    {
        return $this->newHasOne((new CommandeBonLivraison)->newQuery(), $this, 'commande_id', 'id');
    }

    /**
     * Coûts internes des lignes (prix d'achat, livraison), dans la base du backoffice.
     */
    public function couts(): HasMany
    {
        return $this->newHasMany((new CommandeArticleCout)->newQuery(), $this, 'commande_id', 'id');
    }

    /**
     * @param  Builder<Commande>  $query
     * @return Builder<Commande>
     */
    public function scopeRecherche(Builder $query, ?string $terme): Builder
    {
        $terme = trim((string) $terme);

        return $query->when($terme !== '', function (Builder $query) use ($terme) {
            $chiffres = preg_replace('/\D/', '', $terme);

            $query->where(function (Builder $query) use ($terme, $chiffres) {
                $query->where('numero', 'like', "%{$terme}%")
                    ->orWhere('nom', 'like', "%{$terme}%")
                    ->orWhere('email', 'like', '%'.mb_strtolower($terme).'%')
                    ->when(strlen($chiffres) >= 4, fn (Builder $query) => $query->orWhere('telephone', 'like', "%{$chiffres}%"));
            });
        });
    }

    /**
     * Montant à régler : le prix confirmé par le magasin s'il existe, sinon le total demandé.
     */
    public function montantDu(): int
    {
        return $this->total_confirme ?? $this->total;
    }

    public function totalRegle(): float
    {
        return round((float) $this->paiements->sum('amount'), 2);
    }

    public function resteADu(): float
    {
        return round($this->montantDu() - $this->totalRegle(), 2);
    }

    public function emailVenteNonParti(): bool
    {
        return $this->email_envoye_le === null;
    }
}
