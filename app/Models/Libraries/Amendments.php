<?php

namespace App\Models\Libraries;

use Illuminate\Database\Eloquent\Model;

class Amendments extends Model
{
    protected $table = 'utxvj_pm_amendments';
    protected $primaryKey = 'amendment_id';

    public $timestamps = false;
    protected $fillable = [
        'title',
        'group_amend', 
    ];
}
