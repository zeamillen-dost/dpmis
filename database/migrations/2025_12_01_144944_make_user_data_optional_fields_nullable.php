<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // utxvj_pm_user_data: institution_other -> nullable
        Schema::table('utxvj_pm_user_data', function (Blueprint $table) {
            $table->string('institution_other', 255)->nullable()->change();
        });

        // utxvj_pm_user_data_educations: awards -> nullable
        Schema::table('utxvj_pm_user_data_educations', function (Blueprint $table) {
            $table->string('awards', 255)->nullable()->change();
        });

        // utxvj_pm_user_data_projects: make these nullable
        Schema::table('utxvj_pm_user_data_projects', function (Blueprint $table) {
            $table->string('title')->nullable()->change();

            $table->date('start_date')->nullable()->change();
            $table->date('end_date')->nullable()->change();

            $table->unsignedBigInteger('funding_agency_id')->nullable()->change();
            $table->string('other_funding_agency', 255)->nullable()->change();

            $table->unsignedBigInteger('proponent_role_id')->nullable()->change();
            $table->unsignedBigInteger('project_status')->nullable()->change();

            $table->string('reference', 255)->nullable()->change();
        });
    }

    public function down(): void
    {
        // Revert back to NOT NULL (best-effort).
        // WARNING: This will fail if existing rows contain NULLs.
        Schema::table('utxvj_pm_user_data', function (Blueprint $table) {
            $table->string('institution_other', 255)->nullable(false)->default('')->change();
        });

        Schema::table('utxvj_pm_user_data_educations', function (Blueprint $table) {
            $table->string('awards', 255)->nullable(false)->default('')->change();
        });

        Schema::table('utxvj_pm_user_data_projects', function (Blueprint $table) {
            $table->string('title')->nullable(false)->default('')->change();

            // Use a safe default date if you ever rollback; adjust if you prefer.
            $table->date('start_date')->nullable(false)->default('1970-01-01')->change();
            $table->date('end_date')->nullable(false)->default('1970-01-01')->change();

            $table->unsignedBigInteger('funding_agency_id')->nullable(false)->default(0)->change();
            $table->string('other_funding_agency', 255)->nullable(false)->default('')->change();

            $table->unsignedBigInteger('proponent_role_id')->nullable(false)->default(0)->change();
            $table->unsignedBigInteger('project_status')->nullable(false)->default(0)->change();

            $table->string('reference', 255)->nullable(false)->default('')->change();
        });
    }
};
