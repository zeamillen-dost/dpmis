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
            $table->unsignedBigInteger('concept_id')->nullable()->after('call_proposal_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('utxvj_pm_submissions', function (Blueprint $table) {
            //
        });
    }
};
