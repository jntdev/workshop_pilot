<?php

namespace Tests\Feature\Api;

use App\Models\DemandeRecontact;
use App\Models\DemandeRecontactTraitement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\CreatesSitePublicSchema;
use Tests\TestCase;

class DemandeRecontactTest extends TestCase
{
    use CreatesSitePublicSchema, RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createSitePublicSchema();
        $this->user = User::factory()->create(['name' => 'Julien']);
    }

    #[Test]
    public function it_lists_untreated_questions_by_default(): void
    {
        $traitee = DemandeRecontact::factory()->create();
        $aTraiter = DemandeRecontact::factory()->create(['message' => 'Existe en taille L ?', 'email_envoye_le' => null]);
        DemandeRecontactTraitement::factory()->create(['demande_recontact_id' => $traitee->id]);

        $this->actingAs($this->user)->getJson('/api/commandes/questions')
            ->assertOk()
            ->assertJsonCount(1, 'questions')
            ->assertJsonPath('questions.0.id', $aTraiter->id)
            ->assertJsonPath('questions.0.message', 'Existe en taille L ?')
            ->assertJsonPath('questions.0.email_vente_non_parti', true)
            ->assertJsonPath('questions.0.traitement', null);

        $this->actingAs($this->user)->getJson('/api/commandes/questions?filtre=toutes')
            ->assertOk()
            ->assertJsonCount(2, 'questions');
    }

    #[Test]
    public function it_marks_a_question_as_treated_and_back(): void
    {
        $demande = DemandeRecontact::factory()->create();

        $this->actingAs($this->user)->postJson("/api/commandes/questions/{$demande->id}/traitement")
            ->assertOk()
            ->assertJsonPath('traitement.par', 'Julien');
        $this->actingAs($this->user)->postJson("/api/commandes/questions/{$demande->id}/traitement")->assertOk();
        $this->assertDatabaseCount('demande_recontact_traitements', 1);
        $this->actingAs($this->user)->getJson('/api/commandes/compteurs')->assertJsonPath('questions_non_traitees', 0);

        $this->actingAs($this->user)->deleteJson("/api/commandes/questions/{$demande->id}/traitement")->assertOk();
        $this->assertDatabaseCount('demande_recontact_traitements', 0);
        $this->actingAs($this->user)->getJson('/api/commandes/compteurs')->assertJsonPath('questions_non_traitees', 1);
    }

    #[Test]
    public function it_marks_all_remaining_questions_as_treated(): void
    {
        $dejaTraitee = DemandeRecontact::factory()->create();
        DemandeRecontactTraitement::factory()->create(['demande_recontact_id' => $dejaTraitee->id]);
        DemandeRecontact::factory()->count(3)->create();

        $this->actingAs($this->user)->postJson('/api/commandes/questions/traiter-tout')
            ->assertOk()
            ->assertJsonPath('traitees', 3);

        $this->assertDatabaseCount('demande_recontact_traitements', 4);
        $this->actingAs($this->user)->getJson('/api/commandes/questions')->assertJsonCount(0, 'questions');
    }

    #[Test]
    public function it_returns_404_for_an_unknown_question(): void
    {
        $this->actingAs($this->user)->postJson('/api/commandes/questions/999/traitement')->assertNotFound();
        $this->assertDatabaseCount('demande_recontact_traitements', 0);
    }

    #[Test]
    public function it_rejects_an_unknown_filter(): void
    {
        $this->actingAs($this->user)->getJson('/api/commandes/questions?filtre=archives')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['filtre']);
    }
}
