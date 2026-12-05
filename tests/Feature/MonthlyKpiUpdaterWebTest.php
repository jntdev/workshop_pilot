<?php

namespace Tests\Feature;

use App\Models\CommandeArticleCout;
use App\Models\CommandePaiement;
use App\Models\CommandeSuivi;
use App\Models\MonthlyKpi;
use App\Models\User;
use App\Services\Kpis\MonthlyKpiUpdater;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * KPI Web : CA au fil des paiements des commandes du site public, marge au passage à « Réglée ».
 * N'utilise que les tables du backoffice : aucun accès à la base du site.
 */
class MonthlyKpiUpdaterWebTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['company.vente_tva_rate' => 20]);
        $this->travelTo(CarbonImmutable::parse('2026-10-10 15:00:00'));
    }

    #[Test]
    public function a_month_combines_payments_received_and_orders_sold(): void
    {
        CommandePaiement::factory()->create(['commande_id' => 1, 'amount' => 1200, 'paid_at' => '2026-10-02 10:00']);
        CommandePaiement::factory()->create(['commande_id' => 1, 'amount' => 1200, 'paid_at' => '2026-10-05 10:00']);
        CommandePaiement::factory()->create(['commande_id' => 2, 'amount' => 600, 'paid_at' => '2026-10-06 10:00']);
        CommandePaiement::factory()->create(['commande_id' => 3, 'amount' => 999, 'paid_at' => '2026-11-01 10:00']);
        CommandeSuivi::factory()->create(['commande_id' => 1, 'vendue_le' => '2026-10-05 10:00', 'montant_vendu_ttc' => 2400]);
        CommandeArticleCout::factory()->create(['commande_id' => 1, 'quantite' => 2, 'prix_achat_ht' => 700, 'frais_livraison_ht' => 40]);

        (new MonthlyKpiUpdater)->rebuildWebKpiForMonth(2026, 10);

        $kpi = MonthlyKpi::query()->where('metier', 'web')->where('year', 2026)->where('month', 10)->sole();
        $this->assertEquals(3000, $kpi->revenue_ttc);
        $this->assertEquals(2500, $kpi->revenue_ht);
        $this->assertSame(2, $kpi->invoice_count);
        $this->assertEquals(560, $kpi->margin_ht);
    }

    #[Test]
    public function a_month_without_payments_nor_sales_is_removed(): void
    {
        MonthlyKpi::factory()->create(['metier' => 'web', 'year' => 2026, 'month' => 8, 'revenue_ht' => 100]);

        (new MonthlyKpiUpdater)->rebuildWebKpiForMonth(2026, 8);

        $this->assertSame(0, MonthlyKpi::query()->where('metier', 'web')->count());
    }

    #[Test]
    public function rebuilding_all_months_recreates_every_month_with_activity(): void
    {
        CommandePaiement::factory()->create(['commande_id' => 1, 'amount' => 120, 'paid_at' => '2026-07-14 10:00']);
        CommandeSuivi::factory()->create(['commande_id' => 1, 'vendue_le' => '2026-09-01 10:00', 'montant_vendu_ttc' => 120]);
        MonthlyKpi::factory()->create(['metier' => 'web', 'year' => 2025, 'month' => 1, 'revenue_ht' => 999]);

        $mois = (new MonthlyKpiUpdater)->rebuildAllWebKpis();

        $this->assertSame(2, $mois);
        $this->assertEqualsCanonicalizing([7, 9], MonthlyKpi::query()->where('metier', 'web')->pluck('month')->all());
        $this->assertEquals(100, MonthlyKpi::query()->where('metier', 'web')->where('month', 9)->sole()->margin_ht);
    }

    #[Test]
    public function the_rebuild_button_also_rebuilds_the_web_kpis(): void
    {
        CommandePaiement::factory()->create(['commande_id' => 1, 'amount' => 240, 'paid_at' => '2026-10-03 10:00']);

        $this->actingAs(User::factory()->create())->postJson('/api/dashboard/kpis/rebuild')
            ->assertOk()
            ->assertJsonPath('results.web', 1);

        $this->assertEquals(200, MonthlyKpi::query()->where('metier', 'web')->sole()->revenue_ht);
    }

    #[Test]
    public function the_dashboard_shows_a_web_column(): void
    {
        MonthlyKpi::factory()->create(['metier' => 'web', 'year' => 2026, 'month' => 10, 'invoice_count' => 2, 'revenue_ht' => 2500, 'margin_ht' => 560]);

        $this->actingAs(User::factory()->create())->get('/dashboard?year=2026&month=10')
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Dashboard')
                ->where('kpis.web.revenue', fn ($valeur) => (float) $valeur === 2500.0)
                ->where('kpis.web.margin', fn ($valeur) => (float) $valeur === 560.0)
                ->where('kpis.web.average_basket', fn ($valeur) => (float) $valeur === 1250.0)
                ->where('exercice_kpis.web.has_data', true));
    }
}
