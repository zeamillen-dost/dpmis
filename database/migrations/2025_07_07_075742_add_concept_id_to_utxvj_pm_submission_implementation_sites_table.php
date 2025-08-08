<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('utxvj_pm_submission_implementation_sites', function (Blueprint $table) {
            // Make submission_id nullable
            $table->unsignedBigInteger('submission_id')->nullable()->change();

            // Add new columns
            $table->unsignedBigInteger('concept_id')->nullable()->after('submission_id');
            $table->unsignedBigInteger('region_id')->nullable()->after('submission_id');
            $table->unsignedBigInteger('province_id')->nullable()->after('submission_id');

            // Make existing columns nullable
            $table->string('site')->nullable()->change();
            $table->unsignedBigInteger('municipality_id')->nullable()->change();
            $table->unsignedBigInteger('barangay_id')->nullable()->change();
            $table->string('foreign_barangay')->nullable()->change();
            $table->string('foreign_municipality')->nullable()->change();
            $table->string('foreign_district')->nullable()->change();
            $table->string('foreign_province')->nullable()->change();
            $table->string('foreign_region')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('utxvj_pm_submission_implementation_sites', function (Blueprint $table) {
            $table->dropColumn(['concept_id', 'region_id', 'province_id']);

            // Note: Reverting nullable changes must be done manually if required
        });
    }
};
