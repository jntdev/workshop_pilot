<?php

namespace App\Services\Commandes;

use App\Models\Commande;
use App\Models\CommandeArticle;
use App\Models\CommandeArticleCout;
use Illuminate\Support\Collection;

/**
 * Marge d'une commande web : prix de vente TTC ramené en HT (TVA `company.vente_tva_rate`), moins les prix d'achat HT
 * et les frais de livraison HT saisis par le magasin. Un coût non saisi compte pour zéro : la marge est alors
 * surestimée, d'où l'indicateur `couts_complets`.
 */
class CalculRentabilite
{
    public function tauxTva(): float
    {
        return (float) config('company.vente_tva_rate', 20);
    }

    public function horsTaxe(float $montantTtc): float
    {
        return round($montantTtc / (1 + $this->tauxTva() / 100), 2);
    }

    /**
     * @param  iterable<CommandeArticleCout>  $couts
     * @return array{achats_ht: float, livraison_ht: float}
     */
    public function totalCouts(iterable $couts): array
    {
        $achatsHt = 0.0;
        $livraisonHt = 0.0;

        foreach ($couts as $cout) {
            $achatsHt += $cout->totalAchatHt();
            $livraisonHt += $cout->fraisLivraisonHt();
        }

        return ['achats_ht' => round($achatsHt, 2), 'livraison_ht' => round($livraisonHt, 2)];
    }

    /**
     * @param  iterable<CommandeArticleCout>  $couts
     */
    public function margeHt(int $montantTtc, iterable $couts): float
    {
        $totalCouts = $this->totalCouts($couts);

        return round($this->horsTaxe($montantTtc) - $totalCouts['achats_ht'] - $totalCouts['livraison_ht'], 2);
    }

    /**
     * Détail affiché sur la fiche : marge de chaque ligne (sur son prix public) et marge de la commande (sur le montant
     * dû, qui tient compte d'un prix confirmé différent : l'écart apparaît en `ajustement_ht`).
     *
     * @param  Collection<int, CommandeArticleCout>  $couts
     * @return array{
     *     lignes: list<array{commande_article_id: int, prix_achat_ht: float|null, frais_livraison_ht: float|null, vente_ht: float, marge_ht: float}>,
     *     ca_ttc: int, ca_ht: float, ajustement_ht: float, achats_ht: float, livraison_ht: float,
     *     marge_ht: float, taux_marge: float|null, couts_complets: bool, taux_tva: float
     * }
     */
    public function detail(Commande $commande, Collection $couts): array
    {
        $coutsParArticle = $couts->keyBy('commande_article_id');

        $lignes = $commande->articles->map(function (CommandeArticle $article) use ($coutsParArticle) {
            /** @var CommandeArticleCout|null $cout */
            $cout = $coutsParArticle->get($article->id);
            $venteHt = $this->horsTaxe($article->prix * $article->quantite);
            $achatHt = $cout === null ? 0.0 : round((float) ($cout->prix_achat_ht ?? 0) * $article->quantite, 2);
            $livraisonHt = $cout?->fraisLivraisonHt() ?? 0.0;

            return [
                'commande_article_id' => $article->id,
                'prix_achat_ht' => $cout?->prix_achat_ht === null ? null : (float) $cout->prix_achat_ht,
                'frais_livraison_ht' => $cout?->frais_livraison_ht === null ? null : (float) $cout->frais_livraison_ht,
                'vente_ht' => $venteHt,
                'marge_ht' => round($venteHt - $achatHt - $livraisonHt, 2),
            ];
        })->values();

        $caHt = $this->horsTaxe($commande->montantDu());
        $totalCouts = $this->totalCouts($couts->whereIn('commande_article_id', $commande->articles->pluck('id')));
        $margeHt = round($caHt - $totalCouts['achats_ht'] - $totalCouts['livraison_ht'], 2);

        return [
            'lignes' => $lignes->all(),
            'ca_ttc' => $commande->montantDu(),
            'ca_ht' => $caHt,
            'ajustement_ht' => round($caHt - $lignes->sum('vente_ht'), 2),
            'achats_ht' => $totalCouts['achats_ht'],
            'livraison_ht' => $totalCouts['livraison_ht'],
            'marge_ht' => $margeHt,
            'taux_marge' => $caHt > 0 ? round($margeHt / $caHt * 100, 1) : null,
            'couts_complets' => $lignes->every(fn (array $ligne) => $ligne['prix_achat_ht'] !== null),
            'taux_tva' => $this->tauxTva(),
        ];
    }
}
