<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\{BelongsTo, HasOne};
use App\Models\Libraries\Agencies;

class SubmissionLibItems extends Model
{
    //
    protected $table = 'utxvj_pm_submission_lib_items';
    protected $primaryKey = 'lib_item_id';
    
    public function lib(): BelongsTo
    {
        return $this->belongsTo(SubmissionLib::class, 'lib_id', 'lib_id');
    }

    public function counterpartAgency(): BelongsTo
    {
        return $this->belongsTo(Agencies::class, 'counterpart_agency_id', 'agency_id');
    }

    public function counterpartDost(): BelongsTo
    {
        return $this->belongsTo(Agencies::class, 'counterpart_dost', 'agency_id');
    }

}
