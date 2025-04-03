<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Submissions extends Model
{
    protected $table = 'utxvj_pm_submissions';
    protected $primaryKey = 'submission_id';

    public function submissionData(): HasOne
    {
        return $this->hasOne(SubmissionData::class, 'submission_id', 'submission_id');
    }

    // public function statuses(): HasManyThrough
    // {
    //     return $this->hasManyThrough(
    //         Statuses::class, // Final model (Statuses)
    //         SubmissionStatuses::class, // Pivot table (SubmissionStatuses)
    //         'submission_id', // Foreign key on SubmissionStatuses
    //         'status_id', // Foreign key on Statuses
    //         'submission_id', // Local key on Submissions
    //         'status_id' // Local key on SubmissionStatuses
    //     );
    // }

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


}
