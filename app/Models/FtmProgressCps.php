<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FtmProgressCps extends Model
{
    protected $table = 'utxvj_pm_ftm_progress_cps';
    protected $primaryKey = 'cps_id';
    public $timestamps = false;

    protected $fillable = [
        'progress_id','currentHalf','cpsType','cpsText','date_created','is_active','is_deleted'
    ];
}
