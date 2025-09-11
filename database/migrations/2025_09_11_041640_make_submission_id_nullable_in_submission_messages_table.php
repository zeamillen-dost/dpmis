<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class MakeSubmissionIdNullableInSubmissionMessagesTable extends Migration
{
    public function up(): void
    {
        Schema::table('utxvj_pm_submission_messages', function (Blueprint $table) {
            $table->unsignedBigInteger('submission_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('utxvj_pm_submission_messages', function (Blueprint $table) {
            // Rollback assumes non-nullable with a default or reverts to original state
            $table->unsignedBigInteger('submission_id')->nullable(false)->change();
        });
    }
}
