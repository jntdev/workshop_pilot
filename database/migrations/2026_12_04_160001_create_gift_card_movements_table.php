<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Historique d'une carte cadeau : émission, utilisations (montant négatif), recrédits et annulation.
     */
    public function up(): void
    {
        Schema::create('gift_card_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('gift_card_id')->index();
            $table->enum('type', ['emission', 'utilisation', 'recredit', 'annulation']);
            $table->decimal('amount', 10, 2);
            $table->decimal('balance_after', 10, 2);
            $table->foreignId('quote_id')->nullable()->index();
            $table->foreignId('quote_payment_id')->nullable()->index();
            $table->string('note')->nullable();
            $table->foreignId('user_id')->nullable()->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gift_card_movements');
    }
};
