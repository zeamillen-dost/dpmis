<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SubmissionImplementationSitesBudget extends Model
{
    //
    protected $table = 'utxvj_pm_submission_implementation_sites_budget';
    protected $primaryKey = 'site_budget_id';
    
    public function submission(): BelongsTo
    {
        return $this->belongsTo(Submissions::class, 'submission_id', 'submission_id');
    }
}
