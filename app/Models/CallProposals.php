<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

use App\Models\Libraries\Agencies;

class CallProposals extends Model
{
    protected $table = 'utxvj_pm_call_proposals';
    protected $primaryKey = 'call_proposal_id';
    protected $appends = ['activecall'];
    public $timestamps = false;

    protected $fillable = [
        'title',
        'code',
        'description',
        'cfp_classification',
        'start_date',
        'end_date',
        'evaluation_start_date',
        'year_funded',
        'accepted_proposal_type',
        'agency_id',
        'processing_time',
        'remarks',
        'enabled',
        'is_fullblown', 
    ];

    // Default values
    protected $attributes = [
        'accepted_proposal_type' => 0,   // 👈 always 0
        'processing_time' => 0,          // safe default if needed
    ];

    

    // A Status can be associated with multiple SubmissionStatuses
    public function agency(): BelongsTo
    {
        return $this->belongsTo(Agencies::class, 'agency_id', 'agency_id');
    }

    public function getActivecallAttribute()
    {
        if ($this->enabled != 1) return 0;

        $now = now();
        if ($this->start_date <= $now && $this->end_date >= $now) {
            return 1;
        }

        if ($this->start_date > $now) {
            return 2;
        }

        return 0;
    }
}
