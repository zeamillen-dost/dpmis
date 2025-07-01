<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SubmissionSixPs extends Model
{
    protected $table = 'utxvj_pm_sixpsadditional';
    protected $primaryKey = 'submission_id';
    public $incrementing = false; // Since submission_id is also a foreign key
    protected $keyType = 'int';
    
    protected $fillable = [
        'submission_id',
        'pub_isoscopus',
        'pub_highimpact',
        'pub_industry',
        'pat_volume',
        'pat_success',
        'pat_globalPat',
        'pat_um',
        'submission_progress',
        'pat_citations',
        'pat_percentCited',
        'pat_umFiled',
        'pat_umGranted',
        'pat_ipFiled',
        'pat_granted',
        'prod_rdIdeation',
        'prod_techReadiness',
        'prod_trl1',
        'prod_trl2',
        'prod_trl3',
        'prod_trl4',
        'prod_trl5',
        'prod_trl6',
        'prod_trl7',
        'prod_trl8',
        'prod_trl9',
        'prod_investment',
        'prod_rdTechtransfer',
        'prod_rdExtension',
        'prod_integrated',
        'prod_canvasDev',
        'prod_rdCommercialized',
        'ppl_gradStudies',
        'ppl_profDev',
        'ppl_policies',
        'ppl_stMsmes',
        'ppl_stiJobs',
        'ppl_stStartups',
        'ppl_extension',
        'pp_projects',
        'pp_incubatees',
        'pp_investment',
        'pp_pesoValue',
        'pp_privateS',
        'pp_industryCollab',
        'pp_commCollab',
        'pp_grants',
        'pp_umCommercialized',
        'pol_policies',
    ];

    public function submission(): BelongsTo
    {
        return $this->belongsTo(Submissions::class, 'submission_id', 'submission_id');
    }

    
    public function submissionData(): BelongsTo
    {
        return $this->belongsTo(SubmissionData::class, 'submission_id', 'submission_id');
    }
}
