<?php

namespace Tests\Feature;

use App\Models\CommandeFacture;
use App\Models\Quote;
use App\Services\Facturation\NumerotationFactures;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Série commune des factures atelier et des factures des commandes web : AAAAMMJJ-N, sans doublon ni trou.
 */
class NumerotationFacturesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(CarbonImmutable::parse('2026-10-11 10:00:00'));
    }

    #[Test]
    public function the_first_invoice_of_the_day_is_number_one(): void
    {
        Quote::factory()->asInvoice()->create(['reference' => '20261010-4', 'invoiced_at' => '2026-10-10 17:00']);

        $this->assertSame('20261011-1', $this->attribuer());
    }

    #[Test]
    public function workshop_and_web_invoices_share_the_daily_sequence(): void
    {
        Quote::factory()->asInvoice()->create(['reference' => '20261011-1', 'invoiced_at' => '2026-10-11 09:00']);
        CommandeFacture::factory()->create(['numero' => '20261011-2']);

        $this->assertSame('20261011-3', $this->attribuer());
    }

    #[Test]
    public function deleted_invoices_keep_their_number_and_quotes_not_invoiced_are_ignored(): void
    {
        Quote::factory()->asInvoice()->create(['reference' => '20261011-1', 'invoiced_at' => '2026-10-11 09:00']);
        Quote::factory()->asInvoice()->create(['reference' => '20261011-2', 'invoiced_at' => '2026-10-11 09:30'])->delete();
        Quote::factory()->asQuote()->create(['reference' => '20261011-9']);

        $this->assertSame('20261011-3', $this->attribuer());
    }

    #[Test]
    public function converting_a_quote_continues_after_a_web_invoice(): void
    {
        CommandeFacture::factory()->create(['numero' => '20261011-1']);
        $quote = Quote::factory()->asQuote()->create(['reference' => 'DEV-1234']);

        $quote->convertToInvoice();

        $this->assertSame('20261011-2', $quote->fresh()->reference);
    }

    private function attribuer(): string
    {
        return DB::transaction(fn () => app(NumerotationFactures::class)->attribuer(now()));
    }
}
