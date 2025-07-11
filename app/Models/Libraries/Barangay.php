<?php

namespace App\Models\Libraries;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

use App\Models\Libraries\Agencies;

class Barangay extends Model
{
    //
    protected $table = 'utxvj_pm_barangays';
    protected $primaryKey = 'barangay_id';
    public $timestamps = false;

    protected $fillable = [
        'barangay_id',
        'psgc_code',
        'title', 
        'reg_code', 
        'prov_code', 
        'citymun_code', 
        'region_id', 
        'province_id', 
        'municipality_id', 
    ];

    public function municipality(): BelongsTo
    {
        return $this->belongsTo(Municipality::class, 'municipality_id', 'municipality_id');
    }

    public function province(): BelongsTo
    {
        return $this->belongsTo(Province::class, 'province_id', 'province_id');
    }

    public function region(): BelongsTo
    {
        return $this->belongsTo(Region::class, 'region_id', 'region_id');
    }
}
