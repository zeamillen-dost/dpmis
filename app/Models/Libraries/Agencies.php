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

    public $timestamps = false;
    protected $fillable = [
        'code',
        'title',
        'region_id', 
        'province_id',
        'municipality_id',
        'barangay_id',
        'country_id',
        'foreign_address',
        'remarks',
        'classification',
        'dost_class_id',
        'date_created',
        'is_deleted',
    ];
    
    public function cfp(): HasMany
    {
        return $this->hasMany(CallProposals::class, 'agency_id', 'agency_id');
    }

    public function region(): BelongsTo
    {
        return $this->belongsTo(Region::class, 'region_id', 'region_id');
    }

    public function province(): BelongsTo
    {
        return $this->belongsTo(Province::class, 'province_id', 'province_id');
    }

    public function municipality(): BelongsTo
    {
        return $this->belongsTo(Municipality::class, 'municipality_id', 'municipality_id');
    }

    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class, 'country_id', 'country_id');
    }

    public function dostClassification(): BelongsTo
    {
        return $this->belongsTo(AgencyClassification::class, 'dost_class_id', 'dost_class_id');
    }

    public function barangay(): BelongsTo
    {
        return $this->belongsTo(Barangay::class, 'barangay_id', 'barangay_id');
    }

}
