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
        Schema::create('utxvj_pm_api_concept_logs', function (Blueprint $table) {
            $table->id('api_concept_log_id');
            $table->unsignedBigInteger('api_id')->nullable(); // council API record ID
            $table->unsignedBigInteger('concept_id');
            $table->timestamp('date_added')->useCurrent();
            $table->tinyInteger('status'); // 0 = Error, 1 = Success
            $table->string('remarks')->nullable();
            $table->timestamps();
        });
    }


    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('api_concept_logs');
    }
};
