<?php

namespace Tests\Feature\Api;

use App\Mail\GiftCardsMail;
use App\Models\GiftCard;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AiGiftCardTest extends TestCase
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

    #[Test]
    public function it_requires_the_ai_token(): void
    {
        $this->getJson('/api/ai/gift-cards')->assertUnauthorized();
        $this->postJson('/api/ai/gift-cards', ['amount' => 20, 'payment_method' => 'cb'])->assertUnauthorized();
        $this->assertSame(0, GiftCard::count());
    }

    #[Test]
    public function it_lists_cards_filtered_by_status_and_ids(): void
    {
        $active = GiftCard::factory()->create();
        $expired = GiftCard::factory()->expired()->create();
        $other = GiftCard::factory()->create();

        $this->getJson('/api/ai/gift-cards?status=expiree', $this->auth())
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.id', $expired->id);

        $this->getJson("/api/ai/gift-cards?ids={$active->id},{$other->id}", $this->auth())
            ->assertOk()
            ->assertJsonCount(2);
    }

    #[Test]
    public function a_dry_run_creation_records_nothing(): void
    {
        $this->postJson('/api/ai/gift-cards', [
            'amount' => 15,
            'payment_method' => 'don',
            'buyer_name' => "Les Vélos d'Armor",
            'beneficiary_name' => 'Amical Laïque Plouézec',
            'count' => 4,
            'dry_run' => true,
        ], $this->auth())
            ->assertOk()
            ->assertJsonPath('dry_run', true)
            ->assertJsonPath('count', 4)
            ->assertJsonPath('total', 60)
            ->assertJsonPath('encaissement', 0)
            ->assertJsonPath('card.expires_at', now()->addYear()->toDateString());

        $this->assertSame(0, GiftCard::count());
    }

    #[Test]
    public function it_creates_several_identical_cards_with_distinct_codes(): void
    {
        $response = $this->postJson('/api/ai/gift-cards', [
            'amount' => 15,
            'payment_method' => 'don',
            'beneficiary_name' => 'Amical Laïque Plouézec',
            'count' => 3,
        ], $this->auth());

        $response->assertCreated()->assertJsonCount(3);
        $this->assertSame(3, GiftCard::count());
        $this->assertCount(3, array_unique(array_column($response->json(), 'code')));
        $this->assertSame(3, GiftCard::query()->whereHas('movements', fn ($q) => $q->where('type', 'emission'))->count());
    }

    #[Test]
    public function creation_without_expiry_key_lasts_one_year_and_null_means_no_limit(): void
    {
        $this->postJson('/api/ai/gift-cards', ['amount' => 20, 'payment_method' => 'cb'], $this->auth())
            ->assertCreated()
            ->assertJsonPath('0.expires_at', now()->addYear()->toDateString());

        $this->postJson('/api/ai/gift-cards', ['amount' => 20, 'payment_method' => 'cb', 'expires_at' => null], $this->auth())
            ->assertCreated()
            ->assertJsonPath('0.expires_at', null);
    }

    #[Test]
    public function creation_refuses_more_than_fifty_cards(): void
    {
        $this->postJson('/api/ai/gift-cards', ['amount' => 20, 'payment_method' => 'cb', 'count' => 51], $this->auth())
            ->assertUnprocessable()
            ->assertJsonValidationErrors('count');
    }

    #[Test]
    public function it_updates_names_and_reports_the_changes(): void
    {
        $card = GiftCard::factory()->create(['buyer_name' => 'Les', 'beneficiary_name' => 'Amical']);

        $this->patchJson("/api/ai/gift-cards/{$card->id}", ['buyer_name' => "Les Vélos d'Armor", 'dry_run' => true], $this->auth())
            ->assertOk()
            ->assertJsonPath('dry_run', true)
            ->assertJsonPath('changes.buyer_name.avant', 'Les')
            ->assertJsonPath('changes.buyer_name.apres', "Les Vélos d'Armor");
        $this->assertSame('Les', $card->fresh()->buyer_name);

        $this->patchJson("/api/ai/gift-cards/{$card->id}", ['buyer_name' => "Les Vélos d'Armor"], $this->auth())
            ->assertOk()
            ->assertJsonPath('card.buyer_name', "Les Vélos d'Armor")
            ->assertJsonPath('card.beneficiary_name', 'Amical');
        $this->assertSame("Les Vélos d'Armor", $card->fresh()->buyer_name);
    }

    #[Test]
    public function update_refuses_the_amount_and_cancelled_cards(): void
    {
        $card = GiftCard::factory()->create();

        $this->patchJson("/api/ai/gift-cards/{$card->id}", ['amount' => 500], $this->auth())
            ->assertUnprocessable()
            ->assertJsonValidationErrors('amount');

        $this->patchJson("/api/ai/gift-cards/{$card->id}", [], $this->auth())->assertUnprocessable();

        $card->cancel();
        $this->patchJson("/api/ai/gift-cards/{$card->id}", ['beneficiary_name' => 'Paul'], $this->auth())
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Cette carte est annulée : elle ne se modifie plus.');
    }

    #[Test]
    public function it_downloads_a_list_as_an_a6_pdf(): void
    {
        $cards = GiftCard::factory()->count(5)->create();
        $ids = $cards->pluck('id')->implode(',');

        $response = $this->get("/api/ai/gift-cards/pdf?ids={$ids}&format=a6", $this->auth());

        $response->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringContainsString('cartes-cadeaux-A6-', $response->headers->get('Content-Disposition'));
        $pdf = $response->getContent();
        $this->assertStringStartsWith('%PDF', $pdf);
        $this->assertSame(2, preg_match_all('#/Type\s*/Page[^s]#', $pdf));
    }

    #[Test]
    public function pdf_names_a_single_card_after_its_code(): void
    {
        $card = GiftCard::factory()->create();

        $this->get("/api/ai/gift-cards/pdf?ids={$card->id}", $this->auth())
            ->assertOk()
            ->assertHeader('Content-Disposition', "attachment; filename=\"carte-cadeau-{$card->code}.pdf\"");
    }

    #[Test]
    public function pdf_refuses_missing_or_cancelled_cards(): void
    {
        $card = GiftCard::factory()->create();
        $cancelled = GiftCard::factory()->create();
        $cancelled->cancel();

        $this->getJson("/api/ai/gift-cards/pdf?ids={$card->id},999999", $this->auth())
            ->assertNotFound()
            ->assertJsonPath('missing_ids', [999999]);

        $this->getJson("/api/ai/gift-cards/pdf?ids={$card->id},{$cancelled->id}", $this->auth())
            ->assertUnprocessable()
            ->assertJsonPath('cancelled_ids', [$cancelled->id]);

        $this->getJson('/api/ai/gift-cards/pdf?ids=1&format=a4', $this->auth())
            ->assertUnprocessable()
            ->assertJsonValidationErrors('format');
    }

    #[Test]
    public function a_dry_run_send_shows_the_mail_without_sending(): void
    {
        Mail::fake();
        $cards = GiftCard::factory()->count(2)->create();

        $this->postJson('/api/ai/gift-cards/send', [
            'ids' => $cards->pluck('id')->all(),
            'format' => 'a6',
            'to' => 'asso@example.org',
            'dry_run' => true,
        ], $this->auth())
            ->assertOk()
            ->assertJsonPath('dry_run', true)
            ->assertJsonPath('to', 'asso@example.org')
            ->assertJsonPath('subject', "Vos cartes cadeaux Les Vélos d'Armor")
            ->assertJsonPath('pages', 1)
            ->assertJsonCount(2, 'cards');

        Mail::assertNothingSent();
    }

    #[Test]
    public function it_sends_the_cards_as_a_pdf_attachment(): void
    {
        Mail::fake();
        $card = GiftCard::factory()->create();

        $this->postJson('/api/ai/gift-cards/send', [
            'ids' => [$card->id],
            'to' => 'marie@example.org',
            'subject' => 'Ta carte cadeau',
            'message' => "Bonjour Marie,\n\nVoici ta carte.",
        ], $this->auth())
            ->assertOk()
            ->assertJsonPath('sent', true)
            ->assertJsonPath('attachment', "carte-cadeau-{$card->code}.pdf");

        Mail::assertSent(GiftCardsMail::class, function (GiftCardsMail $mail) use ($card) {
            return $mail->hasTo('marie@example.org')
                && $mail->subjectLine === 'Ta carte cadeau'
                && $mail->filename === "carte-cadeau-{$card->code}.pdf"
                && str_starts_with($mail->pdf, '%PDF');
        });
    }

    #[Test]
    public function send_refuses_an_invalid_address(): void
    {
        Mail::fake();
        $card = GiftCard::factory()->create();

        $this->postJson('/api/ai/gift-cards/send', ['ids' => [$card->id], 'to' => 'pas-une-adresse'], $this->auth())
            ->assertUnprocessable()
            ->assertJsonValidationErrors('to');

        Mail::assertNothingSent();
    }
}
