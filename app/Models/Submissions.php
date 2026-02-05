<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Submissions extends Model
{
    protected $table = 'utxvj_pm_submissions';
    protected $primaryKey = 'submission_id';
public $timestamps = false;  // ?? ADD THIS
    protected $fillable = [
        'submission_id',
        'user_id',
        'division_id',
        'senior_id',
        'section_id',
        'research_grant_type_id',
        'region_senior_id',
        'region_section_id',
        'current_status',
        'date_status_modified',
        'submission_progress',
        'current_round',
        'last_modified',
        'updated_by',
        'activity_id',
        'backlog',
        'agency_id',
        'call_proposal_id',
        'proposal_type',
        'proposal_classification',
        'program_id',
        'reference_id',
        'have_moa',
        'api_status',
        'evaluating_agency',
        'pm_id',
        'is_dostgia_funded',
        'voucher_code',
        'revision_id',
        'draft_revision_id',
        'equipment_status',
        'fund_released_status',
        'request_for_resubmission',
        'lep_id',
        'concept_id',
    ];

    public function submissionData(): HasOne
    {
        return $this->hasOne(SubmissionData::class, 'submission_id', 'submission_id');
    }

    public function concept(): BelongsTo
    {
        return $this->belongsTo(ConceptProposal::class, 'concept_id', 'concept_id');
    }

    // Parent: this submission belongs to a program (another submission)
    public function program(): BelongsTo
    {
        return $this->belongsTo(Submissions::class, 'program_id', 'submission_id');
    }

    // Children: this submission has many sub-submissions (if it's a program)
    public function subSubmissions(): HasMany
    {
        return $this->hasMany(Submissions::class, 'program_id', 'submission_id');
    }

    public function currentStatus(): BelongsTo
    {
        return $this->belongsTo(Statuses::class, 'current_status', 'status_id');
    }

    public function statuses(): BelongsToMany
    {
        return $this->belongsToMany(
            Statuses::class, 
            'utxvj_pm_submission_statuses',  // Pivot table
            'submission_id', // Foreign key in SubmissionStatuses (pivot)
            'status_id' // Foreign key in Statuses
        )->withPivot('submission_status_id', 'transition_id', 'user_id'); // Include pivot details
    }

    public function lib(): HasMany
    {
        return $this->hasMany(SubmissionLib::class, 'submission_id', 'submission_id');
    }

    public function files(): HasMany
    {
        return $this->hasMany(SubmissionFiles::class, 'submission_id', 'submission_id');
    }

    public function teams(): HasMany
    {
        return $this->hasMany(SubmissionProponents::class, 'submission_id', 'submission_id');
    }

    public function projectLead()
    {
        return $this->hasOne(SubmissionProponents::class, 'submission_id', 'submission_id')
                    ->where('role_id', 1);
    }

    public function implementationSites(): HasMany
    {
        return $this->hasMany(SubmissionImplementationSites::class, 'submission_id', 'submission_id');
    }

    public function history(): HasMany
    {
        return $this->hasMany(SubmissionDataAuditTrail::class, 'submission_id', 'submission_id');
    }

    public function cfp(): BelongsTo
    {
        return $this->belongsTo(CallProposals::class, 'call_proposal_id', 'call_proposal_id');
    }

    public function logs(): HasMany
    {
        return $this->hasMany(Logs::class, 'submission_id', 'submission_id');
    }
    
    public function callProposal()
    {
        return $this->belongsTo(CallProposals::class, 'call_proposal_id');
    }

    public function conceptProposal()
    {
        return $this->belongsTo(ConceptProposal::class, 'concept_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');    
    }

    // Submissions.php
    public function userData()
    {
        return $this->hasOne(UserData::class, 'user_id', 'user_id');
    }



}
