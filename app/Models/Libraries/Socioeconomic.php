<?php

namespace App\Models\Libraries;

use Illuminate\Database\Eloquent\Model;

class Socioeconomic extends Model
{
    //
    protected $table = 'utxvj_pm_socioeconomic';
    protected $primaryKey = 'socioE_id';
    public $timestamps = false;
    
    protected $fillable = [
        'title',
        'enabled',
    ];
}
