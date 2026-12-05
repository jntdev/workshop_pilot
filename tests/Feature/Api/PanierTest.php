<?php

namespace Tests\Feature\Api;

use App\Models\CompteClient;
use App\Models\Panier;
use App\Models\PanierArticle;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\CreatesSitePublicSchema;
use Tests\TestCase;

class PanierTest extends TestCase
{
    use CreatesSitePublicSchema, RefreshDatabase;

    #[Test]
    public function it_lists_non_empty_carts_by_last_activity(): void
    {
        $this->createSitePublicSchema();
        $compte = CompteClient::factory()->create(['name' => 'Marie Dupont', 'email' => 'marie@exemple.fr']);
        Panier::factory()->create();
        $ancien = Panier::factory()->create(['updated_at' => CarbonImmutable::parse('2026-09-01')]);
        PanierArticle::factory()->for($ancien)->create();
        $recent = Panier::factory()->create(['user_id' => $compte->id, 'updated_at' => CarbonImmutable::parse('2026-10-09')]);
        PanierArticle::factory()->for($recent)->create(['prix' => 1000, 'quantite' => 2]);
        PanierArticle::factory()->for($recent)->create(['prix' => 300, 'quantite' => 1]);

        $this->actingAs(User::factory()->create())->getJson('/api/commandes/paniers')
            ->assertOk()
            ->assertJsonCount(2, 'paniers')
            ->assertJsonPath('paniers.0.id', $recent->id)
            ->assertJsonPath('paniers.0.compte_client.email', 'marie@exemple.fr')
            ->assertJsonPath('paniers.0.total', 2300)
            ->assertJsonCount(2, 'paniers.0.articles')
            ->assertJsonPath('paniers.1.id', $ancien->id)
            ->assertJsonPath('paniers.1.compte_client', null);
    }
}
