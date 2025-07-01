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
        Schema::table('utxvj_pm_sixpsadditional', function (Blueprint $table) {
            $table->tinyInteger('pub_isoscopus_enabled')->default(0)->after('pub_isoscopus');
            $table->tinyInteger('pub_highimpact_enabled')->default(0)->after('pub_highimpact');
            $table->tinyInteger('pub_industry_enabled')->default(0)->after('pub_industry');
            $table->tinyInteger('pat_volume_enabled')->default(0)->after('pat_volume');
            $table->tinyInteger('pat_success_enabled')->default(0)->after('pat_success');
            $table->tinyInteger('pat_globalPat_enabled')->default(0)->after('pat_globalPat');
            $table->tinyInteger('pat_um_enabled')->default(0)->after('pat_um');
            $table->tinyInteger('pat_citations_enabled')->default(0)->after('pat_citations');
            $table->tinyInteger('pat_percentCited_enabled')->default(0)->after('pat_percentCited');
            $table->tinyInteger('pat_umFiled_enabled')->default(0)->after('pat_umFiled');
            $table->tinyInteger('pat_umGranted_enabled')->default(0)->after('pat_umGranted');
            $table->tinyInteger('pat_ipFiled_enabled')->default(0)->after('pat_ipFiled');
            $table->tinyInteger('pat_granted_enabled')->default(0)->after('pat_granted');
            $table->tinyInteger('prod_rdIdeation_enabled')->default(0)->after('prod_rdIdeation');
            $table->tinyInteger('prod_techReadiness_enabled')->default(0)->after('prod_techReadiness');
            $table->tinyInteger('prod_trl1_enabled')->default(0)->after('prod_trl1');
            $table->tinyInteger('prod_trl2_enabled')->default(0)->after('prod_trl2');
            $table->tinyInteger('prod_trl3_enabled')->default(0)->after('prod_trl3');
            $table->tinyInteger('prod_trl4_enabled')->default(0)->after('prod_trl4');
            $table->tinyInteger('prod_trl5_enabled')->default(0)->after('prod_trl5');
            $table->tinyInteger('prod_trl6_enabled')->default(0)->after('prod_trl6');
            $table->tinyInteger('prod_trl7_enabled')->default(0)->after('prod_trl7');
            $table->tinyInteger('prod_trl8_enabled')->default(0)->after('prod_trl8');
            $table->tinyInteger('prod_trl9_enabled')->default(0)->after('prod_trl9');
            $table->tinyInteger('prod_investment_enabled')->default(0)->after('prod_investment');
            $table->tinyInteger('prod_rdTechtransfer_enabled')->default(0)->after('prod_rdTechtransfer');
            $table->tinyInteger('prod_rdExtension_enabled')->default(0)->after('prod_rdExtension');
            $table->tinyInteger('prod_integrated_enabled')->default(0)->after('prod_integrated');
            $table->tinyInteger('prod_canvasDev_enabled')->default(0)->after('prod_canvasDev');
            $table->tinyInteger('prod_rdCommercialized_enabled')->default(0)->after('prod_rdCommercialized');
            $table->tinyInteger('ppl_gradStudies_enabled')->default(0)->after('ppl_gradStudies');
            $table->tinyInteger('ppl_profDev_enabled')->default(0)->after('ppl_profDev');
            $table->tinyInteger('ppl_policies_enabled')->default(0)->after('ppl_policies');
            $table->tinyInteger('ppl_stMsmes_enabled')->default(0)->after('ppl_stMsmes');
            $table->tinyInteger('ppl_stiJobs_enabled')->default(0)->after('ppl_stiJobs');
            $table->tinyInteger('ppl_stStartups_enabled')->default(0)->after('ppl_stStartups');
            $table->tinyInteger('ppl_extension_enabled')->default(0)->after('ppl_extension');
            $table->tinyInteger('pp_projects_enabled')->default(0)->after('pp_projects');
            $table->tinyInteger('pp_incubatees_enabled')->default(0)->after('pp_incubatees');
            $table->tinyInteger('pp_investment_enabled')->default(0)->after('pp_investment');
            $table->tinyInteger('pp_pesoValue_enabled')->default(0)->after('pp_pesoValue');
            $table->tinyInteger('pp_privateS_enabled')->default(0)->after('pp_privateS');
            $table->tinyInteger('pp_industryCollab_enabled')->default(0)->after('pp_industryCollab');
            $table->tinyInteger('pp_commCollab_enabled')->default(0)->after('pp_commCollab');
            $table->tinyInteger('pp_grants_enabled')->default(0)->after('pp_grants');
            $table->tinyInteger('pp_umCommercialized_enabled')->default(0)->after('pp_umCommercialized');
            $table->tinyInteger('pol_policies_enabled')->default(0)->after('pol_policies');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {        
        Schema::table('utxvj_pm_sixpsadditional', function (Blueprint $table) {
            $columns = [
                'pub_isoscopus_enabled', 'pub_highimpact_enabled', 'pub_industry_enabled',
                'pat_volume_enabled', 'pat_success_enabled', 'pat_globalPat_enabled', 'pat_um_enabled', 'pat_citations_enabled',
                'pat_percentCited_enabled', 'pat_umFiled_enabled', 'pat_umGranted_enabled', 'pat_ipFiled_enabled', 'pat_granted_enabled',
                'prod_rdIdeation_enabled', 'prod_techReadiness_enabled', 'prod_trl1_enabled', 'prod_trl2_enabled', 'prod_trl3_enabled',
                'prod_trl4_enabled', 'prod_trl5_enabled', 'prod_trl6_enabled', 'prod_trl7_enabled', 'prod_trl8_enabled', 'prod_trl9_enabled',
                'prod_investment_enabled', 'prod_rdTechtransfer_enabled', 'prod_rdExtension_enabled', 'prod_integrated_enabled',
                'prod_canvasDev_enabled', 'prod_rdCommercialized_enabled', 'ppl_gradStudies_enabled', 'ppl_profDev_enabled',
                'ppl_policies_enabled', 'ppl_stMsmes_enabled', 'ppl_stiJobs_enabled', 'ppl_stStartups_enabled', 'ppl_extension_enabled',
                'pp_projects_enabled', 'pp_incubatees_enabled', 'pp_investment_enabled', 'pp_pesoValue_enabled', 'pp_privateS_enabled',
                'pp_industryCollab_enabled', 'pp_commCollab_enabled', 'pp_grants_enabled', 'pp_umCommercialized_enabled',
                'pol_policies_enabled'
            ];

            $table->dropColumn($columns);
        });
    }
};
