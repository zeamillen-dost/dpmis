<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddConceptIdToSubmissionStatusesTable extends Migration
{
    public function up()
    {
        Schema::table('utxvj_pm_submission_statuses', function (Blueprint $table) {
            // Add the concept_id column
            $table->unsignedBigInteger('concept_id')->nullable()->after('submission_id');
        });

        // Use raw SQL to force submission_id nullable update
        DB::statement('ALTER TABLE utxvj_pm_submission_statuses MODIFY submission_id BIGINT UNSIGNED NULL');
    }

    public function down()
    {
        Schema::table('utxvj_pm_submission_statuses', function (Blueprint $table) {
            // Drop concept_id
            $table->dropColumn('concept_id');

            // Make submission_id NOT NULL again (if needed)
            // $table->unsignedBigInteger('submission_id')->nullable(false)->change();
        });
    }
}
