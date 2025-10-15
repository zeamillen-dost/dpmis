<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Models\Libraries\Agencies;
use App\Models\Submissions;
use App\Models\API; // adjust namespace if different

class APISubmissionTmpLogs extends Model
{
    protected $table = 'utxvj_pm_api_submission_tmp_logs';
    protected $primaryKey = 'api_submission_log_id';

    // ✅ this table has no created_at/updated_at
    public $timestamps = false;
    const CREATED_AT = null;
    const UPDATED_AT = null;

    // (optional) explicitly allow mass-assign
    protected $fillable = ['submission_id', 'agency_id', 'sending'];

    // (optional) if PK is auto-increment int; set accordingly
    protected $keyType = 'int';
    public $incrementing = true;

    // relations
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
        // owner key is agency_id (as per your schema)
        return $this->belongsTo(API::class, 'agency_id', 'agency_id');
    }
}
