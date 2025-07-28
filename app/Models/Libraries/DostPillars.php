<?php

namespace App\Models\Libraries;

use Illuminate\Database\Eloquent\Model;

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
    
}
