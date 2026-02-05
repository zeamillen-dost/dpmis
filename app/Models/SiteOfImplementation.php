<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SiteOfImplementation extends Model
{
    protected $table = 'utxvj_pm_submission_implementation_sites';
    protected $primaryKey = 'site_id';

    protected $fillable = [
        'concept_id',
        'submission_id',
        'site',
        'country_id',
        'region_id',
        'province_id',
        'municipality_id',
        'barangay_id',
        'foreign_region',
        'foreign_province',
        'foreign_municipality',
        'foreign_barangay',
        'foreign_district',
    ];

    public function country()
    {
        return $this->belongsTo(\App\Models\Libraries\Country::class, 'country_id', 'country_id');
    }

    public function region()
    {
        return $this->belongsTo(\App\Models\Libraries\Region::class, 'region_id', 'region_id');
    }

    public function province()
    {
        return $this->belongsTo(\App\Models\Libraries\Province::class, 'province_id', 'province_id');
    }

    public function municipality()
    {
        return $this->belongsTo(\App\Models\Libraries\Municipality::class, 'municipality_id', 'municipality_id');
    }

    public function barangay()
    {
        return $this->belongsTo(\App\Models\Libraries\Barangay::class, 'barangay_id', 'barangay_id');
    }
}
