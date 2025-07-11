<?php

namespace App\Models\Libraries;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Province extends Model
{
    //
    protected $table = 'utxvj_pm_provinces';
    protected $primaryKey = 'province_id';    
    public $timestamps = false;

    protected $fillable = [
        'province_id',
        'psgc_code',
        'title', 
        'reg_code', 
        'prov_code', 
        'region_id', 
    ];
    
    public function region(): BelongsTo
    {
        return $this->belongsTo(Region::class, 'region_id', 'region_id');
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
