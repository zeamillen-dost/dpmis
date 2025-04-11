<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SubmissionObligations extends Model
{
    //
    protected $table = 'utxvj_pm_submission_obligations';
    protected $primaryKey = 'obligation_id';
    
    public function submission(): BelongsTo
    {
        return $this->belongsTo(Submissions::class, 'submission_id', 'submission_id');
    }
}
