<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('utxvj_pm_submission_messages', function (Blueprint $table) {
            // v2 adds concept_id
            if (!Schema::hasColumn('utxvj_pm_submission_messages', 'concept_id')) {
                $table->unsignedBigInteger('concept_id')->nullable()->after('submission_id');
            }

            // v2 has timestamps
            if (!Schema::hasColumn('utxvj_pm_submission_messages', 'created_at')) {
                $table->timestamp('created_at')->nullable()->after('status');
            }

            if (!Schema::hasColumn('utxvj_pm_submission_messages', 'updated_at')) {
                $table->timestamp('updated_at')->nullable()->after('created_at');
            }
        });

        // Make submission_id match v2 (bigint unsigned nullable)
        Schema::table('utxvj_pm_submission_messages', function (Blueprint $table) {
            $table->unsignedBigInteger('submission_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        // Revert submission_id type back to v1-ish
        Schema::table('utxvj_pm_submission_messages', function (Blueprint $table) {
            $table->unsignedInteger('submission_id')->nullable(false)->change();
        });

        Schema::table('utxvj_pm_submission_messages', function (Blueprint $table) {
            if (Schema::hasColumn('utxvj_pm_submission_messages', 'updated_at')) {
                $table->dropColumn('updated_at');
            }
            if (Schema::hasColumn('utxvj_pm_submission_messages', 'created_at')) {
                $table->dropColumn('created_at');
            }
            if (Schema::hasColumn('utxvj_pm_submission_messages', 'concept_id')) {
                $table->dropColumn('concept_id');
            }
        });
    }
};
