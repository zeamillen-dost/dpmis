<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class SubmissionStatuses extends Model
{
    protected $table = 'utxvj_pm_submission_statuses';
    protected $primaryKey = 'submission_status_id';
    public $timestamps = false;

    // Each SubmissionStatuses entry belongs to a Submission
    public function submission(): BelongsTo
    {
        return $this->belongsTo(Submissions::class, 'submission_id', 'submission_id');
    }

    // Each SubmissionStatuses entry belongs to a Status
    public function status(): BelongsTo
    {
        return $this->belongsTo(Statuses::class, 'status_id', 'status_id');
    }

    // Each SubmissionStatuses entry has one Transition
    public function transition(): BelongsTo
    {
        return $this->belongsTo(Transitions::class, 'transition_id', 'transition_id');
    }

    // Each SubmissionStatuses entry has one Transition
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

}
