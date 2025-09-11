<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddConceptIdToSubmissionMessagesTable extends Migration
{
    public function up()
    {
        Schema::table('utxvj_pm_submission_messages', function (Blueprint $table) {
            $table->unsignedBigInteger('concept_id')->nullable()->after('submission_id');
        });
    }

    public function down()
    {
        Schema::table('utxvj_pm_submission_messages', function (Blueprint $table) {
            $table->dropColumn('concept_id');
        });
    }
}
