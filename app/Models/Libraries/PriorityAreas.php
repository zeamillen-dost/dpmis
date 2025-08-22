<?php

namespace App\Models\Libraries;

use Illuminate\Database\Eloquent\Model;

class PriorityAreas extends Model
{
    //
    protected $table = 'utxvj_pm_pillarspriorityareas';
    protected $primaryKey = 'pareas_id';
    public $timestamps = false;
    
    protected $fillable = [
        'title',
        'enabled',
    ];
}
