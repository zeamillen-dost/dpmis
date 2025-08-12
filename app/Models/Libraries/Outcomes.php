<?php

namespace App\Models\Libraries;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\SubmissionData;

class Outcomes extends Model
{
    protected $table = 'utxvj_pm_dost_outcomes';
    protected $primaryKey = 'dost_outcome_id';
    
    public $timestamps = false;
    
    protected $fillable = [
        'title',
        'description', 
        'enabled', 
    ];

    
    public function submissionData(): HasMany
    {
        return $this->hasMany(SubmissionData::class, 'dost_outcome_id', 'dost_outcome_id');
    }

}
