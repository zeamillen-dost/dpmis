<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Logs extends Model
{
    //
    protected $table = 'utxvj_pm_logs';
    protected $primaryKey = 'log_id';

    protected $fillable = [
        'api_id',
        'submission_id',
        'saving',
        'split_fund',
        'within_ceiling',
        'above_ceiling',
        'status',
        'remarks',
        'lib_revision_id',
        'draft_lib_revision_id',
    ];
}
