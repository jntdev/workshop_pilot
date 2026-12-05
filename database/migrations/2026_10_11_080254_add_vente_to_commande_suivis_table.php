<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Passage à « Réglée » (ou à un statut ultérieur) : date à laquelle la marge de la commande est comptée dans le
     * dashboard, et montant TTC retenu à ce moment-là (prix confirmé, sinon total demandé).
     */
    public function up(): void
    {
        Schema::table('commande_suivis', function (Blueprint $table) {
            $table->dateTime('vendue_le')->nullable()->after('note_interne')->index();
            $table->unsignedInteger('montant_vendu_ttc')->nullable()->after('vendue_le');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('commande_suivis', function (Blueprint $table) {
            $table->dropIndex(['vendue_le']);
            $table->dropColumn(['vendue_le', 'montant_vendu_ttc']);
        });
    }
};
