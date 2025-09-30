<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Models\Libraries\Agencies;

class APISubmissionTmpLogs extends Model
{
    //
    protected $table = 'utxvj_pm_api_submission_tmp_logs';
    protected $primaryKey = 'api_submission_log_id';

        
    public function submission(): BelongsTo
    {
        return $this->belongsTo(Submissions::class, 'submission_id', 'submission_id');
    }

    public function agency(): BelongsTo
    {
        return $this->belongsTo(Agencies::class, 'agency_id', 'agency_id');
    }


    public function api(): BelongsTo
    {
        return $this->belongsTo(API::class, 'agency_id', 'agency_id'); // owner key is agency_id
    }
}
