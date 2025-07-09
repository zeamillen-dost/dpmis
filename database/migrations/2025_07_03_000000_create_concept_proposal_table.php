<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('utxvj_pm_submissions_conceptproposal', function (Blueprint $table) {
            $table->id('concept_id'); // Primary key with AUTO_INCREMENT
            $table->unsignedBigInteger('submission_id')->nullable();
            $table->unsignedBigInteger('reference_id')->nullable()->comment('The value should be proposal code of a program. This is used to exclude the component project from the program');
            $table->string('proposal_code', 100)->nullable();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('call_proposal_id');
            $table->unsignedInteger('proposal_type')->comment('1=R&D program; 2=R&D project; 3= Non R&D program; 4= Non R&D project');
            $table->unsignedInteger('proposal_classification')->comment('1=New proposal; 2=Resubmitted proposal; 3=Directed proposal');
            $table->string('public_title', 255)->nullable();
            $table->string('pillars_id', 100)->nullable();
            $table->string('pareas_id', 100)->nullable();
            $table->dateTime('target_start_date')->nullable();
            $table->dateTime('target_completion_date')->nullable();
            $table->unsignedBigInteger('estimated_budgetary')->nullable();
            $table->text('descriptive_summary')->nullable();
            $table->text('prqa_byProgram')->nullable()->comment('Principal Research Question to be addressed by the program');
            $table->string('user_department', 255)->nullable();
            $table->string('user_role_responsibility', 255)->nullable();
            $table->unsignedBigInteger('cooperating_agency_id')->nullable();
            $table->unsignedBigInteger('utxvj_pm_submissions_conceptproposal')->nullable();
            $table->unsignedBigInteger('site_of_implementation_id')->nullable();
            $table->unsignedInteger('program_id')->nullable()->comment('1=Basic; 2=Applied;');
            $table->unsignedInteger('program_type')->nullable()->comment('agriculture: 1, health: 2, industry: 3, disaster: 4');
            $table->text('overall_summary')->nullable();
            $table->unsignedBigInteger('current_status')->nullable();
            $table->timestamp('date_submitted')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('utxvj_pm_submissions_conceptproposal');
    }
};