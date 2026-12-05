<?php

namespace Tests\Feature\Api;

use App\Models\Commande;
use App\Models\CommandePaiement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\CreatesSitePublicSchema;
use Tests\TestCase;

class CommandePaiementTest extends TestCase
{
    use CreatesSitePublicSchema, RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createSitePublicSchema();
        $this->user = User::factory()->create();
    }

    #[Test]
    public function it_records_a_payment_and_returns_the_remaining_amount(): void
    {
        $commande = Commande::factory()->create(['total' => 2490, 'total_confirme' => 2290]);

        $response = $this->actingAs($this->user)->postJson("/api/commandes/{$commande->id}/paiements", [
            'amount' => 1000,
            'method' => 'virement',
            'paid_at' => '2026-10-10T14:30',
            'note' => 'Acompte',
        ]);

        $response->assertCreated()
            ->assertJsonPath('paiement.method', 'virement')
            ->assertJsonPath('paiement.method_label', 'Virement')
            ->assertJsonPath('paiement.paid_at', '2026-10-10T14:30')
            ->assertJsonPath('montant_du', 2290);
        $this->assertEquals(1000, $response->json('total_regle'));
        $this->assertEquals(1290, $response->json('reste_a_du'));
        $this->assertDatabaseHas('commande_paiements', ['commande_id' => $commande->id, 'user_id' => $this->user->id, 'note' => 'Acompte']);
    }

    #[Test]
    public function it_deletes_a_payment(): void
    {
        $commande = Commande::factory()->create(['total' => 1500]);
        $paiement = CommandePaiement::factory()->create(['commande_id' => $commande->id, 'amount' => 1500]);

        $response = $this->actingAs($this->user)->deleteJson("/api/commandes/{$commande->id}/paiements/{$paiement->id}");

        $response->assertOk();
        $this->assertEquals(0, $response->json('total_regle'));
        $this->assertEquals(1500, $response->json('reste_a_du'));
        $this->assertDatabaseMissing('commande_paiements', ['id' => $paiement->id]);
    }

    #[Test]
    public function it_refuses_to_delete_a_payment_of_another_order(): void
    {
        $commande = Commande::factory()->create();
        $autre = Commande::factory()->create();
        $paiement = CommandePaiement::factory()->create(['commande_id' => $autre->id]);

        $this->actingAs($this->user)->deleteJson("/api/commandes/{$commande->id}/paiements/{$paiement->id}")->assertNotFound();

        $this->assertDatabaseHas('commande_paiements', ['id' => $paiement->id]);
    }

    #[Test]
    public function it_validates_the_payment(): void
    {
        $commande = Commande::factory()->create();

        $this->actingAs($this->user)->postJson("/api/commandes/{$commande->id}/paiements", [
            'amount' => 0,
            'method' => 'bitcoin',
        ])->assertUnprocessable()->assertJsonValidationErrors([
            'amount' => 'Le montant du paiement doit être supérieur à 0.',
            'method' => 'Le mode de paiement doit être : CB, Espèces, Chèque, Virement ou Autre.',
            'paid_at' => 'La date du paiement est obligatoire.',
        ]);
    }

    #[Test]
    public function it_returns_404_for_a_payment_on_an_unknown_order(): void
    {
        $this->actingAs($this->user)->postJson('/api/commandes/999/paiements', [
            'amount' => 10,
            'method' => 'cb',
            'paid_at' => '2026-10-10T14:30',
        ])->assertNotFound();

        $this->assertDatabaseCount('commande_paiements', 0);
    }
}
