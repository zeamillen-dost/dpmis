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
        DB::statement("SET SESSION sql_mode = ''");
        DB::statement("ALTER TABLE users MODIFY registerDate DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP;");
        DB::statement("ALTER TABLE users MODIFY lastvisitDate DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP;");
        DB::statement("ALTER TABLE users MODIFY lastResetTime DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP;");
        DB::statement("ALTER TABLE utxvj_banner_clients MODIFY checked_out_time DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP;");
        DB::statement("ALTER TABLE utxvj_banners MODIFY checked_out_time DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP;");
        DB::statement("ALTER TABLE utxvj_banners MODIFY publish_up DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP;");
        DB::statement("ALTER TABLE utxvj_banners MODIFY publish_down DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP;");
        DB::statement("ALTER TABLE utxvj_banners MODIFY reset DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP;");
        DB::statement("ALTER TABLE utxvj_banners MODIFY created DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP;");
        DB::statement("ALTER TABLE utxvj_banners MODIFY modified DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP;");
        DB::statement("ALTER TABLE utxvj_categories MODIFY checked_out_time DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP;");
        DB::statement("ALTER TABLE utxvj_categories MODIFY created_time DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP;");
        DB::statement("ALTER TABLE utxvj_categories MODIFY modified_time DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP;");
        DB::statement("ALTER TABLE utxvj_contact_details MODIFY checked_out_time DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP;");
        DB::statement("ALTER TABLE utxvj_contact_details MODIFY created DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP;");
        DB::statement("ALTER TABLE utxvj_contact_details MODIFY modified DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP;");
        DB::statement("ALTER TABLE utxvj_contact_details MODIFY publish_up DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP;");
        DB::statement("ALTER TABLE utxvj_contact_details MODIFY publish_down DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP;");
        DB::statement("ALTER TABLE utxvj_content MODIFY created DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP;");
        DB::statement("ALTER TABLE utxvj_content MODIFY modified DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP;");
        DB::statement("ALTER TABLE utxvj_content MODIFY checked_out_time DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP;");
        DB::statement("ALTER TABLE utxvj_content MODIFY publish_up DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP;");
        DB::statement("ALTER TABLE utxvj_content MODIFY publish_down DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP;");
        DB::statement("ALTER TABLE utxvj_extensions MODIFY checked_out_time DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP;");
        DB::statement("ALTER TABLE utxvj_fields MODIFY checked_out_time DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP;");
        DB::statement("ALTER TABLE utxvj_fields MODIFY created_time DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP;");
        DB::statement("ALTER TABLE utxvj_fields MODIFY modified_time DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP;");
        DB::statement("ALTER TABLE utxvj_fields_groups MODIFY checked_out_time DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP;");
        DB::statement("ALTER TABLE utxvj_fields_groups MODIFY created DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP;");
        DB::statement("ALTER TABLE utxvj_fields_groups MODIFY modified DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP;");
        DB::statement("ALTER TABLE utxvj_finder_filters MODIFY created DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP;");
        DB::statement("ALTER TABLE utxvj_finder_filters MODIFY modified DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP;");
        DB::statement("ALTER TABLE utxvj_finder_filters MODIFY checked_out_time DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP;");
        DB::statement("ALTER TABLE utxvj_finder_links MODIFY indexdate DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP;");
        DB::statement("ALTER TABLE utxvj_finder_links MODIFY publish_start_date DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP;");
        DB::statement("ALTER TABLE utxvj_finder_links MODIFY publish_end_date DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP;");
        DB::statement("ALTER TABLE utxvj_finder_links MODIFY start_date DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP;");
        DB::statement("ALTER TABLE utxvj_finder_links MODIFY end_date DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP;");
        DB::statement("ALTER TABLE utxvj_menu MODIFY checked_out_time DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP;");
        DB::statement("ALTER TABLE utxvj_messages MODIFY date_time DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP;");
        DB::statement("ALTER TABLE utxvj_modules MODIFY checked_out_time DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP;");
        DB::statement("ALTER TABLE utxvj_modules MODIFY publish_up DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP;");
        DB::statement("ALTER TABLE utxvj_modules MODIFY publish_down DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP;");
        DB::statement("ALTER TABLE utxvj_newsfeeds MODIFY checked_out_time DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP;");
        DB::statement("ALTER TABLE utxvj_newsfeeds MODIFY created DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP;");
        DB::statement("ALTER TABLE utxvj_newsfeeds MODIFY modified DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP;");
        DB::statement("ALTER TABLE utxvj_newsfeeds MODIFY publish_up DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP;");
        DB::statement("ALTER TABLE utxvj_newsfeeds MODIFY publish_down DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP;");
        DB::statement("ALTER TABLE utxvj_phocadownload MODIFY date DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP;");
        DB::statement("ALTER TABLE utxvj_phocadownload MODIFY publish_up DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP;");
        DB::statement("ALTER TABLE utxvj_phocadownload MODIFY publish_down DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP;");
        DB::statement("ALTER TABLE utxvj_phocadownload MODIFY checked_out_time DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP;");
        DB::statement("ALTER TABLE utxvj_phocadownload_categories MODIFY checked_out_time DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP;");
        DB::statement("ALTER TABLE utxvj_phocadownload_categories MODIFY date DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP;");
        DB::statement("ALTER TABLE utxvj_phocadownload_file_votes MODIFY date DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP;");
        DB::statement("ALTER TABLE utxvj_phocadownload_file_votes MODIFY checked_out_time DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP;");
        DB::statement("ALTER TABLE utxvj_phocadownload_layout MODIFY checked_out_time DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP;");
        DB::statement("ALTER TABLE utxvj_phocadownload_licenses MODIFY checked_out_time DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP;");
        DB::statement("ALTER TABLE utxvj_phocadownload_logging MODIFY date DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP;");
        DB::statement("ALTER TABLE utxvj_phocadownload_styles MODIFY checked_out_time DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP;");
        DB::statement("ALTER TABLE utxvj_phocadownload_tags MODIFY checked_out_time DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP;");
        DB::statement("ALTER TABLE utxvj_phocadownload_user_stat MODIFY date DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP;");
        DB::statement("ALTER TABLE utxvj_redirect_links MODIFY created_date DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP;");
        DB::statement("ALTER TABLE utxvj_redirect_links MODIFY modified_date DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP;");
        DB::statement("ALTER TABLE utxvj_tags MODIFY checked_out_time DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP;");
        DB::statement("ALTER TABLE utxvj_tags MODIFY created_time DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP;");
        DB::statement("ALTER TABLE utxvj_tags MODIFY modified_time DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP;");
        DB::statement("ALTER TABLE utxvj_tags MODIFY publish_up DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP;");
        DB::statement("ALTER TABLE utxvj_tags MODIFY publish_down DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP;");
        DB::statement("ALTER TABLE utxvj_ucm_content MODIFY core_created_time DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP;");
        DB::statement("ALTER TABLE utxvj_ucm_content MODIFY core_modified_time DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP;");
        DB::statement("ALTER TABLE utxvj_ucm_content MODIFY core_publish_up DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP;");
        DB::statement("ALTER TABLE utxvj_ucm_content MODIFY core_publish_down DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP;");
        DB::statement("ALTER TABLE utxvj_ucm_history MODIFY save_date DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP;");
        DB::statement("ALTER TABLE utxvj_user_notes MODIFY checked_out_time DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP;");
        DB::statement("ALTER TABLE utxvj_user_notes MODIFY created_time DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP;");
        DB::statement("ALTER TABLE utxvj_user_notes MODIFY modified_time DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP;");
        DB::statement("ALTER TABLE utxvj_user_notes MODIFY review_time DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP;");
        DB::statement("ALTER TABLE utxvj_user_notes MODIFY publish_up DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP;");
        DB::statement("ALTER TABLE utxvj_user_notes MODIFY publish_down DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP;");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('current_timestamp', function (Blueprint $table) {
            //
        });
    }
};
