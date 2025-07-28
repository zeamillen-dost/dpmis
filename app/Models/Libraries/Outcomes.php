<?php

namespace App\Models\Libraries;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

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

}
