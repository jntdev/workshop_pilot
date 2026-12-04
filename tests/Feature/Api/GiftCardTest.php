<?php

namespace Tests\Feature\Api;

use App\Models\GiftCard;
use App\Models\Quote;
use App\Models\QuotePayment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class GiftCardTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
    }

    #[Test]
    public function it_issues_a_gift_card_with_a_code_and_an_emission_movement(): void
    {
        $response = $this->actingAs($this->user)->postJson('/api/gift-cards', [
            'amount' => 80,
            'payment_method' => 'cb',
            'buyer_name' => 'Marie Le Goff',
            'beneficiary_name' => 'Paul',
            'expires_at' => now()->addYear()->toDateString(),
        ]);

        $response->assertCreated()
            ->assertJsonPath('initial_amount', 80)
            ->assertJsonPath('balance', 80)
            ->assertJsonPath('status', 'active')
            ->assertJsonPath('movements.0.type', 'emission');
        $this->assertMatchesRegularExpression('/^CC-[A-Z2-9]{4}-[A-Z2-9]{4}$/', $response->json('code'));
        $this->assertDatabaseHas('gift_cards', ['code' => $response->json('code'), 'user_id' => $this->user->id]);
    }

    #[Test]
    public function it_requires_an_amount_and_a_payment_method(): void
    {
        $this->actingAs($this->user)->postJson('/api/gift-cards', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['amount', 'payment_method']);
    }

    #[Test]
    public function it_debits_part_of_the_balance_then_the_rest(): void
    {
        $card = GiftCard::issue(['amount' => 50, 'payment_method' => 'liquide']);

        $this->actingAs($this->user)->postJson("/api/gift-cards/{$card->id}/debit", ['amount' => 32.5, 'note' => 'Antivol'])
            ->assertOk()
            ->assertJsonPath('balance', 17.5)
            ->assertJsonPath('movements.1.amount', -32.5);

        $this->actingAs($this->user)->postJson("/api/gift-cards/{$card->id}/debit", ['amount' => 17.5, 'note' => 'Pneu'])
            ->assertOk()
            ->assertJsonPath('balance', 0)
            ->assertJsonPath('status', 'epuisee');
    }

    #[Test]
    public function it_refuses_to_debit_more_than_the_balance(): void
    {
        $card = GiftCard::issue(['amount' => 30, 'payment_method' => 'cb']);

        $this->actingAs($this->user)->postJson("/api/gift-cards/{$card->id}/debit", ['amount' => 30.01, 'note' => 'Lampe'])
            ->assertUnprocessable();

        $this->assertSame('30.00', $card->fresh()->balance);
    }

    #[Test]
    public function it_refuses_an_expired_or_cancelled_card(): void
    {
        $expired = GiftCard::factory()->expired()->create();
        $this->actingAs($this->user)->postJson("/api/gift-cards/{$expired->id}/debit", ['amount' => 10, 'note' => 'X'])
            ->assertUnprocessable();

        $cancelled = GiftCard::issue(['amount' => 30, 'payment_method' => 'cb']);
        $cancelled->cancel();
        $this->actingAs($this->user)->postJson("/api/gift-cards/{$cancelled->id}/debit", ['amount' => 10, 'note' => 'X'])
            ->assertUnprocessable();
    }

    #[Test]
    public function a_used_card_cannot_be_cancelled(): void
    {
        $card = GiftCard::issue(['amount' => 30, 'payment_method' => 'cb']);
        $card->debit(10);

        $this->actingAs($this->user)->postJson("/api/gift-cards/{$card->id}/cancel")
            ->assertUnprocessable();
        $this->assertNull($card->fresh()->cancelled_at);
    }

    #[Test]
    public function it_finds_a_card_by_a_code_typed_loosely(): void
    {
        $card = GiftCard::factory()->create(['code' => 'CC-ABCD-EF23']);

        $this->actingAs($this->user)->getJson('/api/gift-cards/lookup?code=cc abcd ef23')
            ->assertOk()
            ->assertJsonPath('id', $card->id);

        $this->actingAs($this->user)->getJson('/api/gift-cards/lookup?code=CC-ZZZZ-ZZZZ')
            ->assertNotFound();
    }

    #[Test]
    public function a_quote_paid_by_gift_card_debits_the_card_and_deleting_the_payment_recredits_it(): void
    {
        $card = GiftCard::issue(['amount' => 100, 'payment_method' => 'cb']);
        $quote = Quote::factory()->create(['total_ttc' => 60]);

        $response = $this->actingAs($this->user)->postJson("/api/quotes/{$quote->id}/payments", [
            'amount' => 60,
            'method' => 'carte_cadeau',
            'gift_card_code' => $card->code,
            'paid_at' => '2026-12-04 10:00',
        ]);

        $response->assertCreated()->assertJsonPath('payment.gift_card_code', $card->code);
        $this->assertSame('40.00', $card->fresh()->balance);
        $this->assertDatabaseHas('gift_card_movements', ['gift_card_id' => $card->id, 'type' => 'utilisation', 'quote_id' => $quote->id]);

        $this->actingAs($this->user)->deleteJson('/api/quote-payments/'.$response->json('payment.id'))->assertOk();
        $this->assertSame('100.00', $card->fresh()->balance);
        $this->assertDatabaseHas('gift_card_movements', ['gift_card_id' => $card->id, 'type' => 'recredit', 'amount' => 60]);
    }

    #[Test]
    public function a_quote_payment_above_the_card_balance_is_refused_and_not_recorded(): void
    {
        $card = GiftCard::issue(['amount' => 20, 'payment_method' => 'cb']);
        $quote = Quote::factory()->create(['total_ttc' => 60]);

        $this->actingAs($this->user)->postJson("/api/quotes/{$quote->id}/payments", [
            'amount' => 60,
            'method' => 'carte_cadeau',
            'gift_card_code' => $card->code,
            'paid_at' => '2026-12-04 10:00',
        ])->assertUnprocessable();

        $this->assertSame(0, QuotePayment::count());
        $this->assertSame('20.00', $card->fresh()->balance);
    }

    #[Test]
    public function a_gift_card_payment_requires_a_known_code(): void
    {
        $quote = Quote::factory()->create();

        $this->actingAs($this->user)->postJson("/api/quotes/{$quote->id}/payments", [
            'amount' => 10, 'method' => 'carte_cadeau', 'paid_at' => '2026-12-04 10:00',
        ])->assertUnprocessable()->assertJsonValidationErrors(['gift_card_code']);

        $this->actingAs($this->user)->postJson("/api/quotes/{$quote->id}/payments", [
            'amount' => 10, 'method' => 'carte_cadeau', 'gift_card_code' => 'CC-ZZZZ-ZZZZ', 'paid_at' => '2026-12-04 10:00',
        ])->assertUnprocessable();
    }

    #[Test]
    public function daily_payments_count_the_card_sale_but_not_its_use(): void
    {
        $card = GiftCard::issue(['amount' => 50, 'payment_method' => 'liquide']);
        $quote = Quote::factory()->create(['total_ttc' => 50]);
        $this->actingAs($this->user)->postJson("/api/quotes/{$quote->id}/payments", [
            'amount' => 50, 'method' => 'carte_cadeau', 'gift_card_code' => $card->code, 'paid_at' => now()->format('Y-m-d H:i'),
        ])->assertCreated();

        $day = $this->actingAs($this->user)->getJson('/api/dashboard/payments-history')->json('days.'.now()->toDateString());

        $this->assertEquals(50, $day['by_source']['cartes_cadeaux']['liquide']);
        $this->assertEquals(0, array_sum($day['by_source']['atelier']));
        $this->assertEquals(50, $day['total']);
    }

    #[Test]
    public function a_donated_card_brings_no_cash_but_can_be_used(): void
    {
        $response = $this->actingAs($this->user)->postJson('/api/gift-cards', [
            'amount' => 100,
            'payment_method' => 'don',
            'buyer_name' => 'Les Vélos d\'Armor',
            'beneficiary_name' => 'Association de Paimpol',
        ]);
        $response->assertCreated()
            ->assertJsonPath('payment_method', 'don')
            ->assertJsonPath('buyer_name', 'Les Vélos d\'Armor');

        $this->actingAs($this->user)->postJson('/api/gift-cards/'.$response->json('id').'/debit', ['amount' => 40, 'note' => 'Casque'])
            ->assertOk()
            ->assertJsonPath('balance', 60);

        $days = $this->actingAs($this->user)->getJson('/api/dashboard/payments-history')->json('days');
        $this->assertEquals(0, collect($days)->sum('total'));
    }
}
