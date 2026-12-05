<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Facture d'une commande web, figée à l'émission : `instantane` contient vendeur, client, lignes, TVA, paiements
     * et mentions tels qu'au jour de l'émission. Le PDF est produit depuis cet instantané, puis archivé.
     * Une facture émise ne se modifie ni ne se supprime : une annulation passera par un avoir.
     */
    public function up(): void
    {
        Schema::create('commande_factures', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('commande_id')->unique();
            $table->string('numero', 30)->unique();
            $table->dateTime('emise_le');
            $table->foreignId('client_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('total_ht', 10, 2);
            $table->decimal('total_tva', 10, 2);
            $table->decimal('total_ttc', 10, 2);
            $table->json('instantane');
            $table->string('pdf_chemin')->nullable();
            $table->dateTime('avoir_a_etablir_le')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('commande_factures');
    }
};
