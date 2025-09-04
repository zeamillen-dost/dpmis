<?php

namespace App\Http\Controllers\Libraries;

use App\Http\Controllers\Controller;
use App\Models\Libraries\Agencies;
use App\Models\Libraries\AgencyClassification;
use App\Models\Libraries\Country;
use App\Models\Libraries\Municipality;
use App\Models\Libraries\Region;
use App\Models\Libraries\Province;
use App\Models\Libraries\Barangay;
use Illuminate\Http\Request;
use Inertia\Inertia;

class AgencyController extends Controller
{
    public function index()
    {
        $countries = Country::all();
        $regions = Region::all();
        $provinces = Province::all();
        $municipalities = Municipality::all();
        $barangays = Barangay::all();
        $classification = AgencyClassification::all();

        return Inertia::render('Libraries/Agencies', [
            'countries' => $countries,
            'regions' => $regions,
            'provinces' => $provinces,
            'municipalities' => $municipalities,
            'barangays' => $barangays,
            'classifications' => $classification
        ]);
    }

    public function list(Request $request)
    {
        $query = Agencies::with(['region', 'province', 'municipality', 'barangay','country'])
            ->where('is_deleted', 0);

        if ($request->search) {
            $query->where(function ($q) use ($request) {
                $q->where('title', 'like', '%' . $request->search . '%')
                ->orWhere('code', 'like', '%' . $request->search . '%');
            });
        }

        if ($request->sort && in_array($request->sort, [
            'agency_id', 'code', 'title'
        ])) {
            $query->orderBy($request->sort, $request->direction === 'desc' ? 'desc' : 'asc');
        }

        $perPage = $request->perPage ?? 10;
        $agencies = $query->paginate($perPage)->appends($request->all());

        return response()->json([
            'agencies' => $agencies
        ]);
    }


    // Show the form for creating a new agency.
    public function create()
    {
        return Inertia::render('Libraries/Agencies/Create');
    }

    // Store a newly created agency in storage.
    public function store(Request $request)
    {
        $validated = $request->validate([
            'code' => 'required|string|max:50',
            'title' => 'required|string|max:255',
            'region_id' => 'nullable|integer',
            'province_id' => 'nullable|integer',
            'municipality_id' => 'nullable|integer',
            'barangay_id' => 'nullable|integer',
            'country_id' => 'nullable|integer',
            'foreign_address' => 'nullable|string',
            'remarks' => 'nullable|string',
            'classification' => 'nullable|string',
            'dost_class_id' => 'nullable|integer',
        ]);

        $validated['foreign_address'] = $validated['foreign_address'] ?? 'N/A';
        $validated['is_deleted'] = 0;
        $validated['date_created'] = now();

        $agency = Agencies::create($validated);
        
        return response()->json([
            'agency' => $agency,
            'success' => true,
            'message' => 'Agency created successfully.'
        ]);
    }

    // Display the specified agency.
    public function show(Agencies $agency)
    {
        return Inertia::render('Libraries/Agencies/Show', [
            'agency' => $agency
        ]);
    }

    // Show the form for editing the specified agency.
    public function edit(Agencies $agency)
    {
        return Inertia::render('Libraries/Agencies/Edit', [
            'agency' => $agency
        ]);
    }

    // Update the specified agency in storage.
    public function update(Request $request, Agencies $agency)
    {
        $validated = $request->validate([
            'code' => 'required|string|max:50',
            'title' => 'required|string|max:255',
            'region_id' => 'nullable|integer',
            'province_id' => 'nullable|integer',
            'municipality_id' => 'nullable|integer',
            'barangay_id' => 'nullable|integer',
            'country_id' => 'nullable|integer',
            'foreign_address' => 'nullable|string',
            'remarks' => 'nullable|string',
            'classification' => 'nullable|string',
            'dost_class_id' => 'nullable|integer',
        ]);

        $agency->update($validated);

        
        return response()->json([
            'agency' => $agency,
            'success' => true,
            'message' => 'Agency updated successfully.'
        ]);

        // return redirect()->route('agencies.index')->with('success', 'Agency updated successfully.');
    }

    // Soft delete the specified agency from storage.
    public function destroy(Agencies $agency)
    {
        $agency->update(['is_deleted' => 1]);

        return redirect()->route('agencies.index')->with('success', 'Agency deleted successfully.');
    }

    // In App\Http\Controllers\Libraries\AgencyController.php

    public function admiIndex(Request $request)
    {
        return Inertia::render('User/AdmiAgencies', [
            'countries'      => Country::select('country_id', 'title', 'code')->orderBy('title')->get(),
            'regions'        => Region::select('region_id', 'title')->orderBy('title')->get(),
            'provinces'      => Province::select('province_id', 'region_id', 'title')->orderBy('title')->get(),
            'municipalities' => Municipality::select('municipality_id', 'province_id', 'title')->orderBy('title')->get(),
            'classifications'=> AgencyClassification::select('dost_class_id', 'title')->orderBy('title')->get(),
        ]);
    }




    public function listWithClassification(Request $request)
    {
        $query = Agencies::with([
        'region',
        'province',
        'municipality',
        'barangay',
        'country',
        'dostClassification' // 👉 include classification relation
        ])->where('is_deleted', 0);


        if ($request->search) {
        $query->where(function ($q) use ($request) {
        $q->where('title', 'like', '%' . $request->search . '%')
        ->orWhere('code', 'like', '%' . $request->search . '%');
        });
        }


        if ($request->sort && in_array($request->sort, ['agency_id', 'code', 'title'])) {
        $query->orderBy($request->sort, $request->direction === 'desc' ? 'desc' : 'asc');
        }


        $perPage = $request->perPage ?? 10;
        $agencies = $query->paginate($perPage)->appends($request->all());


        // Map classification title
        $agencies->getCollection()->transform(function ($agency) {
        $agency->dost_classification = $agency->dostClassification->title ?? null;
        return $agency;
        });


        return response()->json([
        'agencies' => $agencies
        ]);
    }
}
