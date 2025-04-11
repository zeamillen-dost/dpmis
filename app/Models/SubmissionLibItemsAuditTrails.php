<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SubmissionLibItemsAuditTrails extends Model
{
    //
    protected $table = 'utxvj_pm_submission_lib_items_audit_trail';
    protected $primaryKey = 'id';
    
    public function submission(): BelongsTo
    {
        return $this->belongsTo(Submissions::class, 'submission_id', 'submission_id');
    }

    public function Lib(): BelongsTo
    {
        return $this->belongsTo(SubmissionLib::class, 'lib_id', 'lib_id');
    }
}
