<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SubmissionDataAuditTrail extends Model
{
    //
    protected $table = 'utxvj_pm_submission_data_audit_trail';
    protected $primaryKey = 'revision_id';

    
    public function submission(): BelongsTo
    {
        return $this->belongsTo(Submissions::class, 'submission_id', 'submission_id');
    }

    
    public function submissionData(): BelongsTo
    {
        return $this->belongsTo(SubmissionData::class, 'submission_id', 'submission_id');
    }
}
