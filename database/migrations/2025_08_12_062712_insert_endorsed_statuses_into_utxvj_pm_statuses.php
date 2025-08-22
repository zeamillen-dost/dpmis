<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('utxvj_pm_statuses')->updateOrInsert(
            ['title' => 'Endorsed'],
            [
                'description' => 'Approved by the Councils / For full-blown / Concept process',
                'legend'      => '#8ffa87', // change if you use a different legend scheme
            ]
        );

        DB::table('utxvj_pm_statuses')->updateOrInsert(
            ['title' => 'Not Endorsed'],
            [
                'description' => 'Not Approved by the Councils / Disapproved / Concept process',
                'legend'      => '#8ffa87',
            ]
        );
    }

    public function down(): void
    {
        DB::table('utxvj_pm_statuses')
            ->whereIn('title', ['Endorsed', 'Not Endorsed'])
            ->delete();
    }
};
