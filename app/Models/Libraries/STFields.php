<?php

namespace App\Models\Libraries;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\SubmissionData;

class STFields extends Model
{
    protected $table = 'utxvj_pm_s_and_t_fields';
    protected $primaryKey = 's_and_t_field_id';
    public $timestamps = false;
    
    protected $fillable = [
        'title',
        'description',
        'enabled',
    ];

    
    public function submissionData(): HasMany
    {
        return $this->hasMany(SubmissionData::class, 's_and_t_field_id', 's_and_t_field_id');
    }

}
