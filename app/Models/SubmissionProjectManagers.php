<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SubmissionProjectManagers extends Model
{
    //
    protected $table = 'utxvj_pm_submission_project_managers';
    protected $primaryKey = 'spm_id';
    
    public function submission(): BelongsTo
    {
        return $this->belongsTo(Submissions::class, 'submission_id', 'submission_id');
    }
}
