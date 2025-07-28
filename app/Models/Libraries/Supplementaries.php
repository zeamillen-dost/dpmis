<?php

namespace App\Models\Libraries;

use Illuminate\Database\Eloquent\Model;

class Supplementaries extends Model
{
    protected $table = 'utxvj_pm_supplementaries';
    protected $primaryKey = 'supplementary_id';
    public $timestamps = false;
    
    protected $fillable = [
        'title',
        'enabled',
        'ordering',
    ];
}
