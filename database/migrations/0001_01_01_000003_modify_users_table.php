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
            $table->datetime('registerDate')->nullable()->change();
            $table->datetime('lastvisitDate')->nullable()->change();
            $table->string('params')->nullable()->change();
            $table->datetime('lastResetTime')->nullable()->change();
            $table->timestamp('email_verified_at')->nullable();
            $table->rememberToken();
            $table->timestamps();
        });
        
        // Modify utxvj_pm_user_data
        Schema::table('utxvj_pm_user_data', function (Blueprint $table) {
            $table->unsignedBigInteger('title_id')->nullable(false)->change();
            $table->string('middle_name')->nullable()->change();
            $table->string('suffix_name')->nullable()->change();
            $table->string('institution_other')->nullable()->change();
        });

        // Modify utxvj_pm_user_data_educations
        Schema::table('utxvj_pm_user_data_educations', function (Blueprint $table) {
            $table->string('awards')->nullable()->change();
        });

        // Modify utxvj_pm_user_data_projects
        Schema::table('utxvj_pm_user_data_projects', function (Blueprint $table) {
            $table->string('title')->nullable()->change();
            $table->date('start_date')->nullable()->change();
            $table->unsignedBigInteger('funding_agency_id')->nullable()->change();
            $table->string('other_funding_agency')->nullable()->change();
            $table->unsignedBigInteger('proponent_role_id')->nullable()->change();
            $table->string('project_status')->nullable()->change();
            $table->string('reference')->nullable()->change();
            $table->date('end_date')->nullable()->change();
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
            $table->unsignedBigInteger('title_id')->nullable()->change();
            $table->string('middle_name')->nullable(false)->change();
            $table->string('suffix_name')->nullable(false)->change();
            $table->string('institution_other')->nullable(false)->change();
        });

        // Revert utxvj_pm_user_data_educations
        Schema::table('utxvj_pm_user_data_educations', function (Blueprint $table) {
            $table->string('awards')->nullable(false)->change();
        });

        // Revert utxvj_pm_user_data_projects
        Schema::table('utxvj_pm_user_data_projects', function (Blueprint $table) {
            $table->string('title')->nullable(false)->change();
            $table->date('start_date')->nullable(false)->change();
            $table->unsignedBigInteger('funding_agency_id')->nullable(false)->change();
            $table->string('other_funding_agency')->nullable(false)->change();
            $table->unsignedBigInteger('proponent_role_id')->nullable(false)->change();
            $table->string('project_status')->nullable(false)->change();
            $table->string('reference')->nullable(false)->change();
            $table->date('end_date')->nullable(false)->change();
        });
    }
};
