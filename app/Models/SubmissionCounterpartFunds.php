<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Models\Libraries\Agencies;

class SubmissionCounterpartFunds extends Model
{
    //
    protected $table = 'utxvj_pm_submission_counterpart_funds';
    protected $primaryKey = 'counterpart_fund_id';
    protected $fillable = [
        'counterpart_fund_id',
        'submission_id',
        'counterpart_agency_id',
        'counterpart_amount',
        'lib_id',
    ];
    
    public function submission(): BelongsTo
    {
        return $this->belongsTo(Submissions::class, 'submission_id', 'submission_id');
    }

    public function lib(): BelongsTo
    {
        return $this->belongsTo(SubmissionLib::class, 'lib_id', 'lib_id');
    }
    
    public function agency(): BelongsTo
    {
        return $this->belongsTo(Agencies::class, 'counterpart_agency_id', 'agency_id');
    }
}
