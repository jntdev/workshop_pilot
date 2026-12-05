<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Coûts internes d'une ligne de commande web (prix d'achat, frais de livraison), pour calculer la marge.
     * Jamais montrés au client. `commande_article_id` et `commande_id` pointent vers la base du site (connexion
     * `tracking`) : pas de clé étrangère possible. `quantite` est recopiée de la ligne du site (figée) pour que les
     * KPI se recalculent sans la base du site.
     */
    public function up(): void
    {
        Schema::create('commande_article_couts', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('commande_id')->index();
            $table->unsignedBigInteger('commande_article_id')->unique();
            $table->unsignedTinyInteger('quantite');
            $table->decimal('prix_achat_ht', 10, 2)->nullable();
            $table->decimal('frais_livraison_ht', 10, 2)->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('commande_article_couts');
    }
};
