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
