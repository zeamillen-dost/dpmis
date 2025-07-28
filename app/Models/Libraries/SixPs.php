<?php

namespace App\Models\Libraries;

use Illuminate\Database\Eloquent\Model;

class SixPs extends Model
{
    protected $table = 'utxvj_pm_sixps';
    protected $primaryKey = 'sixps_id';
    public $timestamps = false;
    
    protected $fillable = [
        'description',
        'enabled',
    ];
}
