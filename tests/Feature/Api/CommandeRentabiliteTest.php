<?php

namespace Tests\Feature\Api;

use App\Models\Commande;
use App\Models\CommandeArticle;
use App\Models\CommandeArticleCout;
use App\Models\CommandeSuivi;
use App\Models\MonthlyKpi;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\CreatesSitePublicSchema;
use Tests\TestCase;

class CommandeRentabiliteTest extends TestCase
{
    use CreatesSitePublicSchema, RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createSitePublicSchema();
        $this->travelTo(CarbonImmutable::parse('2026-10-10 15:00:00'));
        config(['company.vente_tva_rate' => 20]);
        Mail::fake();
        Storage::fake('local');
        $this->user = User::factory()->create();
    }

    #[Test]
    public function it_saves_purchase_and_delivery_costs_and_returns_the_margin(): void
    {
        [$commande, $article] = $this->commandeAvecUnArticle(prix: 2400);

        $response = $this->actingAs($this->user)->putJson("/api/commandes/{$commande->id}/couts", [
            'articles' => [['id' => $article->id, 'prix_achat_ht' => 1500, 'frais_livraison_ht' => '50.5']],
        ]);

        $response->assertOk()->assertJsonPath('rentabilite.couts_complets', true);
        $this->assertEquals(1500, $response->json('rentabilite.lignes.0.prix_achat_ht'));
        $this->assertEquals(2000, $response->json('rentabilite.ca_ht'));
        $this->assertEquals(1500, $response->json('rentabilite.achats_ht'));
        $this->assertEquals(50.5, $response->json('rentabilite.livraison_ht'));
        $this->assertEquals(449.5, $response->json('rentabilite.marge_ht'));
        $this->assertDatabaseHas('commande_article_couts', [
            'commande_id' => $commande->id,
            'commande_article_id' => $article->id,
            'quantite' => 1,
            'prix_achat_ht' => 1500,
            'frais_livraison_ht' => 50.5,
        ]);
    }

    #[Test]
    public function saving_again_updates_the_same_line(): void
    {
        [$commande, $article] = $this->commandeAvecUnArticle();

        foreach ([1000, null] as $prixAchat) {
            $this->actingAs($this->user)->putJson("/api/commandes/{$commande->id}/couts", [
                'articles' => [['id' => $article->id, 'prix_achat_ht' => $prixAchat, 'frais_livraison_ht' => null]],
            ])->assertOk();
        }

        $this->assertSame(1, CommandeArticleCout::query()->count());
        $this->assertNull(CommandeArticleCout::query()->sole()->prix_achat_ht);
    }

    #[Test]
    public function it_rejects_an_article_of_another_order(): void
    {
        [$commande] = $this->commandeAvecUnArticle();
        [, $articleAutre] = $this->commandeAvecUnArticle();

        $this->actingAs($this->user)->putJson("/api/commandes/{$commande->id}/couts", [
            'articles' => [['id' => $articleAutre->id, 'prix_achat_ht' => 100]],
        ])->assertUnprocessable()->assertJsonValidationErrors(['articles.0.id' => 'Cet article n\'appartient pas à la commande.']);

        $this->assertSame(0, CommandeArticleCout::query()->count());
    }

    #[Test]
    public function it_validates_the_costs(): void
    {
        [$commande, $article] = $this->commandeAvecUnArticle();

        $this->actingAs($this->user)->putJson("/api/commandes/{$commande->id}/couts", [
            'articles' => [['id' => $article->id, 'prix_achat_ht' => -5, 'frais_livraison_ht' => 'gratuit']],
        ])->assertUnprocessable()->assertJsonValidationErrors([
            'articles.0.prix_achat_ht' => 'Le prix d\'achat ne peut pas être négatif.',
            'articles.0.frais_livraison_ht' => 'Les frais de livraison doivent être un nombre.',
        ]);
    }

    #[Test]
    public function the_order_detail_includes_the_profitability(): void
    {
        [$commande, $article] = $this->commandeAvecUnArticle(prix: 1200);
        CommandeArticleCout::factory()->create([
            'commande_id' => $commande->id,
            'commande_article_id' => $article->id,
            'prix_achat_ht' => 700,
            'frais_livraison_ht' => null,
        ]);

        $response = $this->actingAs($this->user)->getJson("/api/commandes/{$commande->id}");

        $response->assertOk()
            ->assertJsonPath('commande.rentabilite.couts_complets', true)
            ->assertJsonPath('commande.suivi.vendue_le', null);
        $this->assertEquals(300, $response->json('commande.rentabilite.marge_ht'));
    }

    #[Test]
    public function passing_to_paid_counts_the_margin_in_the_web_kpi_of_the_month(): void
    {
        [$commande, $article] = $this->commandeAvecUnArticle(prix: 2400);
        $this->couts($commande, $article, prixAchat: 1500, livraison: 50);

        $this->changerStatut($commande, 'reglee');

        $suivi = CommandeSuivi::query()->where('commande_id', $commande->id)->sole();
        $this->assertSame('2026-10-10 15:00:00', $suivi->vendue_le->format('Y-m-d H:i:s'));
        $this->assertSame(2400, $suivi->montant_vendu_ttc);

        $kpi = $this->kpiWeb(2026, 10);
        $this->assertEquals(450, $kpi->margin_ht);
        $this->assertEquals(0, $kpi->revenue_ht);
    }

    #[Test]
    public function the_confirmed_price_is_the_amount_sold(): void
    {
        [$commande, $article] = $this->commandeAvecUnArticle(prix: 2400);
        $this->couts($commande, $article, prixAchat: 1500, livraison: 0);

        $this->changerStatut($commande, 'confirmee', ['total_confirme' => 2280, 'client' => ['prenom' => 'Marie', 'nom' => 'Dupont']]);
        $this->changerStatut($commande, 'reglee');

        $this->assertSame(2280, CommandeSuivi::query()->where('commande_id', $commande->id)->value('montant_vendu_ttc'));
        $this->assertEquals(400, $this->kpiWeb(2026, 10)->margin_ht);
    }

    #[Test]
    public function later_sold_statuses_keep_the_month_of_the_sale(): void
    {
        [$commande, $article] = $this->commandeAvecUnArticle(prix: 2400);
        $this->couts($commande, $article, prixAchat: 1500, livraison: 0);
        $this->changerStatut($commande, 'reglee');

        $this->travelTo(CarbonImmutable::parse('2026-11-05 10:00:00'));
        $this->changerStatut($commande, 'commandee');
        $this->changerStatut($commande, 'retiree');

        $this->assertSame('2026-10-10', CommandeSuivi::query()->where('commande_id', $commande->id)->sole()->vendue_le->toDateString());
        $this->assertEquals(500, $this->kpiWeb(2026, 10)->margin_ht);
        $this->assertNull(MonthlyKpi::query()->where('metier', 'web')->where('year', 2026)->where('month', 11)->first());
    }

    #[Test]
    public function skipping_paid_still_counts_the_sale(): void
    {
        [$commande, $article] = $this->commandeAvecUnArticle(prix: 1200);
        $this->couts($commande, $article, prixAchat: 600, livraison: 0);

        $this->changerStatut($commande, 'retiree');

        $this->assertEquals(400, $this->kpiWeb(2026, 10)->margin_ht);
    }

    #[Test]
    public function going_back_before_paid_removes_the_margin(): void
    {
        [$commande, $article] = $this->commandeAvecUnArticle(prix: 2400);
        $this->couts($commande, $article, prixAchat: 1500, livraison: 0);
        $this->changerStatut($commande, 'reglee');

        $this->changerStatut($commande, 'annulee');

        $suivi = CommandeSuivi::query()->where('commande_id', $commande->id)->sole();
        $this->assertNull($suivi->vendue_le);
        $this->assertNull($suivi->montant_vendu_ttc);
        $this->assertSame(0, MonthlyKpi::query()->where('metier', 'web')->count());
    }

    #[Test]
    public function changing_costs_after_the_sale_recomputes_the_month(): void
    {
        [$commande, $article] = $this->commandeAvecUnArticle(prix: 2400);
        $this->changerStatut($commande, 'reglee');
        $this->assertEquals(2000, $this->kpiWeb(2026, 10)->margin_ht);

        $this->travelTo(CarbonImmutable::parse('2026-11-02 09:00:00'));
        $this->actingAs($this->user)->putJson("/api/commandes/{$commande->id}/couts", [
            'articles' => [['id' => $article->id, 'prix_achat_ht' => 1600, 'frais_livraison_ht' => 35]],
        ])->assertOk();

        $this->assertEquals(365, $this->kpiWeb(2026, 10)->margin_ht);
    }

    #[Test]
    public function the_revenue_follows_the_payments(): void
    {
        [$commande] = $this->commandeAvecUnArticle(prix: 2400);

        $this->actingAs($this->user)->postJson("/api/commandes/{$commande->id}/paiements", [
            'amount' => 600, 'method' => 'virement', 'paid_at' => '2026-09-28T10:00',
        ])->assertCreated();
        $solde = $this->actingAs($this->user)->postJson("/api/commandes/{$commande->id}/paiements", [
            'amount' => 1800, 'method' => 'cb', 'paid_at' => '2026-10-09T16:00',
        ])->assertCreated();

        $septembre = $this->kpiWeb(2026, 9);
        $this->assertEquals(500, $septembre->revenue_ht);
        $this->assertEquals(600, $septembre->revenue_ttc);
        $this->assertSame(1, $septembre->invoice_count);
        $this->assertEquals(1500, $this->kpiWeb(2026, 10)->revenue_ht);

        $this->actingAs($this->user)->deleteJson("/api/commandes/{$commande->id}/paiements/{$solde->json('paiement.id')}")->assertOk();

        $this->assertNull(MonthlyKpi::query()->where('metier', 'web')->where('month', 10)->first());
    }

    /**
     * @return array{Commande, CommandeArticle}
     */
    private function commandeAvecUnArticle(int $prix = 2400): array
    {
        $commande = Commande::factory()->create(['total' => $prix]);
        $article = CommandeArticle::factory()->for($commande)->create(['prix' => $prix, 'quantite' => 1]);

        return [$commande, $article];
    }

    private function couts(Commande $commande, CommandeArticle $article, float $prixAchat, float $livraison): void
    {
        $this->actingAs($this->user)->putJson("/api/commandes/{$commande->id}/couts", [
            'articles' => [['id' => $article->id, 'prix_achat_ht' => $prixAchat, 'frais_livraison_ht' => $livraison]],
        ])->assertOk();
    }

    /**
     * @param  array<string, mixed>  $donnees
     */
    private function changerStatut(Commande $commande, string $statut, array $donnees = []): void
    {
        $facture = ['facture' => ['nom' => 'Client Test', 'adresse' => "1 rue du Port\n22500 Paimpol"]];
        $reception = ['reception' => $commande->articles()->get()
            ->map(fn (CommandeArticle $article) => ['id' => $article->id, 'nature' => 'velo', 'unites' => [['velo' => 'SN-'.$article->id]]])
            ->all()];

        $this->actingAs($this->user)->putJson("/api/commandes/{$commande->id}/statut", ['statut' => $statut, ...$facture, ...$reception, ...$donnees])->assertOk();
        $this->assertSame($statut, $commande->fresh()->statut->value);
    }

    private function kpiWeb(int $year, int $month): MonthlyKpi
    {
        return MonthlyKpi::query()->where('metier', 'web')->where('year', $year)->where('month', $month)->sole();
    }
}
