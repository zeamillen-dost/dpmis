<?php

namespace App\Http\Controllers\Libraries;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use App\Models\Libraries\Country;

class CountryController extends Controller
{
    

    public function list(Request $request)
    {
        // Start query using Eloquent
        $query = Country::query();

        // Filter (search by title or description)
        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('title', 'like', '%' . $request->search . '%')
                ->orWhere('code', 'like', '%' . $request->search . '%');
            });
        }

        // Sorting
        if (
            $request->filled('sort') &&
            in_array($request->sort, ['country_id', 'title', 'code'])
        ) {
            $query->orderBy($request->sort, $request->direction === 'desc' ? 'desc' : 'asc');
        }

        // Pagination
        $perPage = $request->input('perPage', 10);
        $countries = $query->paginate($perPage)->appends($request->all());

        return response()->json([
            'countries' => $countries
        ]);
    }
    
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        return Inertia::render('Libraries/Countries');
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
            'code' => 'required|string|max:255',
        ]);

        $country = Country::create($validated);
        return response()->json($country);
    }

    /**
     * Display the specified resource.
     */
    public function show(Country $country)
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
    public function update(Request $request, Country $country)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'code' => 'required|string|max:255',
        ]);

        $country->update($validated);
        return response()->json($country);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Country $country)
    {
        $country->delete();
        return response()->json(['message' => 'Deleted']);
    }
}
