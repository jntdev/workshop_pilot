<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Copie de la facture déposée dans la base du site (table `factures`), pour que le client la retrouve dans
     * « Mon compte ». `NULL` : pas encore déposée (échec à l'émission, ou facture émise avant ce dépôt).
     */
    public function up(): void
    {
        Schema::table('commande_factures', function (Blueprint $table) {
            $table->dateTime('deposee_sur_site_le')->nullable()->after('pdf_chemin');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('commande_factures', function (Blueprint $table) {
            $table->dropColumn('deposee_sur_site_le');
        });
    }
};
