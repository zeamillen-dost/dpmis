<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        /**
         * 1) CLEAN legacy invalid DATE values first (STRICT MODE SAFE).
         * This prevents MySQL from failing table rebuilds during ALTER TABLE.
         */
        DB::statement("
            UPDATE utxvj_pm_user_data_projects
            SET start_date = NULL
            WHERE start_date IS NOT NULL
            AND (
                    CAST(start_date AS CHAR) = '0000-00-00'
                OR SUBSTRING(CAST(start_date AS CHAR), 6, 2) = '00'
                OR SUBSTRING(CAST(start_date AS CHAR), 9, 2) = '00'
                OR CAST(SUBSTRING(CAST(start_date AS CHAR), 6, 2) AS UNSIGNED) > 12
                OR CAST(SUBSTRING(CAST(start_date AS CHAR), 9, 2) AS UNSIGNED) > 31
            )
        ");

        DB::statement("
            UPDATE utxvj_pm_user_data_projects
            SET end_date = NULL
            WHERE end_date IS NOT NULL
            AND (
                    CAST(end_date AS CHAR) = '0000-00-00'
                OR SUBSTRING(CAST(end_date AS CHAR), 6, 2) = '00'
                OR SUBSTRING(CAST(end_date AS CHAR), 9, 2) = '00'
                OR CAST(SUBSTRING(CAST(end_date AS CHAR), 6, 2) AS UNSIGNED) > 12
                OR CAST(SUBSTRING(CAST(end_date AS CHAR), 9, 2) AS UNSIGNED) > 31
            )
        ");


        /**
         * 2) utxvj_pm_user_data: institution_other -> NULL
         */
        Schema::table('utxvj_pm_user_data', function (Blueprint $table) {
            $table->string('institution_other', 255)->nullable()->change();
        });

        /**
         * 3) utxvj_pm_user_data_educations: awards -> NULL
         */
        Schema::table('utxvj_pm_user_data_educations', function (Blueprint $table) {
            $table->string('awards', 255)->nullable()->change();
        });

        /**
         * 4) utxvj_pm_user_data_projects: retain changes (make nullable)
         * Use raw SQL to avoid unintended charset/collation/type surprises.
         * (Your schema already shows most are nullable, but we enforce it anyway.)
         */
        DB::statement("
            ALTER TABLE utxvj_pm_user_data_projects
                MODIFY title TEXT NULL,
                MODIFY start_date DATE NULL,
                MODIFY end_date DATE NULL,
                MODIFY funding_agency_id INT NULL,
                MODIFY other_funding_agency VARCHAR(255) NULL,
                MODIFY proponent_role_id INT NULL,
                MODIFY project_status INT NULL,
                MODIFY reference VARCHAR(255) NULL
        ");
    }

    public function down(): void
    {
        // Best-effort rollback.
        // WARNING: This can fail if NULLs exist (so rollback may require manual updates).
        Schema::table('utxvj_pm_user_data', function (Blueprint $table) {
            $table->string('institution_other', 255)->nullable(false)->default('')->change();
        });

        Schema::table('utxvj_pm_user_data_educations', function (Blueprint $table) {
            $table->string('awards', 255)->nullable(false)->default('')->change();
        });

        DB::statement("
            ALTER TABLE utxvj_pm_user_data_projects
                MODIFY title TEXT NULL,
                MODIFY start_date DATE NULL,
                MODIFY end_date DATE NULL,
                MODIFY funding_agency_id INT NULL,
                MODIFY other_funding_agency VARCHAR(255) NULL,
                MODIFY proponent_role_id INT NULL,
                MODIFY project_status INT NULL,
                MODIFY reference VARCHAR(255) NULL
        ");
    }
};
