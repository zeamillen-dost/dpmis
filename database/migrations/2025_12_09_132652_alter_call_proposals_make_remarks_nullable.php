<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up()
    {
        // ✅ Fix invalid zero dates that break ALTER TABLE in strict mode
        DB::statement("
            UPDATE utxvj_pm_call_proposals
            SET evaluation_start_date =
              COALESCE(
                NULLIF(start_date, '0000-00-00'),
                NULLIF(end_date, '0000-00-00'),
                CURDATE()
              )
            WHERE evaluation_start_date = '0000-00-00'
        ");

        Schema::table('utxvj_pm_call_proposals', function (Blueprint $table) {
            $table->text('remarks')->nullable()->change();
        });
    }

    public function down(): void
    {
        // optional rollback: make it NOT NULL again
        DB::statement("UPDATE utxvj_pm_call_proposals SET remarks = '' WHERE remarks IS NULL");

        Schema::table('utxvj_pm_call_proposals', function (Blueprint $table) {
            $table->text('remarks')->nullable(false)->change();
        });
    }
};
