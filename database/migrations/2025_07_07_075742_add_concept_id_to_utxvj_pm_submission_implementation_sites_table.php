<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('utxvj_pm_submission_implementation_sites', function (Blueprint $table) {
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

        // Update data to NULL except country_id
        // DB::table('utxvj_pm_submission_implementation_sites')->update([
        //     'site_id' => null,
        //     'concept_id' => null,
        //     'submission_id' => null,
        //     'site' => null,
        //     'region_id' => null,
        //     'municipality_id' => null,
        //     'province_id' => null,
        //     'barangay_id' => null,
        //     'foreign_barangay' => null,
        //     'foreign_municipality' => null,
        //     'foreign_district' => null,
        //     'foreign_province' => null,
        //     'foreign_region' => null,
        // ]);
    }


    public function down(): void
    {
        Schema::table('utxvj_pm_submission_implementation_sites', function (Blueprint $table) {
            // Drop foreign key first if you added it
            // $table->dropForeign(['concept_id']);
            $table->dropColumn('concept_id');
        });
    }
};
