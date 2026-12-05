<?php

namespace Tests\Feature\Api;

use App\Enums\CommandeStatut;
use App\Mail\CommandeStatutMail;
use App\Models\Client;
use App\Models\Commande;
use App\Models\CommandeArticle;
use App\Models\CommandeFacture;
use App\Models\CommandePaiement;
use App\Models\CommandeSuivi;
use App\Models\FactureDeposee;
use App\Models\Quote;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\CreatesSitePublicSchema;
use Tests\TestCase;

/**
 * Facture des commandes web : émise au passage à un statut vendu, figée, jointe à l'e-mail « Réglée ».
 * Mentions obligatoires : features/30-commande-site-public/03-facture-mentions-legales.md
 */
class CommandeFactureTest extends TestCase
{
    use CreatesSitePublicSchema, RefreshDatabase;

    private const ADRESSE = "12 rue des Lilas\n22500 Paimpol";

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createSitePublicSchema();
        $this->travelTo(CarbonImmutable::parse('2026-10-10 15:00:00'));
        config(['company.vente_tva_rate' => 20]);
        Mail::fake();
        Storage::fake('local');
        $this->user = User::factory()->create();
    }

    #[Test]
    public function entering_a_sold_status_requires_the_billing_details(): void
    {
        $commande = $this->commande();

        $this->actingAs($this->user)->putJson("/api/commandes/{$commande->id}/statut", ['statut' => 'reglee'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['facture' => 'Renseignez les informations de facturation : la facture est émise au passage à ce statut.']);

        $this->assertSame('nouvelle', $commande->fresh()->statut->value);
        $this->assertSame(0, CommandeFacture::query()->count());
        Mail::assertNothingSent();
    }

    #[Test]
    public function the_invoice_is_issued_frozen_and_attached_to_the_paid_email(): void
    {
        $commande = $this->commande(total: 2400);
        CommandePaiement::factory()->create(['commande_id' => $commande->id, 'amount' => 2400, 'method' => 'virement', 'paid_at' => '2026-10-09 11:00']);

        $this->passerAReglee($commande, ['nom' => 'Marie Dupont', 'adresse' => self::ADRESSE])
            ->assertJsonPath('facture.numero', '20261010-1')
            ->assertJsonPath('facture.acquittee', true);

        $facture = CommandeFacture::query()->sole();
        $instantane = $facture->instantane;
        $this->assertSame('SAS', $instantane['vendeur']['forme_juridique']);
        $this->assertSame('984 374 736 00010', $instantane['vendeur']['siret']);
        $this->assertSame('FR57 984 374 736', $instantane['vendeur']['tva']);
        $this->assertSame(self::ADRESSE, $instantane['client']['adresse']);
        $this->assertSame($commande->numero, $instantane['commande']['numero']);
        $this->assertSame('VDA-TEST01', $instantane['lignes'][0]['reference']);
        $this->assertEquals(2000, $instantane['lignes'][0]['prix_unitaire_ht']);
        $this->assertEquals(2400, $instantane['lignes'][0]['total_ttc']);
        $this->assertEquals(2000, $facture->total_ht);
        $this->assertEquals(400, $facture->total_tva);
        $this->assertEquals(2400, $facture->total_ttc);
        $this->assertEquals(2400, $instantane['total_regle']);
        $this->assertSame('Livraison de biens', $instantane['mentions']['nature']);
        $this->assertSame('Escompte pour paiement anticipé : néant.', $instantane['mentions']['escompte']);
        $this->assertNotNull($instantane['mentions']['garantie']);
        $this->assertNull($instantane['mentions']['indemnite']);
        Storage::disk('local')->assertExists('factures/commandes/2026/facture-20261010-1.pdf');

        Mail::assertSent(CommandeStatutMail::class, function (CommandeStatutMail $mail) {
            $pieces = $mail->attachments();

            return $mail->statut === CommandeStatut::Reglee
                && count($pieces) === 1
                && $pieces[0]->as === 'facture-20261010-1.pdf'
                && str_contains($mail->render(), 'Votre facture n° 20261010-1 est jointe à cet e-mail.');
        });

        $this->actingAs($this->user)->getJson("/api/commandes/{$commande->id}")
            ->assertJsonPath('commande.facture.numero', '20261010-1')
            ->assertJsonPath('commande.facture.avoir_a_etablir_le', null);
    }

    #[Test]
    public function a_copy_of_the_invoice_is_deposited_in_the_client_account_on_the_site(): void
    {
        $commande = $this->commande(total: 2400);

        $this->passerAReglee($commande, ['nom' => 'Marie Dupont', 'adresse' => self::ADRESSE])
            ->assertJsonPath('facture.numero', '20261010-1');

        $copie = FactureDeposee::query()->sole();
        $this->assertSame($commande->id, (int) $copie->commande_id);
        $this->assertSame('facture', $copie->type);
        $this->assertSame('20261010-1', $copie->numero);
        $this->assertEquals(2400, $copie->total_ttc);
        $this->assertStringStartsWith('%PDF', $copie->pdf);
        $this->assertNotNull(CommandeFacture::query()->sole()->deposee_sur_site_le);
    }

    #[Test]
    public function a_failed_deposit_does_not_block_the_sale_and_can_be_retried(): void
    {
        Exceptions::fake();
        Schema::connection('tracking')->drop('factures');
        $commande = $this->commande();

        $this->passerAReglee($commande, ['nom' => 'Marie Dupont', 'adresse' => self::ADRESSE])
            ->assertJsonPath('facture.deposee_sur_site_le', null);

        $this->assertSame('reglee', $commande->fresh()->statut->value);
        Exceptions::assertReported(QueryException::class);

        $this->recreerTableFactures();
        $this->actingAs($this->user)->postJson("/api/commandes/{$commande->id}/facture/depot")
            ->assertOk()
            ->assertJsonPath('facture.numero', '20261010-1');

        $this->assertSame(1, FactureDeposee::query()->count());
        $this->assertNotNull(CommandeFacture::query()->sole()->deposee_sur_site_le);
    }

    #[Test]
    public function the_command_deposits_the_missing_invoices_without_duplicates(): void
    {
        $commande = $this->commande();
        $this->passerAReglee($commande, ['nom' => 'Marie Dupont', 'adresse' => self::ADRESSE]);
        CommandeFacture::query()->update(['deposee_sur_site_le' => null]);
        FactureDeposee::query()->delete();

        $this->artisan('commandes:deposer-factures')->expectsOutput('1 facture(s) déposée(s).')->assertSuccessful();
        $this->artisan('commandes:deposer-factures')->expectsOutput('0 facture(s) déposée(s).')->assertSuccessful();
        $this->artisan('commandes:deposer-factures', ['--toutes' => true])->assertSuccessful();

        $this->assertSame(1, FactureDeposee::query()->count());
    }

    #[Test]
    public function a_lower_confirmed_price_appears_as_a_discount_line(): void
    {
        $commande = $this->commande(total: 2400, totalConfirme: 2280);

        $this->passerAReglee($commande, ['nom' => 'Marie Dupont', 'adresse' => self::ADRESSE]);

        $facture = CommandeFacture::query()->sole();
        $remise = $facture->instantane['lignes'][1];
        $this->assertSame('Remise accordée', $remise['designation']);
        $this->assertEquals(-120, $remise['total_ttc']);
        $this->assertEquals(-100, $remise['total_ht']);
        $this->assertEquals(2280, $facture->total_ttc);
        $this->assertEquals(1900, $facture->total_ht);
        $this->assertEquals(380, $facture->total_tva);
    }

    #[Test]
    public function a_professional_client_gets_its_identifiers_and_the_recovery_fee(): void
    {
        $commande = $this->commande();

        $this->passerAReglee($commande, [
            'nom' => 'Jean Martin',
            'professionnel' => true,
            'raison_sociale' => 'Cycles Bretons SARL',
            'siren' => '123456789',
            'tva' => 'fr 12 123456789',
            'adresse' => '5 quai Morand, 22500 Paimpol',
        ]);

        $instantane = CommandeFacture::query()->sole()->instantane;
        $this->assertTrue($instantane['client']['professionnel']);
        $this->assertSame('Cycles Bretons SARL', $instantane['client']['raison_sociale']);
        $this->assertSame('123 456 789', $instantane['client']['siren']);
        $this->assertSame('FR12123456789', $instantane['client']['tva']);
        $this->assertStringContainsString('40 €', $instantane['mentions']['indemnite']);
        $this->assertNull($instantane['mentions']['garantie']);
    }

    #[Test]
    public function a_private_client_may_refuse_to_show_the_address(): void
    {
        $commande = $this->commande();

        $this->passerAReglee($commande, ['nom' => 'Marie Dupont', 'adresse_masquee' => true]);

        $client = CommandeFacture::query()->sole()->instantane['client'];
        $this->assertNull($client['adresse']);
        $this->assertTrue($client['adresse_masquee']);
    }

    #[Test]
    public function it_validates_the_billing_details(): void
    {
        $commande = $this->commande();

        $this->actingAs($this->user)->putJson("/api/commandes/{$commande->id}/statut", [
            'statut' => 'reglee',
            'facture' => ['nom' => 'Marie Dupont'],
        ])->assertUnprocessable()->assertJsonValidationErrors([
            'facture.adresse' => 'L\'adresse du client est obligatoire sur la facture, sauf si un particulier s\'y oppose.',
        ]);

        $this->actingAs($this->user)->putJson("/api/commandes/{$commande->id}/statut", [
            'statut' => 'reglee',
            'facture' => ['nom' => 'Jean Martin', 'professionnel' => true, 'adresse_masquee' => true, 'siren' => '12345'],
        ])->assertUnprocessable()->assertJsonValidationErrors(['facture.raison_sociale', 'facture.adresse', 'facture.siren']);

        $this->assertSame(0, CommandeFacture::query()->count());
    }

    #[Test]
    public function the_address_is_added_to_the_client_record_when_missing(): void
    {
        $commande = $this->commande();
        $client = Client::factory()->create(['adresse' => null]);
        CommandeSuivi::factory()->create(['commande_id' => $commande->id, 'client_id' => $client->id]);

        $this->passerAReglee($commande, ['nom' => 'Marie Dupont', 'adresse' => self::ADRESSE]);

        $this->assertSame(self::ADRESSE, $client->fresh()->adresse);
        $this->assertSame($client->id, CommandeFacture::query()->sole()->client_id);
    }

    #[Test]
    public function leaving_the_sold_statuses_flags_a_credit_note_and_coming_back_keeps_the_invoice(): void
    {
        $commande = $this->commande();
        $this->passerAReglee($commande, ['nom' => 'Marie Dupont', 'adresse' => self::ADRESSE]);

        $this->actingAs($this->user)->putJson("/api/commandes/{$commande->id}/statut", ['statut' => 'annulee'])->assertOk();
        $this->assertNotNull(CommandeFacture::query()->sole()->avoir_a_etablir_le);

        $this->actingAs($this->user)->putJson("/api/commandes/{$commande->id}/statut", ['statut' => 'reglee'])->assertOk();
        $this->actingAs($this->user)->putJson("/api/commandes/{$commande->id}/statut", ['statut' => 'commandee'])->assertOk();

        $facture = CommandeFacture::query()->sole();
        $this->assertNull($facture->avoir_a_etablir_le);
        $this->assertSame('20261010-1', $facture->numero);
    }

    #[Test]
    public function the_numbering_continues_after_a_workshop_invoice_of_the_day(): void
    {
        Quote::factory()->asInvoice()->create(['reference' => '20261010-1', 'invoiced_at' => '2026-10-10 09:00']);
        $commande = $this->commande();

        $this->passerAReglee($commande, ['nom' => 'Marie Dupont', 'adresse' => self::ADRESSE])
            ->assertJsonPath('facture.numero', '20261010-2');
    }

    #[Test]
    public function an_order_sold_without_invoice_can_be_invoiced_manually_once(): void
    {
        $vendue = $this->commande(statut: CommandeStatut::Retiree);
        $nonVendue = $this->commande();
        $facture = ['facture' => ['nom' => 'Marie Dupont', 'adresse' => self::ADRESSE]];

        $this->actingAs($this->user)->postJson("/api/commandes/{$nonVendue->id}/facture", $facture)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['facture']);

        $this->actingAs($this->user)->postJson("/api/commandes/{$vendue->id}/facture", $facture)
            ->assertCreated()
            ->assertJsonPath('facture.numero', '20261010-1');

        $this->actingAs($this->user)->postJson("/api/commandes/{$vendue->id}/facture", $facture)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['facture' => 'Cette commande a déjà la facture 20261010-1.']);
    }

    #[Test]
    public function the_pdf_is_served_inline(): void
    {
        $commande = $this->commande();
        $this->passerAReglee($commande, ['nom' => 'Marie Dupont', 'adresse' => self::ADRESSE]);

        $this->actingAs($this->user)->get("/vente/commandes/{$commande->id}/facture")
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('Content-Disposition', 'inline; filename="facture-20261010-1.pdf"');

        $this->actingAs($this->user)->get('/vente/commandes/999/facture')->assertNotFound();
    }

    private function recreerTableFactures(): void
    {
        Schema::connection('tracking')->create('factures', function (Blueprint $table) {
            $table->id();
            $table->foreignId('commande_id')->constrained('commandes')->cascadeOnDelete();
            $table->string('type', 10)->default('facture');
            $table->string('numero', 30)->unique();
            $table->timestamp('emise_le');
            $table->decimal('total_ttc', 10, 2);
            $table->binary('pdf');
            $table->timestamps();
        });
    }

    private function commande(int $total = 2400, ?int $totalConfirme = null, CommandeStatut $statut = CommandeStatut::Nouvelle): Commande
    {
        $commande = Commande::factory()->statut($statut)->create(['total' => $total, 'total_confirme' => $totalConfirme]);
        CommandeArticle::factory()->for($commande)->create(['prix' => $total, 'quantite' => 1, 'immat' => 'VDA-TEST01']);

        return $commande;
    }

    /**
     * @param  array<string, mixed>  $facture
     */
    private function passerAReglee(Commande $commande, array $facture): TestResponse
    {
        return $this->actingAs($this->user)
            ->putJson("/api/commandes/{$commande->id}/statut", ['statut' => 'reglee', 'facture' => $facture])
            ->assertOk();
    }
}
