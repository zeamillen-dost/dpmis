<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FtmProgress extends Model
{
    protected $table = 'utxvj_pm_ftm_progress';
    protected $primaryKey = 'progress_id';
    public $timestamps = false;

    protected $fillable = [
        'submission_id', 'lib_id', 'projectYear', 'date_created', 'is_deleted'
    ];
}
