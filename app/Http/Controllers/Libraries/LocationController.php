<?php

namespace App\Http\Controllers\Libraries;

use App\Http\Controllers\Controller;
use App\Models\Libraries\Country;
use App\Models\Libraries\Municipality;
use App\Models\Libraries\Region;
use App\Models\Libraries\Province;
use App\Models\Libraries\Barangay;
use Illuminate\Http\Request;
use Inertia\Inertia;

class LocationController extends Controller
{
    public function index()
    {
        // return Inertia::render('Libraries/Location');
    }

    public function list(){
        $list = Region::with("region.province.municipality.barangay");
        
        return response()->json([
            'list' => $list
        ]);
    }

    public function barangays(Request $request)
    {
        $request->validate([
            'municipality_id' => 'required|integer'
        ]);

        $barangays = Barangay::where('municipality_id', $request->municipality_id)
                            ->orderBy('title')
                            ->get(['barangay_id', 'title']);

        return response()->json($barangays);
    }

    // Store a newly created location in storage.
    public function store(Request $request)
    {
    }

    // Display the specified location.
    public function show()
    {
    }

    // Show the form for editing the specified location.
    public function edit()
    {
    }

    // Update the specified location in storage.
    public function update()
    {

    }

    // Soft delete the specified location from storage.
    public function destroy()
    {

    }
}
