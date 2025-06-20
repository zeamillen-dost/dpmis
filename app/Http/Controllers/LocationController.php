<?php

namespace App\Http\Controllers;

use App\Models\Libraries\Country;
use App\Models\Libraries\Region;
use App\Models\Libraries\Province;
use App\Models\Libraries\Municipality;
use App\Models\Libraries\Barangay;


class LocationController extends Controller
{
    public function getCountries() {
        return response()->json(Country::orderBy('title')->get());
    }

    public function getRegions($countryId) {
        // Only return regions if the selected country is the Philippines (id: 177)
        if ((int) $countryId === 177) {
            return response()->json(Region::orderBy('title')->get());
        }

        // For other countries, return an empty array
        return response()->json([]);
    }


    public function getProvinces($regionId) {
        return response()->json(Province::where('region_id', $regionId)->orderBy('title')->get());
    }

    public function getMunicipalities($provinceId) {
        return response()->json(Municipality::where('province_id', $provinceId)->orderBy('title')->get());
    }

    public function getBarangays($municipalityId) {
        return response()->json(Barangay::where('municipality_id', $municipalityId)->orderBy('title')->get());
    }
}