<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BudgetRelease extends Model
{
    protected $table = 'utxvj_pm_budget_releases';
    protected $primaryKey = 'dv_id';
    public $timestamps = false; // you have date_created, not created_at/updated_at

    protected $fillable = [
        'submission_id',
        'ors_id',
        'payee',
        'address',
        'particular',
        'amount',
        'date_created',
    ];

    protected $casts = [
        'dv_id'         => 'int',
        'submission_id' => 'int',
        'ors_id'        => 'int',
        'amount'        => 'float',
        'date_created'  => 'datetime',
    ];

    public function obligation(): BelongsTo
    {
        return $this->belongsTo(BudgetObligation::class, 'ors_id', 'ors_id');
    }
}
