<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Agencies extends Model
{
    protected $table = 'utxvj_pm_agencies';
    protected $primaryKey = 'agency_id';

    public function cfp(): HasMany
    {
        return $this->hasMany(CallProposals::class, 'agency_id', 'agency_id');
    }
}
