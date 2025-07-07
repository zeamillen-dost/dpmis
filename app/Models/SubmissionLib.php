<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SubmissionLib extends Model
{
    //
    protected $table = 'utxvj_pm_submission_lib';
    protected $primaryKey = 'lib_id';
    protected $fillable = [
        'submission_id',
        'cyear',
        'current_funding',
        'saving',
        'split_fund',
        'within_ceiling',
        'above_ceiling',
        'status',
        'remarks',
        'lib_revision_id',
        'draft_lib_revision_id',
    ];
    
    public function submission(): BelongsTo
    {
        return $this->belongsTo(Submissions::class, 'submission_id', 'submission_id');
    }
    
    public function submissionData(): BelongsTo
    {
        return $this->belongsTo(SubmissionData::class, 'submission_id', 'submission_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(SubmissionLibItems::class, 'lib_id', 'lib_id');
    }

    public function counterPartFunds(): HasMany
    {
        return $this->hasMany(SubmissionCounterpartFunds::class, 'lib_id', 'lib_id');
    }
}
