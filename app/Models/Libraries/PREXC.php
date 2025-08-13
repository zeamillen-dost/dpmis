<?php

namespace App\Models\Libraries;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\SubmissionData;

class PREXC extends Model
{
    protected $table = 'utxvj_pm_prexc';
    protected $primaryKey = 'prexc_id';
    public $timestamps = false;
    
    protected $fillable = [
        'title',
        'enabled',
    ];

    public function submissionData(): HasMany
    {
        return $this->hasMany(SubmissionData::class, 'prexc_id', 'prexc_id');
    }
}
