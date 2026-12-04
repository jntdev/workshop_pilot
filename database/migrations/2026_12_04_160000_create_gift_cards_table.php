<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Cartes cadeaux : montant acheté, solde restant, acheteur et bénéficiaire, moyen de paiement à l'achat
     * (« don » : carte offerte par le magasin, à une association par exemple ; aucun encaissement).
     */
    public function up(): void
    {
        Schema::create('gift_cards', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->decimal('initial_amount', 10, 2);
            $table->decimal('balance', 10, 2);
            $table->foreignId('client_id')->nullable()->constrained()->nullOnDelete();
            $table->string('buyer_name')->nullable();
            $table->string('beneficiary_name')->nullable();
            $table->enum('payment_method', ['cb', 'liquide', 'cheque', 'virement', 'autre', 'don']);
            $table->dateTime('issued_at');
            $table->date('expires_at')->nullable();
            $table->text('note')->nullable();
            $table->dateTime('cancelled_at')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();

            $table->index('issued_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gift_cards');
    }
};
