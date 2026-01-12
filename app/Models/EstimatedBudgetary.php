<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EstimatedBudgetary extends Model
{
    use HasFactory;

    protected $table = 'utxvj_pm_submissions_estimatedbudgetary';

    protected $primaryKey = 'concept_lib';

    public $incrementing = true;
    public $timestamps = true;

    protected $fillable = [
        'concept_id',
        'lib_id',
        'submission_id',
        'year_no',     // ✅ add this
        'eb_amount',
    ];
}
