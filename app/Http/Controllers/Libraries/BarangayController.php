<?php

namespace App\Http\Controllers\Libraries;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use App\Models\Libraries\Barangay;

class BarangayController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        return Inertia::render('Libraries/Barangays');
    }

    public function list(Request $request)
    {
        // Start query using Eloquent
        
        $query = Barangay::with(['region', 'province', 'municipality']);

        // Filter (search by title or description)
        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('title', 'like', '%' . $request->search . '%')
                ->orWhere('psgc_code', 'like', '%' . $request->search . '%');
            });
        }

        // Sorting
        if (
            $request->filled('sort') &&
            in_array($request->sort, ['barangay_id', 'title', 'psgc_code'])
        ) {
            $query->orderBy($request->sort, $request->direction === 'desc' ? 'desc' : 'asc');
        }

        // Pagination
        $perPage = $request->input('perPage', 10);
        $barangays = $query->paginate($perPage)->appends($request->all());

        return response()->json([
            'barangays' => $barangays
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
         $validated = $request->validate([
            'title' => 'required|string|max:255',
            'psgc_code' => 'required|string|max:255',
            'region_id' => 'required|integer',
            'province_id' => 'required|integer',
            'municipality_id' => 'required|integer',
        ]);

        $country = Barangay::create($validated);
        return response()->json($country);
    }

    /**
     * Display the specified resource.
     */
    public function show(Barangay $country)
    {
        return response()->json($country);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $i)
    {        
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Barangay $country)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'psgc_code' => 'required|string|max:255',
            'region_id' => 'required|integer',
            'province_id' => 'required|integer',
            'municipality_id' => 'required|integer',
        ]);

        $country->update($validated);
        return response()->json($country);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Barangay $country)
    {
        $country->delete();
        return response()->json(['message' => 'Deleted']);
    }
}
