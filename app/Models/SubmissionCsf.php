<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SubmissionCsf extends Model
{
    //
    protected $table = 'utxvj_pm_submission_csf';
    protected $primaryKey = 'csf_id';
    
    public function submission(): BelongsTo
    {
        return $this->belongsTo(Submissions::class, 'submission_id', 'submission_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }
}
