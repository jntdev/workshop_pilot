<?php

namespace Tests\Feature\Api;

use App\Models\Client;
use App\Models\Quote;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * API AI : ajout et modification des lignes d'un devis existant.
 */
class AiQuoteLinesTest extends TestCase
{
    use RefreshDatabase;

    private const TOKEN = 'secret-ai-token';

    protected function setUp(): void
    {
        parent::setUp();
        config(['ai.token' => self::TOKEN]);
    }

    /**
     * @return array<string, string>
     */
    private function auth(): array
    {
        return ['Authorization' => 'Bearer '.self::TOKEN];
    }

    /**
     * @param  array<int, array<string, mixed>>  $lines
     * @return array<string, mixed>
     */
    private function createQuote(array $lines = []): array
    {
        return $this->postJson('/api/ai/quotes', [
            'client_id' => Client::factory()->create()->id,
            'bike_description' => 'Specialized noir trekking',
            'reception_comment' => 'Passage en mono plateau',
            'lines' => $lines,
        ], $this->auth())->assertCreated()->json();
    }

    #[Test]
    public function it_requires_the_token(): void
    {
        $quote = $this->createQuote();

        $this->postJson("/api/ai/quotes/{$quote['id']}/lines", ['lines' => [['title' => 'x', 'sale_price_ttc' => 10]]])
            ->assertUnauthorized();
    }

    #[Test]
    public function it_appends_lines_and_recomputes_the_totals(): void
    {
        $quote = $this->createQuote([
            ['title' => 'Diagnostic', 'sale_price_ttc' => 15, 'estimated_time_minutes' => 15],
        ]);

        $response = $this->postJson("/api/ai/quotes/{$quote['id']}/lines", ['lines' => [
            ['title' => 'Pédalier Shimano Deore M5100 170 mm 32 dents', 'reference' => '169813', 'purchase_price_ht' => 57.67, 'sale_price_ttc' => 115.34],
            ['title' => 'Chaîne SunRace 10V', 'quantity' => 1, 'purchase_price_ht' => 11.71, 'sale_price_ttc' => 23.42, 'estimated_time_minutes' => 10],
        ]], $this->auth());

        $response->assertCreated();
        $lines = $response->json('lines');
        $this->assertCount(3, $lines);
        $this->assertSame(['Diagnostic', 'Pédalier Shimano Deore M5100 170 mm 32 dents', 'Chaîne SunRace 10V'], array_column($lines, 'title'));
        $this->assertEquals(153.76, (float) $response->json('total_ttc'));
        $this->assertSame(25, $response->json('total_estimated_time_minutes'));
        $this->assertEquals(57.67, (float) $lines[1]['purchase_price_ht']);
        $this->assertEquals(96.11, (float) $lines[1]['sale_price_ht']);
        $this->assertDatabaseHas('quote_lines', ['quote_id' => $quote['id'], 'reference' => '169813', 'position' => 1]);
    }

    #[Test]
    public function it_updates_a_line_and_keeps_the_customer_price_when_none_is_sent(): void
    {
        $quote = $this->createQuote([
            ['title' => 'Cassette', 'quantity' => 1, 'purchase_price_ht' => 20, 'sale_price_ttc' => 60],
        ]);
        $lineId = $quote['lines'][0]['id'];

        $response = $this->patchJson("/api/ai/quotes/{$quote['id']}/lines/{$lineId}", [
            'title' => 'Cassette SunRace 10V 11-42',
            'quantity' => 2,
            'purchase_price_ht' => 26.11,
        ], $this->auth());

        $response->assertOk();
        $line = $response->json('lines.0');
        $this->assertSame('Cassette SunRace 10V 11-42', $line['title']);
        $this->assertEquals(60.0, (float) $line['sale_price_ttc']);
        $this->assertEquals(26.11, (float) $line['purchase_price_ht']);
        $this->assertEquals(120.0, (float) $line['line_total_ttc']);
        $this->assertEquals(120.0, (float) $response->json('total_ttc'));
        $this->assertEquals(47.78, (float) $response->json('margin_total_ht'));
    }

    #[Test]
    public function it_updates_the_sale_price_ht(): void
    {
        $quote = $this->createQuote([['title' => 'Main d\'oeuvre', 'sale_price_ttc' => 45]]);
        $lineId = $quote['lines'][0]['id'];

        $response = $this->patchJson("/api/ai/quotes/{$quote['id']}/lines/{$lineId}", ['sale_price_ht' => 50], $this->auth());

        $response->assertOk();
        $this->assertEquals(60.0, (float) $response->json('lines.0.sale_price_ttc'));
        $this->assertEquals(60.0, (float) $response->json('total_ttc'));
    }

    #[Test]
    public function it_applies_the_quote_discount_to_the_new_totals(): void
    {
        $quote = $this->createQuote();
        Quote::find($quote['id'])->update(['discount_type' => 'percent', 'discount_value' => 10]);

        $response = $this->postJson("/api/ai/quotes/{$quote['id']}/lines", ['lines' => [
            ['title' => 'Révision', 'sale_price_ht' => 100],
        ]], $this->auth());

        $response->assertCreated();
        $this->assertEquals(90.0, (float) $response->json('total_ht'));
        $this->assertEquals(108.0, (float) $response->json('total_ttc'));
    }

    #[Test]
    public function it_refuses_to_change_an_invoice(): void
    {
        $quote = $this->createQuote([['title' => 'Réglage', 'sale_price_ttc' => 15]]);
        Quote::find($quote['id'])->update(['invoiced_at' => now()]);
        $lineId = $quote['lines'][0]['id'];

        $this->postJson("/api/ai/quotes/{$quote['id']}/lines", ['lines' => [['title' => 'x', 'sale_price_ttc' => 10]]], $this->auth())
            ->assertUnprocessable();
        $this->patchJson("/api/ai/quotes/{$quote['id']}/lines/{$lineId}", ['quantity' => 3], $this->auth())
            ->assertUnprocessable();
        $this->assertDatabaseCount('quote_lines', 1);
    }

    #[Test]
    public function it_does_not_update_a_line_of_another_quote(): void
    {
        $first = $this->createQuote([['title' => 'Réglage', 'sale_price_ttc' => 15]]);
        $other = $this->createQuote();

        $this->patchJson("/api/ai/quotes/{$other['id']}/lines/{$first['lines'][0]['id']}", ['quantity' => 3], $this->auth())
            ->assertNotFound();
    }

    #[Test]
    public function it_requires_a_reference_for_a_line_to_order(): void
    {
        $quote = $this->createQuote();

        $this->postJson("/api/ai/quotes/{$quote['id']}/lines", ['lines' => [
            ['title' => 'Dérailleur', 'sale_price_ttc' => 51, 'needs_order' => true],
        ]], $this->auth())->assertUnprocessable();
    }

    #[Test]
    public function it_refuses_an_empty_update(): void
    {
        $quote = $this->createQuote([['title' => 'Réglage', 'sale_price_ttc' => 15]]);

        $this->patchJson("/api/ai/quotes/{$quote['id']}/lines/{$quote['lines'][0]['id']}", [], $this->auth())
            ->assertUnprocessable();
    }
}
