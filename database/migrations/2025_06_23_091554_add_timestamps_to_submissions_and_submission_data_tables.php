<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('utxvj_pm_submissions', function (Blueprint $table) {
            $table->timestamps(); // Adds created_at and updated_at
        });

        Schema::table('utxvj_pm_submission_data', function (Blueprint $table) {
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {        
        Schema::table('submissions', function (Blueprint $table) {
            $table->dropTimestamps(); // Drops both timestamps
        });

        Schema::table('submission_data', function (Blueprint $table) {
            $table->dropTimestamps();
        });
    }
};
