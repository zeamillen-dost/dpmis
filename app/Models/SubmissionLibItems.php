<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SubmissionLibItems extends Model
{
    //
    protected $table = 'utxvj_pm_submission_lib_items';
    protected $primaryKey = 'lib_item_id';
    
    public function Lib(): BelongsTo
    {
        return $this->belongsTo(SubmissionLib::class, 'lib_id', 'lib_id');
    }
}
