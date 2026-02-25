<?php

namespace App\Models;

use App\Models\Libraries\Agencies;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

class ConceptProposal extends Model
{
    protected $table = 'utxvj_pm_submissions_conceptproposal';
    protected $primaryKey = 'concept_id';
    public $timestamps = false; 

        protected $fillable = [
        'submission_id',
        'reference_id',
        'user_id',
        'call_proposal_id',
        'proposal_type',
        'proposal_classification',
        'public_title',
        'pillars_id',
        'pareas_id',
        'target_start_date',
        'target_completion_date',
        'estimated_budgetary',
        'descriptive_summary',
        'prqa_byProgram',
        'user_department',
        'user_role_responsibility',
        'cooperating_agency_id',
        'site_of_implementation_id',
        'program_id',
        'program_type',
        'type_of_project',
        'overall_summary',
        'current_status',
        'last_step',
        'date_submitted',
        'last_modified',

    ];


    protected $casts = [
        'cooperating_agencies' => 'array',
        'rd_program' => 'array',
        'target_start_date' => 'date',
        'target_completion_date' => 'date',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');    
    }

    public function submission(): HasOne
    {
        return $this->hasOne(Submissions::class, 'concept_id', 'concept_id');
    }

    public function program()
    {
        return $this->belongsTo(ConceptProposal::class, 'reference_id');
    }

    public function cooperatingAgency()
    {
        return $this->belongsTo(Agencies::class, 'cooperating_agency_id');
    }

    public function callProposal()
    {
        return $this->belongsTo(CallProposals::class, 'call_proposal_id');
    }

    public function status()
    {
        return $this->belongsTo(Statuses::class, 'current_status', 'status_id');
    }

    public function siteOfImplementations()
    {
        return $this->hasMany(SiteOfImplementation::class, 'concept_id', 'concept_id');
    }

    public function userData()
    {
        return $this->hasOne(UserData::class, 'user_id');
    }
    


}
