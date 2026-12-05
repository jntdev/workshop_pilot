<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Paiement d'un devis par carte cadeau : mode « carte_cadeau » et carte débitée.
     */
    public function up(): void
    {
        if (Schema::getConnection()->getDriverName() !== 'sqlite') {
            DB::statement("ALTER TABLE quote_payments MODIFY COLUMN method ENUM('cb', 'liquide', 'cheque', 'virement', 'autre', 'carte_cadeau') NOT NULL");
        }

        Schema::table('quote_payments', function (Blueprint $table) {
            $table->foreignId('gift_card_id')->nullable()->after('method')->index();
        });
    }

    public function down(): void
    {
        Schema::table('quote_payments', function (Blueprint $table) {
            $table->dropIndex(['gift_card_id']);
            $table->dropColumn('gift_card_id');
        });

        if (Schema::getConnection()->getDriverName() !== 'sqlite') {
            DB::statement("UPDATE quote_payments SET method = 'autre' WHERE method = 'carte_cadeau'");
            DB::statement("ALTER TABLE quote_payments MODIFY COLUMN method ENUM('cb', 'liquide', 'cheque', 'virement', 'autre') NOT NULL");
        }
    }
};
