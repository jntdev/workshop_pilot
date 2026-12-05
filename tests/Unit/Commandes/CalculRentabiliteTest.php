<?php

namespace Tests\Unit\Commandes;

use App\Models\Commande;
use App\Models\CommandeArticle;
use App\Models\CommandeArticleCout;
use App\Services\Commandes\CalculRentabilite;
use Illuminate\Database\Eloquent\Collection;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Calculs purs, sans base de données (pas de RefreshDatabase : la base `workshop_pilot` n'est pas touchée).
 */
class CalculRentabiliteTest extends TestCase
{
    private CalculRentabilite $calcul;

    protected function setUp(): void
    {
        parent::setUp();

        config(['company.vente_tva_rate' => 20]);
        $this->calcul = new CalculRentabilite;
    }

    #[Test]
    public function it_removes_the_vat_from_the_sale_price(): void
    {
        $this->assertSame(2000.0, $this->calcul->horsTaxe(2400));
        $this->assertSame(832.5, $this->calcul->horsTaxe(999));
    }

    #[Test]
    public function the_margin_subtracts_purchases_and_delivery(): void
    {
        $couts = [
            $this->cout(1, quantite: 2, prixAchat: 500, livraison: 40),
            $this->cout(2, quantite: 1, prixAchat: null, livraison: null),
        ];

        $this->assertSame(['achats_ht' => 1000.0, 'livraison_ht' => 40.0], $this->calcul->totalCouts($couts));
        $this->assertSame(960.0, $this->calcul->margeHt(2400, $couts));
        $this->assertSame(2000.0, $this->calcul->margeHt(2400, []));
    }

    #[Test]
    public function the_detail_shows_line_margins_and_the_confirmed_price_gap(): void
    {
        $commande = (new Commande)->forceFill(['total' => 2400, 'total_confirme' => 2280]);
        $commande->setRelation('articles', new Collection([
            $this->article(1, prix: 1200, quantite: 1),
            $this->article(2, prix: 600, quantite: 2),
        ]));
        $couts = new Collection([$this->cout(1, quantite: 1, prixAchat: 700, livraison: 30)]);

        $detail = $this->calcul->detail($commande, $couts);

        $this->assertSame(2280, $detail['ca_ttc']);
        $this->assertSame(1900.0, $detail['ca_ht']);
        $this->assertSame(-100.0, $detail['ajustement_ht']);
        $this->assertSame(700.0, $detail['achats_ht']);
        $this->assertSame(30.0, $detail['livraison_ht']);
        $this->assertSame(1170.0, $detail['marge_ht']);
        $this->assertSame(61.6, $detail['taux_marge']);
        $this->assertFalse($detail['couts_complets']);
        $this->assertSame(270.0, $detail['lignes'][0]['marge_ht']);
        $this->assertSame(700.0, $detail['lignes'][0]['prix_achat_ht']);
        $this->assertNull($detail['lignes'][1]['prix_achat_ht']);
        $this->assertSame(1000.0, $detail['lignes'][1]['marge_ht']);
    }

    private function article(int $id, int $prix, int $quantite): CommandeArticle
    {
        return (new CommandeArticle)->forceFill(['id' => $id, 'prix' => $prix, 'quantite' => $quantite]);
    }

    private function cout(int $articleId, int $quantite, ?float $prixAchat, ?float $livraison): CommandeArticleCout
    {
        return (new CommandeArticleCout)->forceFill([
            'commande_article_id' => $articleId,
            'quantite' => $quantite,
            'prix_achat_ht' => $prixAchat,
            'frais_livraison_ht' => $livraison,
        ]);
    }
}
