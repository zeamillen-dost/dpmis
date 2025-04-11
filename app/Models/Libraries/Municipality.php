<?php

namespace App\Models\Libraries;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Municipality extends Model
{
    //
    protected $table = 'utxvj_pm_municipalities';
    protected $primaryKey = 'municipality_id';

    
    public function province(): BelongsTo
    {
        return $this->belongsTo(Province::class, 'province_id', 'province_id');
    }

    public function region(): BelongsTo
    {
        return $this->belongsTo(Region::class, 'region_id', 'region_id');
    }

    public function barangay(): HasMany
    {
        return $this->hasmany(Barangay::class,'barangay_id','barangay_id');
    }
}
