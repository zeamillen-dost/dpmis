<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        $tables = [
            'utxvj_pm_submissions',
            'utxvj_pm_submission_data',
            'utxvj_pm_submissions_audit_trail',
            'utxvj_pm_submission_counterpart_funds',
            'utxvj_pm_submission_csf',
            'utxvj_pm_submission_data_audit_trail',
            'utxvj_pm_submission_files',
            'utxvj_pm_submission_implementation_sites',
            'utxvj_pm_submission_implementation_sites_budget',
            'utxvj_pm_submission_lib',
            'utxvj_pm_submission_lib_audit_trail',
            'utxvj_pm_submission_lib_items',
            'utxvj_pm_submission_lib_items_audit_trail',
            'utxvj_pm_submission_messages',
            'utxvj_pm_submission_obligations',
            'utxvj_pm_submission_program_equipments',
            'utxvj_pm_submission_project_managers',
            'utxvj_pm_submission_proponents',
            'utxvj_pm_submission_releases',
            'utxvj_pm_submission_statuses',
            'utxvj_pm_submission_tasks',
            'utxvj_pm_api_logs',
            'utxvj_pm_logs',
        ];

        foreach ($tables as $table) {
            Schema::table($table, function (Blueprint $table) {
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        $tables = [
            'utxvj_pm_submissions',
            'utxvj_pm_submission_data',
            'utxvj_pm_submissions_audit_trail',
            'utxvj_pm_submission_counterpart_funds',
            'utxvj_pm_submission_csf',
            'utxvj_pm_submission_data_audit_trail',
            'utxvj_pm_submission_files',
            'utxvj_pm_submission_implementation_sites',
            'utxvj_pm_submission_implementation_sites_budget',
            'utxvj_pm_submission_lib',
            'utxvj_pm_submission_lib_audit_trail',
            'utxvj_pm_submission_lib_items',
            'utxvj_pm_submission_lib_items_audit_trail',
            'utxvj_pm_submission_messages',
            'utxvj_pm_submission_obligations',
            'utxvj_pm_submission_program_equipments',
            'utxvj_pm_submission_project_managers',
            'utxvj_pm_submission_proponents',
            'utxvj_pm_submission_releases',
            'utxvj_pm_submission_statuses',
            'utxvj_pm_submission_tasks',
        ];

        foreach ($tables as $table) {
            Schema::table($table, function (Blueprint $table) {
                $table->dropColumn(['created_at', 'updated_at']);
            });
        }
    }
};

