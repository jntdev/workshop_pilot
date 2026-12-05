<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Réception d'une ligne de commande web : nature choisie par le magasin (VAE, vélo, accessoire) et numéros de
     * chaque exemplaire (`unites` : une entrée par unité, avec le n° de série du vélo, celui de la batterie pour un VAE
     * et le n° de marquage). `commande_article_id` pointe vers la base du site (connexion `tracking`).
     */
    public function up(): void
    {
        Schema::create('commande_article_receptions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('commande_id')->index();
            $table->unsignedBigInteger('commande_article_id')->unique();
            $table->string('nature', 20);
            $table->json('unites');
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('commande_article_receptions');
    }
};
