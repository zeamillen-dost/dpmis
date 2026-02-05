<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FtmProgressAccomplishment extends Model
{
    protected $table = 'utxvj_pm_ftm_progress_accomplishment';
    protected $primaryKey = 'accomplishment_id';
    public $timestamps = false;

    protected $fillable = [
        'progress_id','currentHalf','objective','target','actual','periodPA','cumulativePA',
        'expenditure','remarks','date_created','date_updated','is_active','is_deleted'
    ];
}
