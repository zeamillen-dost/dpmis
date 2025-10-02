<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('utxvj_pm_submissions_conceptproposal', function (Blueprint $table) {
            // Add the type_of_project column as integer (nullable)
            $table->unsignedTinyInteger('type_of_project')->nullable()->after('program_type')
                ->comment('Type of Project: 1=Research and Development; 2=R&D Results Utilization; 3=Innovative Human Resource Development; 4=Provision of Quality S&T Service');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('utxvj_pm_submissions_conceptproposal', function (Blueprint $table) {
            $table->dropColumn('type_of_project');
        });
    }
};
