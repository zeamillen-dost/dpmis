<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SubmissionSixPs extends Model
{
    protected $table = 'utxvj_pm_sixpsadditional';
    protected $primaryKey = 'submission_id';
    public $incrementing = false; // Since submission_id is also a foreign key
    protected $keyType = 'int';

    public function submission(): BelongsTo
    {
        return $this->belongsTo(Submissions::class, 'submission_id', 'submission_id');
    }
}
