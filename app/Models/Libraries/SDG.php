<?php

namespace App\Models\Libraries;

use Illuminate\Database\Eloquent\Model;

class SDG extends Model
{
    //
    protected $table = 'utxvj_pm_sd_goals';
    protected $primaryKey = 'sdg_id';
    public $timestamps = false;
    
    protected $fillable = [
        'title',
        'description',
        'enabled',
    ];
}
