<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up()
    {
        // ✅ Fix invalid zero-date rows first (safe in strict mode)
        DB::statement("
          UPDATE utxvj_pm_call_proposals
          SET evaluation_start_date = COALESCE(
            CASE
              WHEN start_date IS NULL OR CAST(start_date AS CHAR) LIKE '0000-00-00%' THEN NULL
              ELSE DATE(start_date)
            END,
            CASE
              WHEN end_date IS NULL OR CAST(end_date AS CHAR) LIKE '0000-00-00%' THEN NULL
              ELSE DATE(end_date)
            END,
            CURDATE()
          )
          WHERE CAST(evaluation_start_date AS CHAR) = '0000-00-00'
        ");

        // ✅ Now your ALTER will work
        Schema::table('utxvj_pm_call_proposals', function (Blueprint $table) {
            $table->string('remarks', 255)->nullable()->change();
        });
    }

    public function down(): void
    {
        // optional rollback
        Schema::table('utxvj_pm_call_proposals', function (Blueprint $table) {
            $table->string('remarks', 255)->nullable(false)->change();
        });
    }
};
