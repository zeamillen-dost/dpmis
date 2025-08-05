<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateEstimatedBudgetaryTable extends Migration
{
    public function up()
    {
        Schema::create('utxvj_pm_submissions_estimatedbudgetary', function (Blueprint $table) {
            $table->id('concept_lib'); // Primary Key
            $table->unsignedBigInteger('lib_id')->nullable();
            $table->unsignedBigInteger('submission_id')->nullable();
            $table->unsignedBigInteger('concept_id');
            $table->decimal('eb_amount', 15, 2)->default(0);
            $table->timestamps();   
        });
    }

    public function down()
    {
        Schema::dropIfExists('utxvj_pm_submissions_estimatedbudgetary');
    }
}
