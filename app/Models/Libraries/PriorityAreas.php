<?php

namespace App\Models\Libraries;

use Illuminate\Database\Eloquent\Model;

class PriorityAreas extends Model
{
    //
    protected $table = 'utxvj_pm_priority_areas';
    protected $primaryKey = 'pa_id';
    public $timestamps = false;
    
    protected $fillable = [
        'title',
        'enabled',
    ];
}
