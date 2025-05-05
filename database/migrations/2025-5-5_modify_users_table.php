<?php 

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        // Modify users table
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('email_verified_at')->nullable()->change();
            $table->rememberToken(); // Adds remember_token (string 100, nullable)
        });

        // Modify utxvj_pm_user_data
        Schema::table('utxvj_pm_user_data', function (Blueprint $table) {
            $table->string('suffix_name')->nullable()->change();
            $table->string('institution_other')->nullable()->change();
        });

        // Modify utxvj_pm_user_data_educations
        Schema::table('utxvj_pm_user_data_educations', function (Blueprint $table) {
            $table->string('awards')->nullable()->change();
        });
    }

    public function down()
    {
        // Revert users table
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('email_verified_at')->nullable(false)->change();
            $table->dropColumn('remember_token');
        });

        // Revert utxvj_pm_user_data
        Schema::table('utxvj_pm_user_data', function (Blueprint $table) {
            $table->string('suffix_name')->nullable(false)->change();
            $table->string('institution_other')->nullable(false)->change();
        });

        // Revert utxvj_pm_user_data_educations
        Schema::table('utxvj_pm_user_data_educations', function (Blueprint $table) {
            $table->string('awards')->nullable(false)->change();
        });
    }
};
