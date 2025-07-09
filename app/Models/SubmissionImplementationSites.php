<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SubmissionImplementationSites extends Model
{
    protected $table = 'utxvj_pm_submission_implementation_sites';
    protected $primaryKey = 'site_id';

    // ✅ Add this so you can use `create()` and `updateOrCreate()`
    protected $fillable = [
        'concept_id',
        'submission_id',
        'site',
        'country_id',
        'region_id',
        'province_id',
        'municipality_id',
        'barangay_id',
        'foreign_barangay',
        'foreign_municipality',
        'foreign_district',
        'foreign_province',
        'foreign_region',
    ];

    public $timestamps = false; // ✅ Optional, but necessary if your table has no `created_at` or `updated_at`

    public function submission(): BelongsTo
    {
        return $this->belongsTo(Submissions::class, 'submission_id', 'submission_id');
    }
}
