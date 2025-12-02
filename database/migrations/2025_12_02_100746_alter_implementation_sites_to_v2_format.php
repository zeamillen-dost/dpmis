<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // 1) Add missing columns first (no change() needed)
        Schema::table('utxvj_pm_submission_implementation_sites', function (Blueprint $table) {
            if (!Schema::hasColumn('utxvj_pm_submission_implementation_sites', 'region_id')) {
                $table->integer('region_id')->nullable()->after('country_id');
            }

            if (!Schema::hasColumn('utxvj_pm_submission_implementation_sites', 'province_id')) {
                $table->integer('province_id')->nullable()->after('municipality_id');
            }

            if (!Schema::hasColumn('utxvj_pm_submission_implementation_sites', 'created_at')) {
                $table->timestamp('created_at')->nullable()->after('foreign_region');
            }

            if (!Schema::hasColumn('utxvj_pm_submission_implementation_sites', 'updated_at')) {
                $table->timestamp('updated_at')->nullable()->after('created_at');
            }
        });

        // 2) Normalize existing data that would break NOT NULL -> NULL changes (safe even if already ok)
        // Convert "None" / empty to NULL for foreign fields and site, in case your old table used defaults.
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

        // 3) Modify columns to match v2 (requires doctrine/dbal)
        Schema::table('utxvj_pm_submission_implementation_sites', function (Blueprint $table) {
            // submission_id: int(11) (remove unsigned)
            $table->integer('submission_id')->nullable()->change();

            // site nullable
            $table->string('site', 255)->nullable()->change();

            // ids nullable like v2 (country_id stays NOT NULL)
            $table->integer('municipality_id')->nullable()->change();
            $table->integer('barangay_id')->nullable()->change();

            // foreign fields nullable
            $table->string('foreign_barangay', 255)->nullable()->change();
            $table->string('foreign_municipality', 255)->nullable()->change();
            $table->string('foreign_district', 255)->nullable()->change();
            $table->string('foreign_province', 255)->nullable()->change();
            $table->string('foreign_region', 255)->nullable()->change();
        });
    }

    public function down(): void
    {
        // Best-effort rollback (may fail if NULLs exist; adjust as needed for your legacy rules)
        Schema::table('utxvj_pm_submission_implementation_sites', function (Blueprint $table) {
            if (Schema::hasColumn('utxvj_pm_submission_implementation_sites', 'region_id')) {
                $table->dropColumn('region_id');
            }

            if (Schema::hasColumn('utxvj_pm_submission_implementation_sites', 'province_id')) {
                $table->dropColumn('province_id');
            }

            if (Schema::hasColumn('utxvj_pm_submission_implementation_sites', 'created_at')) {
                $table->dropColumn('created_at');
            }

            if (Schema::hasColumn('utxvj_pm_submission_implementation_sites', 'updated_at')) {
                $table->dropColumn('updated_at');
            }

            // revert types (approximate original v1)
            $table->unsignedInteger('submission_id')->nullable()->change();

            $table->string('site', 255)->nullable(false)->default('')->change();
            $table->integer('municipality_id')->nullable(false)->default(0)->change();
            $table->integer('barangay_id')->nullable(false)->default(0)->change();

            $table->string('foreign_barangay', 255)->nullable(false)->default('')->change();
            $table->string('foreign_municipality', 255)->nullable(false)->default('')->change();
            $table->string('foreign_district', 255)->nullable(false)->default('')->change();
            $table->string('foreign_province', 255)->nullable(false)->default('')->change();
            $table->string('foreign_region', 255)->nullable(false)->default('')->change();
        });
    }
};
