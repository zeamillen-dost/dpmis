<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        // Insert Governance pillar
        DB::table('utxvj_pm_dost_pillars')->insert([
            'pillars_id' => 5, // adjust if auto-increment
            'title'      => 'Governance',
            'enabled'    => 1,
        ]);
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        // Remove Governance pillar on rollback
        DB::table('utxvj_pm_dost_pillars')->where('title', 'Governance')->delete();
    }
};
