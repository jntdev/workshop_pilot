<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Bon de livraison d'une commande web, émis au retrait et figé : articles remis avec leurs numéros de série,
     * référence de la facture, client. Le PDF est imprimé et signé par le client au retrait.
     */
    public function up(): void
    {
        Schema::create('commande_bons_livraison', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('commande_id')->unique();
            $table->string('numero', 40)->unique();
            $table->dateTime('emis_le');
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->json('instantane');
            $table->string('pdf_chemin')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('commande_bons_livraison');
    }
};
