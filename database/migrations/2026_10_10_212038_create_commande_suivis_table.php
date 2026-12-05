<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Suivi magasin d'une demande de commande du site public. `commande_id` pointe vers `commandes.id` de la base
     * du site (connexion `tracking`) : pas de clé étrangère possible entre les deux bases.
     */
    public function up(): void
    {
        Schema::create('commande_suivis', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('commande_id')->unique();
            $table->foreignId('client_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedTinyInteger('delai_semaines')->nullable();
            $table->text('note_interne')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('commande_suivis');
    }
};
