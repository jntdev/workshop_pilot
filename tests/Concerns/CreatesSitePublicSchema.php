<?php

namespace Tests\Concerns;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Base du site public (connexion `tracking`) en SQLite mémoire, avec les tables lues ou écrites par le backoffice.
 * Schéma recopié des migrations du site (`2026_10_12_…`, `2026_10_13_…`, `2026_10_14_…`, `2026_10_16_…`, `demandes_recontact`).
 */
trait CreatesSitePublicSchema
{
    protected function createSitePublicSchema(): void
    {
        config(['database.connections.tracking' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']]);
        DB::purge('tracking');

        $schema = Schema::connection('tracking');

        $schema->create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('telephone', 30)->nullable();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->string('role', 16)->default('client');
            $table->string('code_hash')->nullable();
            $table->timestamp('code_expire_le')->nullable();
            $table->unsignedTinyInteger('code_essais')->default(0);
            $table->rememberToken();
            $table->timestamps();
        });

        $schema->create('paniers', function (Blueprint $table) {
            $table->id();
            $table->string('jeton', 64)->unique();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        $schema->create('paniers_articles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('panier_id')->constrained('paniers')->cascadeOnDelete();
            $table->char('empreinte', 40);
            $this->colonnesArticle($table);
            $table->unique(['panier_id', 'empreinte']);
        });

        $schema->create('commandes', function (Blueprint $table) {
            $table->id();
            $table->string('numero', 20)->nullable()->unique();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('nom', 120);
            $table->string('email', 190)->index();
            $table->string('telephone', 30);
            $table->text('message')->nullable();
            $table->unsignedInteger('total');
            $table->unsignedInteger('total_confirme')->nullable();
            $table->string('statut', 20)->default('nouvelle')->index();
            $table->string('locale', 5);
            $table->timestamp('email_envoye_le')->nullable();
            $table->timestamps();
        });

        $schema->create('commandes_articles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('commande_id')->constrained('commandes')->cascadeOnDelete();
            $this->colonnesArticle($table);
        });

        $schema->create('factures', function (Blueprint $table) {
            $table->id();
            $table->foreignId('commande_id')->constrained('commandes')->cascadeOnDelete();
            $table->string('type', 10)->default('facture');
            $table->string('numero', 30)->unique();
            $table->timestamp('emise_le');
            $table->decimal('total_ttc', 10, 2);
            $table->binary('pdf');
            $table->timestamps();
        });

        $schema->create('demandes_recontact', function (Blueprint $table) {
            $table->id();
            $table->string('immat', 16)->index();
            $table->text('configuration');
            $table->string('slug', 120);
            $table->string('objet', 16)->nullable();
            $table->string('velo', 200);
            $table->json('details');
            $table->string('prix', 60)->nullable();
            $table->text('lien');
            $table->string('email')->nullable();
            $table->string('telephone', 30)->nullable();
            $table->text('message')->nullable();
            $table->string('locale', 5);
            $table->timestamp('email_envoye_le')->nullable();
            $table->timestamps();
        });
    }

    private function colonnesArticle(Blueprint $table): void
    {
        $table->string('immat', 16);
        $table->text('configuration');
        $table->string('slug', 120);
        $table->string('velo', 200);
        $table->json('details');
        $table->json('resume')->nullable();
        $table->json('options')->nullable();
        $table->unsignedInteger('prix');
        $table->unsignedTinyInteger('quantite')->default(1);
        $table->string('image', 300)->nullable();
        $table->text('lien');
        $table->timestamps();
    }
}
