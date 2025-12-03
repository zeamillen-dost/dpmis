<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('utxvj_pm_submission_csf', function (Blueprint $table) {
            // v2: concept_id (nullable)
            if (!Schema::hasColumn('utxvj_pm_submission_csf', 'concept_id')) {
                $table->unsignedBigInteger('concept_id')->nullable()->after('csfqset_id');
            }

            // v2: timestamps
            if (!Schema::hasColumn('utxvj_pm_submission_csf', 'created_at')) {
                $table->timestamp('created_at')->nullable()->after('date_submitted');
            }

            if (!Schema::hasColumn('utxvj_pm_submission_csf', 'updated_at')) {
                $table->timestamp('updated_at')->nullable()->after('created_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('utxvj_pm_submission_csf', function (Blueprint $table) {
            if (Schema::hasColumn('utxvj_pm_submission_csf', 'updated_at')) {
                $table->dropColumn('updated_at');
            }

            if (Schema::hasColumn('utxvj_pm_submission_csf', 'created_at')) {
                $table->dropColumn('created_at');
            }

            if (Schema::hasColumn('utxvj_pm_submission_csf', 'concept_id')) {
                $table->dropColumn('concept_id');
            }
        });
    }
};
