<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Clean rows where MySQL stores "zero datetime" (0000-00-00 00:00:00) as numeric 0
        // Using "= 0" avoids strict-mode errors from invalid datetime literals.
        DB::statement("
            UPDATE `utxvj_pm_submission_data`
            SET
                `target_start_date` = NULL,
                `target_completion_date` = NULL
            WHERE `target_start_date` = 0
              AND `target_completion_date` = 0
        ");
    }

    public function down(): void
    {
        // No safe automatic rollback (we don't know the original intended dates).
        // Intentionally left blank.
    }
};
