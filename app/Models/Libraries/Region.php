<?php

namespace App\Models\Libraries;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Region extends Model
{
    //
    protected $table = 'utxvj_pm_regions';
    protected $primaryKey = 'region_id';

    
    public function region(): HasMany
    {
        return $this->hasmany(Region::class,'region_id','region_id');
    }

    public function municipality(): HasMany
    {
        return $this->hasmany(Municipality::class,'municipality_id','municipality_id');
    }
    
    public function barangay(): HasMany
    {
        return $this->hasmany(Barangay::class,'barangay_id','barangay_id');
    }
}
