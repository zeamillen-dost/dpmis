<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('utxvj_pm_user_data', function (Blueprint $table) {
            // make nullable
            $table->string('middle_name', 100)->nullable()->change();
            $table->string('suffix_name', 50)->nullable()->change();
            $table->string('institution_other', 255)->nullable()->change();

            // title_id: bigint(20) NOT NULL
            $table->unsignedBigInteger('title_id')->nullable(false)->change();
        });
    }

    public function down(): void
    {
        Schema::table('utxvj_pm_user_data', function (Blueprint $table) {
            // revert nullable -> NOT NULL (set reasonable defaults to avoid errors)
            $table->string('middle_name', 100)->default('')->nullable(false)->change();
            $table->string('suffix_name', 50)->default('')->nullable(false)->change();
            $table->string('institution_other', 255)->default('')->nullable(false)->change();

            // revert title_id back to unsignedInteger (common old type); adjust if yours is different
            $table->unsignedInteger('title_id')->nullable(false)->change();
        });
    }
};
