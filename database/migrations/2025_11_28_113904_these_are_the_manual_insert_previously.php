<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        /**
         * 1) utxvj_pm_submission_statuses
         * - add concept_id INT NULL
         * - make submission_id NULL
         */
        Schema::table('utxvj_pm_submission_statuses', function (Blueprint $table) {
            if (!Schema::hasColumn('utxvj_pm_submission_statuses', 'concept_id')) {
                // Place after submission_id if it exists, otherwise just add
                $table->unsignedInteger('concept_id')->nullable()->after('submission_id');
            }
        });

        // Make submission_id nullable (raw SQL is safest for existing schema types)
        if (Schema::hasColumn('utxvj_pm_submission_statuses', 'submission_id')) {
            DB::statement("ALTER TABLE `utxvj_pm_submission_statuses` MODIFY `submission_id` INT UNSIGNED NULL");
        }


        /**
         * 2) utxvj_pm_submission_data
         * - make description column NULL
         */
        // if (Schema::hasColumn('utxvj_pm_submission_data', 'description')) {
        //     // If description currently TEXT NOT NULL, make it nullable.
        //     // Using DB::statement avoids needing doctrine/dbal.
        //     DB::statement("ALTER TABLE `utxvj_pm_submission_data` MODIFY `description` TEXT NULL");
        // }


        /**
         * 3) utxvj_pm_submission_implementation_sites
         * - add concept_id INT NULL
         * - make submission_id NULL
         */
        Schema::table('utxvj_pm_submission_implementation_sites', function (Blueprint $table) {
            if (!Schema::hasColumn('utxvj_pm_submission_implementation_sites', 'concept_id')) {
                $table->unsignedInteger('concept_id')->nullable()->after('site_id');
            }
        });

        if (Schema::hasColumn('utxvj_pm_submission_implementation_sites', 'submission_id')) {
            DB::statement("ALTER TABLE `utxvj_pm_submission_implementation_sites` MODIFY `submission_id` INT UNSIGNED NULL");
        }


        /**
         * 4) Insert email templates into utxvj_pm_emails
         * - Insert keys: Concept_Forwarded, User_Activated
         * - Safe upsert (update if exists)
         */
        $emails = [
            [
                'email_id'  => 44,
                'email_key' => 'Concept_Forwarded',
                'subject'   => 'Concept Proposal Forwarded to Council',
                'body'      => <<<HTML
<div>Dear <strong>{\$salutation} {\$name}</strong>,<br /><br />
                Your Concept Proposal <strong>{\$title}</strong>
                has been <strong>forwarded to {\$council}</strong> for their review and evaluation.</div>
                <div></div>
                <div>You can track your submission without logging in to the system.
                Click the link below and use the provided Tracking ID.</div>
                <div><strong>Tracking ID: {\$proposal_code}</strong></div>
                <p><strong><a href="dpmis.dost.gov.ph/index.php/track"
                rel="alternate">Track Your Submission</a></strong></p>
                <br/>
                <p>Thank you.</p>
                <p><strong><em>Disclaimer: This is a system generated notification.</em></strong></p>
HTML,
                'from_role' => null,
                'to_role'   => 2,
                'cc_roles'  => null,
            ],
            [
                'email_id'  => 45,
                'email_key' => 'User_Activated',
                'subject'   => 'Your DPMIS Account is Now Active',
                'body'      => <<<HTML
<p>Dear {\$user},</p>
   <p>Your DPMIS account has now been activated. You may log in to the system and begin accessing your dashboard.</p>
   <p>If you did not request this activation, please contact our support team immediately.</p>
   <br>
   <p>Thank you,<br>DPMIS Team</p>
HTML,
                'from_role' => null,
                'to_role'   => 2,
                'cc_roles'  => null,
            ],
        ];

        foreach ($emails as $email) {
            // Prefer updating by email_key; if not exists, insert (keeping your email_id values)
            $exists = DB::table('utxvj_pm_emails')->where('email_key', $email['email_key'])->exists();

            if ($exists) {
                DB::table('utxvj_pm_emails')
                    ->where('email_key', $email['email_key'])
                    ->update([
                        'subject'   => $email['subject'],
                        'body'      => $email['body'],
                        'from_role' => $email['from_role'],
                        'to_role'   => $email['to_role'],
                        'cc_roles'  => $email['cc_roles'],
                    ]);
            } else {
                DB::table('utxvj_pm_emails')->insert($email);
            }
        }
    }

    public function down(): void
    {
        /**
         * Revert schema changes (best-effort).
         * NOTE: If your original column types differ, adjust these statements.
         */

        // utxvj_pm_submission_statuses
        if (Schema::hasColumn('utxvj_pm_submission_statuses', 'concept_id')) {
            Schema::table('utxvj_pm_submission_statuses', function (Blueprint $table) {
                $table->dropColumn('concept_id');
            });
        }
        if (Schema::hasColumn('utxvj_pm_submission_statuses', 'submission_id')) {
            // revert to NOT NULL (adjust if your original allowed null)
            DB::statement("ALTER TABLE `utxvj_pm_submission_statuses` MODIFY `submission_id` INT UNSIGNED NOT NULL");
        }

        // utxvj_pm_submission_data
        // if (Schema::hasColumn('utxvj_pm_submission_data', 'description')) {
        //     // revert to NOT NULL (adjust if your original was already nullable)
        //     DB::statement("ALTER TABLE `utxvj_pm_submission_data` MODIFY `description` TEXT NOT NULL");
        // }

        // utxvj_pm_submission_implementation_sites
        if (Schema::hasColumn('utxvj_pm_submission_implementation_sites', 'concept_id')) {
            Schema::table('utxvj_pm_submission_implementation_sites', function (Blueprint $table) {
                $table->dropColumn('concept_id');
            });
        }
        if (Schema::hasColumn('utxvj_pm_submission_implementation_sites', 'submission_id')) {
            DB::statement("ALTER TABLE `utxvj_pm_submission_implementation_sites` MODIFY `submission_id` INT UNSIGNED NOT NULL");
        }

        // emails - remove inserted keys (optional)
        DB::table('utxvj_pm_emails')->whereIn('email_key', ['Concept_Forwarded', 'User_Activated'])->delete();
    }
};
