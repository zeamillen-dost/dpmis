<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('utxvj_pm_call_proposals', function (Blueprint $table) {
            $table->tinyInteger('is_fullblown')
                ->default(0)
                ->comment('0=Concept, 1=Fullblown')
                ->after('accepted_proposal_type');
        });
    }

    public function down(): void
    {
        Schema::table('utxvj_pm_call_proposals', function (Blueprint $table) {
            $table->dropColumn('is_fullblown');
        });
    }
};
