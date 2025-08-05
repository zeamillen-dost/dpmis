<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class DropEstimatedBudgetaryFromConceptproposalTable extends Migration
{
    public function up()
    {
        Schema::table('utxvj_pm_submissions_conceptproposal', function (Blueprint $table) {
            $table->dropColumn('estimated_budgetary');
        });
    }

    public function down()
    {
        Schema::table('utxvj_pm_submissions_conceptproposal', function (Blueprint $table) {
            $table->decimal('estimated_budgetary', 15, 2)->default(0);
        });
    }
}
