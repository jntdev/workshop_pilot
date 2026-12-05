<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Historique des changements de statut d'une demande de commande du site public : qui, quand, et si l'e-mail
     * au client est parti. Une ligne d'historique ne change pas : pas d'`updated_at`.
     */
    public function up(): void
    {
        Schema::create('commande_changements_statut', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('commande_id')->index();
            $table->string('ancien_statut', 20);
            $table->string('nouveau_statut', 20);
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('email_client_envoye_le')->nullable();
            $table->timestamp('created_at')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('commande_changements_statut');
    }
};
