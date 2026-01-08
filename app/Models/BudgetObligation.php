<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BudgetObligation extends Model
{
    protected $table = 'utxvj_pm_budget_obligation';
    protected $primaryKey = 'ors_id';
    public $timestamps = false; // you have date_created, not created_at/updated_at

    protected $fillable = [
        'submission_id',
        'lib_id',
        'payee',
        'office',
        'address',
        'agency_id',
        'particular',
        'amount',
        'date_created',
    ];

    protected $casts = [
        'ors_id'        => 'int',
        'submission_id' => 'int',
        'lib_id'        => 'int',
        'agency_id'     => 'int',
        'amount'        => 'float',
        'date_created'  => 'datetime',
    ];

    /** One ORS can have many DV releases */
    public function releases(): HasMany
    {
        return $this->hasMany(BudgetRelease::class, 'ors_id', 'ors_id');
    }
}
