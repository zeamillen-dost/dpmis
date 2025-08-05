<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddConceptIdToUtxvjPmSubmissionCsfTable extends Migration
{
    public function up(): void
    {
        Schema::table('utxvj_pm_submission_csf', function (Blueprint $table) {
            $table->unsignedBigInteger('concept_id')->nullable()->after('csfqset_id');
        });
    }

    public function down(): void
    {
        Schema::table('utxvj_pm_submission_csf', function (Blueprint $table) {
            $table->dropColumn('concept_id');
        });
    }
}
