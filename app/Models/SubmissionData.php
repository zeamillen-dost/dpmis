<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Models\Libraries\{
    Agencies,
    DostPillars,
    PriorityAreas,
};


class SubmissionData extends Model
{
    protected $table = 'utxvj_pm_submission_data';
    protected $primaryKey = 'submission_id';
    public $incrementing = false; // Since submission_id is also a foreign key
    protected $keyType = 'int';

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
    public function priorityArea(): BelongsTo
    {
        return $this->belongsTo(PriorityAreas::class, 'pareas_id', 'pa_id');
    }
}
