<?php

namespace App\Models\Libraries;

use Illuminate\Database\Eloquent\Model;

class PREXC extends Model
{
    protected $table = 'utxvj_pm_prexc';
    protected $primaryKey = 'prexc_id';
    public $timestamps = false;
    
    protected $fillable = [
        'title',
        'enabled',
    ];
}
