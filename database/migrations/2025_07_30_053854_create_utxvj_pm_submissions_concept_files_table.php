<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('utxvj_pm_submissions_concept_files', function (Blueprint $table) {
            // Primary key
            $table->bigIncrements('concept_file_id');

            // Columns
            $table->unsignedBigInteger('submission_id')->nullable()->index();
            $table->string('title', 255);
            $table->string('type', 255);
            $table->unsignedInteger('size');
            $table->string('title_orig', 255);
            $table->string('upload_type', 255);
            $table->dateTime('date_uploaded');

            // No created_at/updated_at since not requested
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('utxvj_pm_submissions_concept_files');
    }
};
