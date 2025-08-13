<?php

namespace App\Models\Libraries;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\SubmissionData;

class NonRDType extends Model
{
    protected $table = 'utxvj_pm_nonrd';
    protected $primaryKey = 'nonrd_id';
    public $timestamps = false;
    
    protected $fillable = [
        'title',
        'enabled',
    ];

    public function submissionData(): HasMany
    {
        return $this->hasMany(SubmissionData::class, 'nonrd_id', 'nonrd_id');
    }
}
