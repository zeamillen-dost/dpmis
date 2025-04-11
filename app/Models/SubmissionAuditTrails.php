<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SubmissionAuditTrails extends Model
{
    //
    protected $table = 'utxvj_pm_submissions_audit_trail';
    protected $primaryKey = 'revision_id';

    public function submission(): BelongsTo
    {
        return $this->belongsTo(Submissions::class, 'submission_id', 'submission_id');
    }
}
