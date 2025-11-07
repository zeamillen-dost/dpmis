<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('utxvj_pm_api', function (Blueprint $table) {
            // Add the endpoint_concept column AFTER endpoint_statuses
            // (change the "after" column name if needed)
            $table->string('endpoint_concept', 255)
                  ->nullable()
                  ->after('endpoint_statuses');
        });

        // Set default value for existing rows
        DB::table('utxvj_pm_api')->update([
            'endpoint_concept' => '/v1/concept',
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('utxvj_pm_api', function (Blueprint $table) {
            $table->dropColumn('endpoint_concept');
        });
    }
};
