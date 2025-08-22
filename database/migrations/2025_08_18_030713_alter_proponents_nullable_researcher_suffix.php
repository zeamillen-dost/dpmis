<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AlterProponentsNullableResearcherSuffix extends Migration
{
    public function up()
    {
        Schema::table('utxvj_pm_submission_proponents', function (Blueprint $table) {
            $table->string('researcher_id', 50)->nullable()->change();
            $table->string('suffix_name', 255)->nullable()->change();
        });
    }

    public function down()
    {
        Schema::table('utxvj_pm_submission_proponents', function (Blueprint $table) {
            $table->string('researcher_id', 50)->nullable(false)->change();
            $table->string('suffix_name', 255)->nullable(false)->change();
        });
    }
}
