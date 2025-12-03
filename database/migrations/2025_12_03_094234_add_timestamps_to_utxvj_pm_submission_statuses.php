<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('utxvj_pm_submission_statuses', function (Blueprint $table) {
            if (!Schema::hasColumn('utxvj_pm_submission_statuses', 'created_at')) {
                $table->timestamp('created_at')->nullable()->after('is_council_notified');
            }

            if (!Schema::hasColumn('utxvj_pm_submission_statuses', 'updated_at')) {
                $table->timestamp('updated_at')->nullable()->after('created_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('utxvj_pm_submission_statuses', function (Blueprint $table) {
            if (Schema::hasColumn('utxvj_pm_submission_statuses', 'updated_at')) {
                $table->dropColumn('updated_at');
            }

            if (Schema::hasColumn('utxvj_pm_submission_statuses', 'created_at')) {
                $table->dropColumn('created_at');
            }
        });
    }
};
