<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Règlements reçus pour une demande de commande du site public (`commande_id` : `commandes.id` de la base du site).
     */
    public function up(): void
    {
        Schema::create('commande_paiements', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('commande_id')->index();
            $table->decimal('amount', 10, 2);
            $table->string('method', 20);
            $table->dateTime('paid_at');
            $table->text('note')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('commande_paiements');
    }
};
