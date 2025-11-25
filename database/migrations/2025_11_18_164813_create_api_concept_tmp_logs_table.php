<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up()
    {
        Schema::create('utxvj_pm_api_concept_tmp_logs', function (Blueprint $table) {
            $table->id('api_concept_log_id');
            $table->unsignedBigInteger('concept_id');
            $table->unsignedBigInteger('agency_id');
            $table->tinyInteger('sending')->default(0); // 0 = pending, 1 = error
            $table->timestamp('date_added')->useCurrent();
        });
    }


    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('api_concept_tmp_logs');
    }
};
