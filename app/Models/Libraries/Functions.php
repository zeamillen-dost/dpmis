<?php

namespace App\Models\Libraries;

use Illuminate\Database\Eloquent\Model;

class Functions extends Model
{
    protected $table = 'utxvj_pm_functions';
    protected $primaryKey = 'function_id';
    public $timestamps = false;
    
    protected $fillable = [
        'title',
        'code',
        'function_year',
        'enabled',
    ];
}
