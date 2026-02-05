<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FtmProgressOutput extends Model
{
    protected $table = 'utxvj_pm_ftm_progress_output';
    protected $primaryKey = 'output_id';
    public $timestamps = false;

    protected $fillable = [
        'progress_id','currentHalf','expected','actualOutput','periodPA','cumulativePA',
        'expenditure','remarks','date_created','date_updated','is_active','is_deleted'
    ];
}
