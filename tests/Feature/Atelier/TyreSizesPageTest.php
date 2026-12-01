<?php

namespace Tests\Feature\Atelier;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class TyreSizesPageTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function the_tyre_sizes_page_loads_via_inertia(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('atelier.tyre-sizes.index'));

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page->component('Atelier/TyreSizes/Index'));
    }

    #[Test]
    public function it_redirects_guests_to_login(): void
    {
        $response = $this->get('/atelier/tailles-pneus');

        $response->assertRedirect();
    }
}
