<?php

namespace Tests\Feature\Api;

use App\Enums\CommandeStatut;
use App\Models\Commande;
use App\Models\CommandeArticle;
use App\Models\CommandeArticleReception;
use App\Models\CommandeBonLivraison;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\CreatesSitePublicSchema;
use Tests\TestCase;

/**
 * Réception des vélos (nature, numéros de série du vélo et de la batterie, marquage) et bon de livraison au retrait.
 */
class CommandeReceptionTest extends TestCase
{
    use CreatesSitePublicSchema, RefreshDatabase;

    private User $user;

    private Commande $commande;

    private CommandeArticle $vae;

    private CommandeArticle $velos;

    private CommandeArticle $roues;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createSitePublicSchema();
        $this->travelTo(CarbonImmutable::parse('2026-10-10 15:00:00'));
        Mail::fake();
        Storage::fake('local');
        $this->user = User::factory()->create();

        $this->commande = Commande::factory()->create(['total' => 6497]);
        $this->vae = CommandeArticle::factory()->for($this->commande)->create(['velo' => 'Neomouv LINARIA NG', 'slug' => 'linaria-ng', 'prix' => 1499, 'quantite' => 1]);
        $this->velos = CommandeArticle::factory()->for($this->commande)->configurableAdris()->create(['prix' => 1999, 'quantite' => 2]);
        $this->roues = CommandeArticle::factory()->for($this->commande)->create(['velo' => 'Mavic Comete 55/65', 'slug' => 'mavic-comete-55-65', 'prix' => 1000, 'quantite' => 1]);
    }

    #[Test]
    public function the_order_detail_proposes_an_estimated_nature_for_each_line(): void
    {
        $this->actingAs($this->user)->getJson("/api/commandes/{$this->commande->id}")
            ->assertOk()
            ->assertJsonPath('commande.reception.complete', false)
            ->assertJsonPath('commande.reception.lignes.0.nature', 'vae')
            ->assertJsonPath('commande.reception.lignes.0.nature_estimee', true)
            ->assertJsonPath('commande.reception.lignes.1.nature', 'velo')
            ->assertJsonCount(2, 'commande.reception.lignes.1.unites')
            ->assertJsonPath('commande.reception.lignes.2.nature', 'accessoire')
            ->assertJsonCount(0, 'commande.reception.lignes.2.unites')
            ->assertJsonPath('commande.bon_livraison', null)
            ->assertJsonCount(3, 'natures');
    }

    #[Test]
    public function it_saves_the_reception_and_reports_what_is_missing(): void
    {
        $response = $this->actingAs($this->user)->putJson("/api/commandes/{$this->commande->id}/reception", [
            'reception' => [
                ['id' => $this->vae->id, 'nature' => 'vae', 'unites' => [['velo' => ' NM-001 ', 'batterie' => '', 'marquage' => 'PV-123']]],
                ['id' => $this->velos->id, 'nature' => 'velo', 'unites' => [['velo' => 'AD-1'], ['velo' => 'AD-2', 'batterie' => 'ignorée']]],
                ['id' => $this->roues->id, 'nature' => 'accessoire'],
            ],
        ]);

        $response->assertOk()
            ->assertJsonPath('reception.complete', false)
            ->assertJsonPath('reception.manquants', ['Neomouv LINARIA NG : n° de série de la batterie'])
            ->assertJsonPath('reception.lignes.0.unites.0.velo', 'NM-001')
            ->assertJsonPath('reception.lignes.0.unites.0.marquage', 'PV-123')
            ->assertJsonPath('reception.lignes.1.unites.1.velo', 'AD-2')
            ->assertJsonPath('reception.lignes.1.unites.1.batterie', null);

        $this->assertSame(3, CommandeArticleReception::query()->count());
        $this->assertSame([], CommandeArticleReception::query()->where('commande_article_id', $this->roues->id)->sole()->unites);
    }

    #[Test]
    public function it_rejects_an_article_of_another_order_and_an_unknown_nature(): void
    {
        $autre = CommandeArticle::factory()->create();

        $this->actingAs($this->user)->putJson("/api/commandes/{$this->commande->id}/reception", [
            'reception' => [['id' => $autre->id, 'nature' => 'velo']],
        ])->assertUnprocessable()->assertJsonValidationErrors(['reception.0.id' => 'Cet article n\'appartient pas à la commande.']);

        $this->actingAs($this->user)->putJson("/api/commandes/{$this->commande->id}/reception", [
            'reception' => [['id' => $this->vae->id, 'nature' => 'trottinette']],
        ])->assertUnprocessable()->assertJsonValidationErrors(['reception.0.nature' => 'La nature doit être : VAE, vélo ou accessoire.']);

        $this->assertSame(0, CommandeArticleReception::query()->count());
    }

    #[Test]
    public function ready_for_collection_requires_every_serial_number(): void
    {
        $this->passerA('reglee', ['facture' => ['nom' => 'Marie Dupont', 'adresse_masquee' => true]])->assertOk();

        $this->passerA('prete')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['reception']);
        $this->assertSame('reglee', $this->commande->fresh()->statut->value);

        $this->passerA('prete', ['reception' => $this->receptionComplete()])->assertOk();

        $this->assertSame('prete', $this->commande->fresh()->statut->value);
        $this->assertSame(3, CommandeArticleReception::query()->count());
    }

    #[Test]
    public function collection_issues_the_delivery_note_with_the_serial_numbers(): void
    {
        $this->passerA('reglee', ['facture' => ['nom' => 'Marie Dupont', 'adresse' => "12 rue des Lilas\n22500 Paimpol"]])->assertOk();
        $this->passerA('prete', ['reception' => $this->receptionComplete()])->assertOk();

        $this->passerA('retiree')
            ->assertOk()
            ->assertJsonPath('bon_livraison.numero', 'BL-'.$this->commande->numero);

        $bon = CommandeBonLivraison::query()->sole();
        $lignes = $bon->instantane['lignes'];
        $this->assertSame('Vélo à assistance électrique', $lignes[0]['nature']);
        $this->assertSame(['velo' => 'NM-001', 'batterie' => 'BAT-001', 'marquage' => null], $lignes[0]['unites'][0]);
        $this->assertSame('AD-2', $lignes[1]['unites'][1]['velo']);
        $this->assertSame([], $lignes[2]['unites']);
        $this->assertSame('20261010-1', $bon->instantane['facture']['numero']);
        $this->assertSame("12 rue des Lilas\n22500 Paimpol", $bon->instantane['client']['adresse']);
        Storage::disk('local')->assertExists('bons-livraison/commandes/2026/'.mb_strtolower($bon->numero).'.pdf');

        $this->actingAs($this->user)->get("/vente/commandes/{$this->commande->id}/bon-livraison")
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
    }

    #[Test]
    public function serial_numbers_are_frozen_once_the_delivery_note_is_issued(): void
    {
        $this->commande->forceFill(['statut' => CommandeStatut::Prete])->save();
        $this->passerA('retiree', ['reception' => $this->receptionComplete()])->assertOk();

        $this->actingAs($this->user)->putJson("/api/commandes/{$this->commande->id}/reception", ['reception' => $this->receptionComplete()])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['reception']);
    }

    /**
     * @param  array<string, mixed>  $donnees
     */
    private function passerA(string $statut, array $donnees = []): TestResponse
    {
        return $this->actingAs($this->user)->putJson("/api/commandes/{$this->commande->id}/statut", ['statut' => $statut, ...$donnees]);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function receptionComplete(): array
    {
        return [
            ['id' => $this->vae->id, 'nature' => 'vae', 'unites' => [['velo' => 'NM-001', 'batterie' => 'BAT-001']]],
            ['id' => $this->velos->id, 'nature' => 'velo', 'unites' => [['velo' => 'AD-1'], ['velo' => 'AD-2']]],
            ['id' => $this->roues->id, 'nature' => 'accessoire'],
        ];
    }
}
