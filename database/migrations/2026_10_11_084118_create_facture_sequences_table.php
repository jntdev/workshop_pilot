<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Verrou de numérotation des factures : une ligne par série, verrouillée (SELECT … FOR UPDATE) le temps
     * d'attribuer un numéro et d'enregistrer la facture. La série « principale » est commune aux factures atelier
     * (devis facturés) et aux factures des commandes web.
     */
    public function up(): void
    {
        Schema::create('facture_sequences', function (Blueprint $table) {
            $table->id();
            $table->string('serie', 30)->unique();
            $table->timestamps();
        });

        DB::table('facture_sequences')->insert(['serie' => 'principale', 'created_at' => now(), 'updated_at' => now()]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('facture_sequences');
    }
};
