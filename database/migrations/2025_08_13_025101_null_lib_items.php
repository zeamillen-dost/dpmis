<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('utxvj_pm_submission_lib_items', function (Blueprint $table) {
            $table->tinyInteger('ps_type')->nullable()->change();
            $table->integer('ps_quantity')->nullable()->change();
            $table->integer('ps_num_duration')->nullable()->change();
            $table->integer('ps_item_id')->nullable()->change();
            $table->double('percent_devoted')->nullable()->change();
            $table->text('responsibilities')->nullable()->change();
            $table->integer('mooe_id')->nullable()->change();
            $table->integer('mooe_subcat_id')->nullable()->change();
            $table->integer('mooe_item_id')->nullable()->change();
            $table->string('mooe_specification', 255)->nullable()->change();
            $table->string('co_description', 255)->nullable()->change();
            $table->integer('co_quantity')->nullable()->change();
            $table->decimal('co_amount', 16, 2)->nullable()->change();
            $table->decimal('amount', 16, 2)->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('utxvj_pm_submission_lib_items', function (Blueprint $table) {
            $table->tinyInteger('ps_type')->nullable(false)->change();
            $table->integer('ps_quantity')->nullable(false)->change();
            $table->integer('ps_num_duration')->nullable(false)->change();
            $table->integer('ps_item_id')->nullable(false)->change();
            $table->double('percent_devoted')->nullable(false)->change();
            $table->text('responsibilities')->nullable(false)->change();
            $table->integer('mooe_id')->nullable(false)->change();
            $table->integer('mooe_subcat_id')->nullable(false)->change();
            $table->integer('mooe_item_id')->nullable(false)->change();
            $table->string('mooe_specification', 255)->nullable(false)->change();
            $table->string('co_description', 255)->nullable(false)->change();
            $table->integer('co_quantity')->nullable(false)->change();
            $table->decimal('co_amount', 16, 2)->nullable(false)->change();
            $table->decimal('amount', 16, 2)->nullable(false)->change();
        });
    }
};
