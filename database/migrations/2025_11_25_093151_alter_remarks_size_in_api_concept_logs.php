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
        Schema::table('utxvj_pm_api_concept_logs', function (Blueprint $table) {
            $table->longText('remarks')->change();
        });
    }

    public function down()
    {
        Schema::table('utxvj_pm_api_concept_logs', function (Blueprint $table) {
            $table->string('remarks', 255)->change();
        });
    }

};
