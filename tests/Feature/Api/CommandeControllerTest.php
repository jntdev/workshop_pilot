<?php

namespace Tests\Feature\Api;

use App\Enums\CommandeStatut;
use App\Mail\CommandeStatutMail;
use App\Models\Client;
use App\Models\Commande;
use App\Models\CommandeArticle;
use App\Models\CommandeChangementStatut;
use App\Models\CommandePaiement;
use App\Models\CommandeSuivi;
use App\Models\CompteClient;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use RuntimeException;
use Tests\Concerns\CreatesSitePublicSchema;
use Tests\TestCase;

class CommandeControllerTest extends TestCase
{
    use CreatesSitePublicSchema, RefreshDatabase;

    /** Informations de facturation, exigées à l'entrée dans un statut vendu (la facture est alors émise). */
    private const FACTURE = ['nom' => 'Kunde Beispiel', 'adresse' => "Hauptstraße 1\n10115 Berlin"];

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createSitePublicSchema();
        $this->travelTo(CarbonImmutable::parse('2026-10-10 15:00:00'));
        config(['services.site_public.url' => 'https://lesvelosdarmor.bzh']);
        Storage::fake('local');
        $this->user = User::factory()->create();
    }

    #[Test]
    public function it_lists_orders_newest_first_with_counters(): void
    {
        $ancienne = Commande::factory()->statut(CommandeStatut::Confirmee)->create();
        $recente = Commande::factory()->emailVenteNonParti()->create();
        CommandeArticle::factory()->for($recente)->create(['velo' => 'Neomouv ADONIS 3', 'quantite' => 2]);

        $response = $this->actingAs($this->user)->getJson('/api/commandes');

        $response->assertOk()
            ->assertJsonPath('configured', true)
            ->assertJsonPath('commandes.0.id', $recente->id)
            ->assertJsonPath('commandes.0.numero', sprintf('CMD-%05d', $recente->id))
            ->assertJsonPath('commandes.0.statut', 'nouvelle')
            ->assertJsonPath('commandes.0.email_vente_non_parti', true)
            ->assertJsonPath('commandes.0.articles.0.velo', 'Neomouv ADONIS 3')
            ->assertJsonPath('commandes.0.articles.0.quantite', 2)
            ->assertJsonPath('commandes.1.id', $ancienne->id)
            ->assertJsonPath('compteurs.nouvelle', 1)
            ->assertJsonPath('compteurs.confirmee', 1)
            ->assertJsonPath('compteurs.toutes', 2)
            ->assertJsonPath('email_vente_non_parti', 1)
            ->assertJsonPath('pagination.total', 2);
    }

    #[Test]
    public function it_filters_by_status_and_searches_by_name_email_number_or_phone(): void
    {
        $dupont = Commande::factory()->create(['nom' => 'Marie Dupont', 'email' => 'marie@exemple.fr', 'telephone' => '0612345678']);
        Commande::factory()->statut(CommandeStatut::Annulee)->create(['nom' => 'Marie Dupont']);
        Commande::factory()->create(['nom' => 'Jean Martin']);

        $this->actingAs($this->user)->getJson('/api/commandes?statut=nouvelle&q=dupont')
            ->assertOk()
            ->assertJsonCount(1, 'commandes')
            ->assertJsonPath('commandes.0.id', $dupont->id)
            ->assertJsonPath('compteurs.toutes', 2)
            ->assertJsonPath('compteurs.annulee', 1);

        $this->actingAs($this->user)->getJson('/api/commandes?q=MARIE@exemple')->assertJsonCount(1, 'commandes');
        $this->actingAs($this->user)->getJson('/api/commandes?q='.$dupont->numero)->assertJsonPath('commandes.0.id', $dupont->id);
        $this->actingAs($this->user)->getJson('/api/commandes?q=06 12 34')->assertJsonPath('commandes.0.id', $dupont->id);
    }

    #[Test]
    public function it_rejects_an_unknown_status_filter(): void
    {
        $this->actingAs($this->user)->getJson('/api/commandes?statut=expediee')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['statut' => 'Ce statut de commande n\'existe pas.']);
    }

    #[Test]
    public function it_returns_counters_for_the_navigation_badge(): void
    {
        Commande::factory()->count(2)->create();
        Commande::factory()->statut(CommandeStatut::Reglee)->emailVenteNonParti()->create();

        $this->actingAs($this->user)->getJson('/api/commandes/compteurs')
            ->assertOk()
            ->assertExactJson([
                'configured' => true,
                'nouvelles' => 2,
                'email_vente_non_parti' => 1,
                'questions_non_traitees' => 0,
            ]);
    }

    #[Test]
    public function it_reports_when_the_site_database_is_not_configured(): void
    {
        config(['database.connections.tracking.database' => null]);

        $this->actingAs($this->user)->getJson('/api/commandes')->assertOk()->assertExactJson(['configured' => false]);
        $this->actingAs($this->user)->getJson('/api/commandes/compteurs')->assertOk()->assertExactJson(['configured' => false]);
        $this->actingAs($this->user)->putJson('/api/commandes/1/statut', ['statut' => 'confirmee'])->assertStatus(503);
    }

    #[Test]
    public function it_returns_503_when_the_site_database_is_unreachable(): void
    {
        Exceptions::fake();
        config(['database.connections.tracking' => [
            'driver' => 'mysql',
            'host' => '127.0.0.1',
            'port' => 1,
            'database' => 'introuvable',
            'username' => 'root',
            'password' => '',
            'options' => [\PDO::ATTR_TIMEOUT => 1],
        ]]);
        DB::purge('tracking');

        $this->actingAs($this->user)->getJson('/api/commandes')
            ->assertStatus(503)
            ->assertJsonPath('message', 'Impossible de joindre la base du site public.');

        Exceptions::assertReported(QueryException::class);
    }

    #[Test]
    public function it_requires_authentication(): void
    {
        $this->getJson('/api/commandes')->assertUnauthorized();
        $this->getJson('/api/commandes/compteurs')->assertUnauthorized();
        $this->getJson('/api/commandes/1')->assertUnauthorized();
        $this->putJson('/api/commandes/1/statut', ['statut' => 'confirmee'])->assertUnauthorized();
    }

    #[Test]
    public function it_shows_an_order_with_its_articles_tracking_and_client_suggestion(): void
    {
        $compte = CompteClient::factory()->create(['name' => 'Marie Dupont']);
        $commande = Commande::factory()->create([
            'user_id' => $compte->id,
            'nom' => 'Marie Dupont',
            'email' => 'marie@exemple.fr',
            'message' => 'Disponible en M ?',
        ]);
        CommandeArticle::factory()->for($commande)->create(['image' => 'images/catalogue/neomouv/adonis_thumb.webp', 'prix' => 1200, 'quantite' => 2]);
        CommandeArticle::factory()->for($commande)->configurableAdris()->create();
        $client = Client::factory()->create(['email' => 'marie@exemple.fr']);
        CommandePaiement::factory()->create(['commande_id' => $commande->id, 'amount' => 500]);
        $autre = Commande::factory()->create(['email' => 'marie@exemple.fr']);

        $response = $this->actingAs($this->user)->getJson("/api/commandes/{$commande->id}");

        $response->assertOk()
            ->assertJsonPath('commande.message', 'Disponible en M ?')
            ->assertJsonPath('commande.compte_client.name', 'Marie Dupont')
            ->assertJsonPath('commande.compte_client.confirme', true)
            ->assertJsonPath('commande.articles.0.image_url', 'https://lesvelosdarmor.bzh/images/catalogue/neomouv/adonis_thumb.webp')
            ->assertJsonPath('commande.articles.0.sous_total', 2400)
            ->assertJsonPath('commande.articles.0.est_configurable_adris', false)
            ->assertJsonPath('commande.articles.1.est_configurable_adris', true)
            ->assertJsonPath('commande.suivi.client', null)
            ->assertJsonPath('commande.rapprochement.client_trouve.id', $client->id)
            ->assertJsonPath('commande.rapprochement.identite_proposee', ['prenom' => 'Marie', 'nom' => 'Dupont'])
            ->assertJsonPath('commande.total_regle', 500)
            ->assertJsonPath('commande.autres_commandes.0.id', $autre->id)
            ->assertJsonCount(7, 'statuts');

        $this->assertSame((float) $commande->total - 500, (float) $response->json('commande.reste_a_du'));
        $this->assertArrayNotHasKey('password', $response->json('commande.compte_client'));
    }

    #[Test]
    public function it_returns_404_for_an_unknown_order(): void
    {
        $this->actingAs($this->user)->getJson('/api/commandes/999')->assertNotFound();
    }

    #[Test]
    public function confirming_writes_only_status_confirmed_price_and_timestamp_on_the_site(): void
    {
        Mail::fake();
        $commande = Commande::factory()->create(['total' => 2490, 'nom' => 'Marie Dupont']);
        $avant = (array) DB::connection('tracking')->table('commandes')->find($commande->id);

        $this->travel(1)->hours();
        $this->actingAs($this->user)->putJson("/api/commandes/{$commande->id}/statut", [
            'statut' => 'confirmee',
            'total_confirme' => 2290,
            'delai_semaines' => 3,
            'client' => ['prenom' => 'Marie', 'nom' => 'Dupont'],
        ])->assertOk()->assertJsonPath('email_envoye', true);

        $apres = (array) DB::connection('tracking')->table('commandes')->find($commande->id);
        $this->assertSame('confirmee', $apres['statut']);
        $this->assertEquals(2290, $apres['total_confirme']);
        $this->assertNotEquals($avant['updated_at'], $apres['updated_at']);

        $colonnesModifiables = ['statut', 'total_confirme', 'updated_at'];
        $this->assertSame(
            array_diff_key($avant, array_flip($colonnesModifiables)),
            array_diff_key($apres, array_flip($colonnesModifiables)),
        );
    }

    #[Test]
    public function confirming_records_tracking_history_and_creates_the_client(): void
    {
        Mail::fake();
        $commande = Commande::factory()->create(['email' => 'marie@exemple.fr', 'telephone' => '0612345678']);

        $this->actingAs($this->user)->putJson("/api/commandes/{$commande->id}/statut", [
            'statut' => 'confirmee',
            'delai_semaines' => 3,
            'client' => ['prenom' => 'Marie', 'nom' => 'Dupont'],
        ])->assertOk();

        $client = Client::query()->where('email', 'marie@exemple.fr')->firstOrFail();
        $this->assertSame('Marie', $client->prenom);
        $this->assertSame('06 12 34 56 78', $client->telephone);
        $this->assertSame('Site web', $client->origine_contact);

        $this->assertDatabaseHas('commande_suivis', ['commande_id' => $commande->id, 'client_id' => $client->id, 'delai_semaines' => 3]);
        $this->assertDatabaseHas('commande_changements_statut', [
            'commande_id' => $commande->id,
            'ancien_statut' => 'nouvelle',
            'nouveau_statut' => 'confirmee',
            'user_id' => $this->user->id,
        ]);
        $this->assertNotNull(CommandeChangementStatut::query()->sole()->email_client_envoye_le);
        $this->assertEquals($commande->total, $commande->fresh()->total_confirme);
    }

    #[Test]
    public function confirming_links_an_existing_client_found_by_email(): void
    {
        Mail::fake();
        $client = Client::factory()->create(['email' => 'marie@exemple.fr']);
        $commande = Commande::factory()->create(['email' => 'marie@exemple.fr']);

        $this->actingAs($this->user)->putJson("/api/commandes/{$commande->id}/statut", ['statut' => 'confirmee'])->assertOk();

        $this->assertSame($client->id, CommandeSuivi::query()->where('commande_id', $commande->id)->value('client_id'));
        $this->assertSame(1, Client::query()->count());
    }

    #[Test]
    public function confirming_links_an_existing_client_found_by_phone(): void
    {
        Mail::fake();
        Client::factory()->create(['telephone' => '07 00 00 00 00', 'email' => 'autre@exemple.fr']);
        $client = Client::factory()->create(['telephone' => '06 12 34 56 78', 'email' => null]);
        $commande = Commande::factory()->create(['email' => 'nouvelle@exemple.fr', 'telephone' => '+33612345678']);

        $this->actingAs($this->user)->putJson("/api/commandes/{$commande->id}/statut", ['statut' => 'confirmee'])->assertOk();

        $this->assertSame($client->id, CommandeSuivi::query()->where('commande_id', $commande->id)->value('client_id'));
    }

    #[Test]
    public function confirming_links_the_client_chosen_in_the_dialog(): void
    {
        Mail::fake();
        $choisi = Client::factory()->create();
        Client::factory()->create(['email' => 'marie@exemple.fr']);
        $commande = Commande::factory()->create(['email' => 'marie@exemple.fr']);

        $this->actingAs($this->user)->putJson("/api/commandes/{$commande->id}/statut", [
            'statut' => 'confirmee',
            'client_id' => $choisi->id,
        ])->assertOk();

        $this->assertSame($choisi->id, CommandeSuivi::query()->where('commande_id', $commande->id)->value('client_id'));
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function statutsNotifies(): array
    {
        return [
            'confirmée' => ['confirmee', 'Ihre Bestellung CMD-00001 ist bestätigt'],
            'réglée' => ['reglee', 'Zahlung für Ihre Bestellung CMD-00001 erhalten'],
            'prête' => ['prete', 'Ihre Bestellung CMD-00001 ist abholbereit'],
            'annulée' => ['annulee', 'Ihre Bestellung CMD-00001 wurde storniert'],
        ];
    }

    #[Test]
    #[DataProvider('statutsNotifies')]
    public function it_emails_the_client_in_their_language(string $statut, string $sujet): void
    {
        Mail::fake();
        $commande = Commande::factory()->create(['locale' => 'de', 'email' => 'kunde@beispiel.de']);
        $article = CommandeArticle::factory()->for($commande)->create(['velo' => 'Neomouv ADONIS 3']);
        $reception = [['id' => $article->id, 'nature' => 'vae', 'unites' => [['velo' => 'NM-001', 'batterie' => 'BAT-001']]]];

        $this->actingAs($this->user)->putJson("/api/commandes/{$commande->id}/statut", ['statut' => $statut, 'facture' => self::FACTURE, 'reception' => $reception])
            ->assertOk()
            ->assertJsonPath('email_envoye', true);

        Mail::assertSent(CommandeStatutMail::class, function (CommandeStatutMail $mail) use ($statut, $sujet) {
            $html = $mail->render();

            return $mail->hasTo('kunde@beispiel.de')
                && $mail->locale === 'de'
                && $mail->statut->value === $statut
                && $mail->hasReplyTo(config('company.vente_email'))
                && str_contains($html, 'Guten Tag')
                && str_contains($html, 'Neomouv ADONIS 3')
                && str_contains($html, 'https://lesvelosdarmor.bzh/de/compte')
                && $mail->withLocale('de', fn () => $mail->envelope()->subject) === $sujet;
        });
    }

    #[Test]
    public function the_confirmation_email_shows_the_confirmed_price_and_lead_time(): void
    {
        Mail::fake();
        $commande = Commande::factory()->create(['locale' => 'fr', 'total' => 2490]);

        $this->actingAs($this->user)->putJson("/api/commandes/{$commande->id}/statut", [
            'statut' => 'confirmee',
            'total_confirme' => 2290,
            'delai_semaines' => 3,
        ])->assertOk();

        Mail::assertSent(CommandeStatutMail::class, function (CommandeStatutMail $mail) {
            $html = $mail->render();

            return str_contains($html, 'Prix confirmé : 2 290 €')
                && str_contains($html, 'Ce prix remplace le total de 2 490 €')
                && str_contains($html, 'Délai : environ 3 semaines');
        });
    }

    #[Test]
    public function the_sent_message_has_html_and_plain_text_parts_in_the_client_language(): void
    {
        config(['location.rib' => ['iban' => 'FR76 1234', 'bic' => 'ABCDFRPP', 'titulaire' => 'Les vélos d\'Armor', 'banque' => 'Banque']]);
        $commande = Commande::factory()->create(['locale' => 'nl', 'nom' => 'Anke de Vries', 'email' => 'anke@voorbeeld.nl', 'total' => 1990]);
        CommandeArticle::factory()->for($commande)->configurableAdris()->create();

        $this->actingAs($this->user)->putJson("/api/commandes/{$commande->id}/statut", [
            'statut' => 'confirmee',
            'delai_semaines' => 1,
        ])->assertOk()->assertJsonPath('email_envoye', true);

        $messages = app('mailer')->getSymfonyTransport()->messages();
        $this->assertCount(1, $messages);
        $email = $messages->first()->getOriginalMessage();

        $this->assertSame('Uw bestelling CMD-00001 is bevestigd', $email->getSubject());
        $this->assertSame(config('company.vente_email'), $email->getReplyTo()[0]->getAddress());
        $this->assertStringContainsString('Beste Anke de Vries,', $email->getTextBody());
        $this->assertStringContainsString('Bevestigde prijs: 1 990 €', $email->getTextBody());
        $this->assertStringContainsString('Levertijd: ongeveer 1 week', $email->getTextBody());
        $this->assertStringContainsString('IBAN: FR76 1234', $email->getTextBody());
        $this->assertStringContainsString('Mededeling: CMD-00001', $email->getTextBody());
        $this->assertStringContainsString('Gekozen opties', $email->getTextBody());
        $this->assertStringContainsString('Les vélos d\'Armor', $email->getTextBody());
        $this->assertStringContainsString('Gekozen opties', $email->getHtmlBody());
    }

    #[Test]
    public function it_does_not_email_the_client_for_other_statuses(): void
    {
        Mail::fake();
        $commande = Commande::factory()->statut(CommandeStatut::Reglee)->create();

        foreach (['commandee', 'retiree', 'nouvelle'] as $statut) {
            $this->actingAs($this->user)->putJson("/api/commandes/{$commande->id}/statut", ['statut' => $statut])
                ->assertOk()
                ->assertJsonPath('email_envoye', null);
        }

        Mail::assertNothingSent();
        $this->assertSame(3, CommandeChangementStatut::query()->whereNull('email_client_envoye_le')->count());
        $this->assertSame('nouvelle', $commande->fresh()->statut->value);
    }

    #[Test]
    public function a_failed_email_does_not_undo_the_status_change(): void
    {
        Exceptions::fake();
        Mail::shouldReceive('to')->once()->andThrow(new RuntimeException('Serveur SMTP injoignable'));
        $commande = Commande::factory()->create();

        $this->actingAs($this->user)->putJson("/api/commandes/{$commande->id}/statut", ['statut' => 'prete', 'facture' => self::FACTURE])
            ->assertOk()
            ->assertJsonPath('email_envoye', false)
            ->assertJsonPath('message', 'Statut mis à jour, mais l\'e-mail au client n\'a pas pu partir. Prévenez-le autrement.');

        $this->assertSame('prete', $commande->fresh()->statut->value);
        $this->assertNull(CommandeChangementStatut::query()->sole()->email_client_envoye_le);
        Exceptions::assertReported(RuntimeException::class);
    }

    #[Test]
    public function it_validates_the_status_change(): void
    {
        $commande = Commande::factory()->create();

        $this->actingAs($this->user)->putJson("/api/commandes/{$commande->id}/statut", ['statut' => 'expediee'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['statut' => 'Ce statut de commande n\'existe pas.']);

        $this->actingAs($this->user)->putJson("/api/commandes/{$commande->id}/statut", [
            'statut' => 'confirmee',
            'client_id' => 999,
            'delai_semaines' => 80,
        ])->assertUnprocessable()->assertJsonValidationErrors(['client_id', 'delai_semaines']);

        $this->assertSame('nouvelle', $commande->fresh()->statut->value);
        $this->assertSame(0, CommandeChangementStatut::query()->count());
    }

    #[Test]
    public function it_updates_the_internal_note_and_lead_time(): void
    {
        $commande = Commande::factory()->create();

        $this->actingAs($this->user)->putJson("/api/commandes/{$commande->id}/suivi", ['note_interne' => 'Rappeler jeudi'])
            ->assertOk()
            ->assertJsonPath('note_interne', 'Rappeler jeudi');

        $this->actingAs($this->user)->putJson("/api/commandes/{$commande->id}/suivi", ['delai_semaines' => 0])
            ->assertOk()
            ->assertJsonPath('note_interne', 'Rappeler jeudi')
            ->assertJsonPath('delai_semaines', 0);

        $this->assertSame(1, CommandeSuivi::query()->where('commande_id', $commande->id)->count());
    }
}
