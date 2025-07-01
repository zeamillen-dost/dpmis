<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('utxvj_pm_sixpsadditional', function (Blueprint $table) {
            $table->text('pub_highimpact')->nullable()->change();
            $table->text('pub_industry')->nullable()->change();

            $table->integer('pub_isoscopus')->nullable()->change();
            $table->integer('pat_volume')->nullable()->change();
            $table->integer('pat_success')->nullable()->change();
            $table->integer('pat_globalPat')->nullable()->change();
            $table->integer('pat_um')->nullable()->change();
            $table->integer('pat_citations')->nullable()->change();
            $table->integer('pat_percentCited')->nullable()->change();
            $table->integer('pat_umFiled')->nullable()->change();
            $table->integer('pat_umGranted')->nullable()->change();
            $table->integer('pat_ipFiled')->nullable()->change();
            $table->integer('pat_granted')->nullable()->change();

            $table->text('prod_rdIdeation')->nullable()->change();
            $table->text('prod_techReadiness')->nullable()->change();
            $table->text('prod_trl1')->nullable()->change();
            $table->text('prod_trl2')->nullable()->change();
            $table->text('prod_trl3')->nullable()->change();
            $table->text('prod_trl4')->nullable()->change();
            $table->text('prod_trl5')->nullable()->change();
            $table->text('prod_trl6')->nullable()->change();
            $table->text('prod_trl7')->nullable()->change();
            $table->text('prod_trl8')->nullable()->change();
            $table->text('prod_trl9')->nullable()->change();
            $table->text('prod_investment')->nullable()->change();
            $table->text('prod_rdTechtransfer')->nullable()->change();
            $table->text('prod_rdExtension')->nullable()->change();
            $table->text('prod_integrated')->nullable()->change();
            $table->text('prod_canvasDev')->nullable()->change();
            $table->text('prod_rdCommercialized')->nullable()->change();

            $table->integer('ppl_gradStudies')->nullable()->change();
            $table->integer('ppl_profDev')->nullable()->change();
            $table->integer('ppl_policies')->nullable()->change();
            $table->integer('ppl_stMsmes')->nullable()->change();
            $table->integer('ppl_stiJobs')->nullable()->change();
            $table->integer('ppl_stStartups')->nullable()->change();
            $table->integer('ppl_extension')->nullable()->change();

            $table->integer('pp_projects')->nullable()->change();
            $table->integer('pp_incubatees')->nullable()->change();
            $table->integer('pp_investment')->nullable()->change();
            $table->integer('pp_pesoValue')->nullable()->change();
            $table->integer('pp_privateS')->nullable()->change();
            $table->integer('pp_industryCollab')->nullable()->change();
            $table->integer('pp_commCollab')->nullable()->change();
            $table->integer('pp_grants')->nullable()->change();
            $table->integer('pp_umCommercialized')->nullable()->change();

            $table->integer('pol_policies')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('utxvj_pm_sixpsadditional', function (Blueprint $table) {
        });
    }
};

