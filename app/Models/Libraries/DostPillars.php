<?php

namespace App\Models\Libraries;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\SubmissionData;

class DostPillars extends Model
{
    //
    protected $table = 'utxvj_pm_dost_pillars';
    protected $primaryKey = 'pillars_id';
    public $timestamps = false;

    
    protected $fillable = [
        'title',
        'enabled', 
    ];

    public function submissionData(): HasMany
    {
        return $this->hasMany(SubmissionData::class, 'pillars_id', 'pillars_id');
    }
    
}
