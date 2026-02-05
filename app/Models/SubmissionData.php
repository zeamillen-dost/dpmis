<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use App\Models\SubmissionSixPs;
use App\Models\Libraries\{
    Agencies,
    DostPillars,
    PriorityAreas,
    Outcomes,
    STFields,
    HNRDAItems,
    PDPItems,
    PresidentAgendaItems,
    PREXC,
    NonRDType
};


class SubmissionData extends Model
{
    protected $table = 'utxvj_pm_submission_data';
    protected $primaryKey = 'submission_id';
    public $incrementing = false; // Since submission_id is also a foreign key
    protected $keyType = 'int';

    protected $casts = [
        'date_submitted' => 'datetime',
    ];

    protected $fillable = [
        'submission_id',
        'proposal_code',
        'pillars_id',
        'pareas_id',
        'socioE_ids',
        'description',
        'portfolio_ids',
        'scientific_title',
        'public_title',
        'rationale',
        'introduction',
        'project_management',
        'startup_background',
        'objectives',
        'specific_objectives',
        'expected_outcome',
        'beneficiaries',
        'methodology',
        'duration',
        'target_start_date',
        'target_completion_date',
        'multi_year',
        'project_year',
        'program',
        'first_project_id',
        'implementing_agency_id',
        'co_implementing_agency_ids',
        'monitoring_agency_ids',
        'evaluating_agency_ids',
        'proponent_agency_ids',
        'other_implementing_agency',
        'cooperating_agencies',
        'sdg_ids',
        'cl_ids',
        'region_id',
        'province_id',
        'municipality_id',
        'barangay_id',
        'nationwide',
        'region_ids',
        'province_ids',
        'municipality_ids',
        'multi_country',
        'countries',
        'hnrda_id',
        'hnrda_item_id',
        'research_type',
        'literature',
        'sustainability',
        'limitations',
        'risks_assumptions',
        'discussion',
        'literature_cited',
        'six_p_publication',
        'six_p_patent',
        'six_p_product',
        'six_p_people',
        'six_p_place',
        'six_p_policy',
        'social_impact',
        'economic_impact',
        'nonrd_id',
        'researcher_id',
        'executive_summary',
        'scientific_framework',
        'proposed_measure',
        'gad_score',
        'marketing_commercial_viability',
        'results_rd_conducted',
        'prexc_id',
        'dost_outcome_id',
        'pdp_id',
        'pdp_item_id',
        'function_id',
        'revision_id',
    ];

    public function submission(): BelongsTo
    {
        return $this->belongsTo(Submissions::class, 'submission_id', 'submission_id');
    }

    public function implementingAgency(): BelongsTo
    {
        return $this->belongsTo(Agencies::class, 'implementing_agency_id', 'agency_id');
    }

    public function dostPillar(): BelongsTo
    {
        return $this->belongsTo(DostPillars::class, 'pillars_id', 'pillars_id');
    }

    public function dostOutcome(): BelongsTo
    {
        return $this->belongsTo(Outcomes::class, 'dost_outcome_id', 'dost_outcome_id');
    }

    public function stFields(): BelongsTo
    {
        return $this->belongsTo(STFields::class, 's_and_t_field_id', 's_and_t_field_id');
    }

    public function hnrdaItem(): BelongsTo
    {
        return $this->belongsTo(HNRDAItems::class, 'hnrda_item_id', 'hnrda_item_id');
    }
    
    public function pdpItem(): BelongsTo
    {
        return $this->belongsTo(PDPItems::class, 'pdp_item_id', 'pdp_item_id');
    }

    public function presidentAgenda(): BelongsTo
    {
        return $this->belongsTo(PresidentAgendaItems::class, 'president_agenda_item_id', 'president_agenda_item_id');
    }
    
    public function priorityArea(): BelongsTo
    {
        return $this->belongsTo(PriorityAreas::class, 'pareas_id', 'pa_id');
    }
    
    public function prexc(): BelongsTo
    {
        return $this->belongsTo(PREXC::class, 'prexc_id', 'prexc_id');
    }

    public function nonRD(): BelongsTo
    {
        return $this->belongsTo(NonRDType::class, 'nonrd_id', 'nonrd_id');
    }

    public function sixPs(): HasOne
    {
        return $this->hasOne(SubmissionSixPs::class, 'submission_id', 'submission_id');
    }
    
    public function mainImplementingAgency(): BelongsTo
    {
        return $this->belongsTo(Agencies::class, 'implementing_agency_id', 'agency_id');
    }

    public function coImplementingAgencies()
    {
        $idsString = $this->co_implementing_agency_ids;

        if (!$idsString) {
            return collect();
        }

        $ids = array_map('intval', explode(',', str_replace('"', '', $idsString)));

        return Agencies::whereIn('agency_id', $ids)->get();
    }

    public function implementingAgencies()
    {
        $main = $this->mainImplementingAgency;
        $co = $this->coImplementingAgencies();

        return $main ? $co->prepend($main) : $co;
    }

    public function programEquipments()
    {
        return $this->hasMany(SubmissionProgramEquipments::class, 'submission_id', 'submission_id');
    }

}
