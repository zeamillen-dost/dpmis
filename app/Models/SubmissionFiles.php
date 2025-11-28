<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SubmissionFiles extends Model
{
    //
    protected $table = 'utxvj_pm_submission_files';
    protected $primaryKey = 'file_id';
public $timestamps    = false; 
    
    public function submission(): BelongsTo
    {
        return $this->belongsTo(Submissions::class, 'submission_id', 'submission_id');
    }
}
