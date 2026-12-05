<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Questions des fiches du site public marquées « traitées » par le magasin
     * (`demande_recontact_id` : `demandes_recontact.id` de la base du site).
     */
    public function up(): void
    {
        Schema::create('demande_recontact_traitements', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('demande_recontact_id')->unique();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->dateTime('traitee_le');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('demande_recontact_traitements');
    }
};
