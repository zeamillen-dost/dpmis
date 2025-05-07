<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up()
    {
        Schema::table('users', function (Blueprint $table) {
            // Make sure existing NULLs are handled before altering
            DB::table('users')->whereNull('title_id')->update(['title_id' => 0]); // or some default value

            // Then update the column to NOT NULL
            $table->unsignedBigInteger('title_id')->nullable(false)->change();
        });
    }

    public function down()
    {
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedBigInteger('title_id')->nullable()->change();
        });
    }
};
