<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::table('utxvj_pm_emails')->insert([
            'email_key' => 'Concept_Forwarded',
            'subject'   => 'Concept Proposal Forwarded to Council',
            'body'      => '
                <div>Dear <strong>{$salutation} {$name}</strong>,<br /><br />
                Your Concept Proposal <strong>{$title}</strong> 
                has been <strong>forwarded to {$council}</strong> for their review and evaluation.</div>
                <div></div>
                <div>You can track your submission without logging in to the system. 
                Click the link below and use the provided Tracking ID.</div>
                <div><strong>Tracking ID: {$proposal_code}</strong></div>
                <p><strong><a href="dpmis.dost.gov.ph/index.php/track" 
                rel="alternate">Track Your Submission</a></strong></p>
                <br/>
                <p>Thank you.</p>
                <p><strong><em>Disclaimer: This is a system generated notification.</em></strong></p>
            ',
            'to_role'   => 2, // Proponent
            'cc_roles'  => null,
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('utxvj_pm_emails')
            ->where('email_key', 'Concept_Forwarded')
            ->delete();
    }
};
