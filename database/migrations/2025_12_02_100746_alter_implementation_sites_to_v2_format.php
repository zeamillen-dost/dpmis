<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // 1) Make all columns nullable except site_id (PK) and country_id
        DB::statement("
            ALTER TABLE utxvj_pm_submission_implementation_sites
                MODIFY concept_id INT NULL,
                MODIFY submission_id INT NULL,
                MODIFY site VARCHAR(255) NULL,
                MODIFY region_id INT NULL,
                MODIFY municipality_id INT NULL,
                MODIFY province_id INT NULL,
                MODIFY barangay_id INT NULL,
                MODIFY foreign_barangay VARCHAR(255) NULL,
                MODIFY foreign_municipality VARCHAR(255) NULL,
                MODIFY foreign_district VARCHAR(255) NULL,
                MODIFY foreign_province VARCHAR(255) NULL,
                MODIFY foreign_region VARCHAR(255) NULL
        ");

        // 2) Optional cleanup: convert empty strings to NULL for text fields
        DB::statement("
            UPDATE utxvj_pm_submission_implementation_sites
            SET
              site = NULLIF(site, ''),
              foreign_barangay = NULLIF(foreign_barangay, ''),
              foreign_municipality = NULLIF(foreign_municipality, ''),
              foreign_district = NULLIF(foreign_district, ''),
              foreign_province = NULLIF(foreign_province, ''),
              foreign_region = NULLIF(foreign_region, '')
        ");

        // 3) Ensure timestamps are nullable (already are, but enforce)
        DB::statement("
            ALTER TABLE utxvj_pm_submission_implementation_sites
                MODIFY created_at TIMESTAMP NULL,
                MODIFY updated_at TIMESTAMP NULL
        ");
    }

    public function down(): void
    {
        // Best-effort rollback to stricter (similar to your old v1 rules).
        // WARNING: This can fail if NULLs exist.
        DB::statement("
            ALTER TABLE utxvj_pm_submission_implementation_sites
                MODIFY concept_id INT NULL,
                MODIFY submission_id INT UNSIGNED NULL,
                MODIFY site VARCHAR(255) NOT NULL,
                MODIFY region_id INT NULL,
                MODIFY municipality_id INT NOT NULL,
                MODIFY province_id INT NULL,
                MODIFY barangay_id INT NOT NULL,
                MODIFY foreign_barangay VARCHAR(255) NOT NULL,
                MODIFY foreign_municipality VARCHAR(255) NOT NULL,
                MODIFY foreign_district VARCHAR(255) NOT NULL,
                MODIFY foreign_province VARCHAR(255) NOT NULL,
                MODIFY foreign_region VARCHAR(255) NOT NULL
        ");
    }
};
