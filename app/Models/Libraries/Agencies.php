<?php

namespace App\Models\Libraries;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

use App\Models\CallProposals;

class Agencies extends Model
{
    protected $table = 'utxvj_pm_agencies';
    protected $primaryKey = 'agency_id';
    
    public function cfp(): HasMany
    {
        return $this->hasMany(CallProposals::class, 'agency_id', 'agency_id');
    }

    public function region(): BelongsTo
    {
        return $this->belongsTo(Region::class, 'region_id', 'region_id');
    }
}
