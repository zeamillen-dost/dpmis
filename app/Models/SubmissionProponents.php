<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SubmissionProponents extends Model
{
    //
    protected $table = 'utxvj_pm_submission_proponents';
    protected $primaryKey = 'proponent_id';
    protected $fillable = [
        'submission_id',
        'researcher_id',
        'first_name',
        'middle_name',
        'last_name',
        'suffix_name',
        'gender',
        'email',
        'landline',
        'fax',
        'mobile',
        'institution_id',
        'other_institution',
        'expertise',
        'role_id',
        'title_id',
    ];
    
    public function submission(): BelongsTo
    {
        return $this->belongsTo(Submissions::class, 'submission_id', 'submission_id');
    }
}
