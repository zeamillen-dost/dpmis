<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Statuses extends Model
{
    protected $table = 'utxvj_pm_statuses';
    protected $primaryKey = 'status_id';

    // // (Optional) Disable timestamps if the table doesn't have `created_at` and `updated_at`
    public $timestamps = false;

    
    protected $fillable = [
        'status_id',
        'title',
        'description', 
        'legend', 
    ];


    // A Status can be associated with multiple SubmissionStatuses
    public function submissionStatuses(): HasMany
    {
        return $this->hasMany(SubmissionStatuses::class, 'status_id', 'status_id');
    }

    public function submissions()
    {
        return $this->hasMany(Submissions::class, 'current_status', 'status_id');
    }
}
