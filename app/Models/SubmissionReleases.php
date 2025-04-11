<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SubmissionReleases extends Model
{
    //
    protected $table = 'utxvj_pm_submission_releases';
    protected $primaryKey = 'release_id';
    
    public function submission(): BelongsTo
    {
        return $this->belongsTo(Submissions::class, 'submission_id', 'submission_id');
    }
}
