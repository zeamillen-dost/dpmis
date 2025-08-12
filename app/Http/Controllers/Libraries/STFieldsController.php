<?php

namespace App\Http\Controllers\Libraries;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use App\Models\Libraries\STFields;

class STFieldsController extends Controller
{
    
    public function page()
    {
        return Inertia::render('Libraries/STFields');
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        // Start query using Eloquent
        $query = STFields::withCount(["submissionData"]);

        // Filter (search by title or description)
        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('title', 'like', '%' . $request->search . '%');
            });
        }

        // Sorting
        if (
            $request->filled('sort') &&
            in_array($request->sort, ['s_and_t_field_id', 'title','description','enabled'])
        ) {
            $query->orderBy($request->sort, $request->direction === 'desc' ? 'desc' : 'asc');
        }

        // Pagination
        $perPage = $request->input('perPage', 10);
        $stfields = $query->paginate($perPage)->appends($request->all());

        return response()->json([
            'stfields' => $stfields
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
            'description' => 'nullable|string|max:255',
            'enabled' => 'required|integer',
        ]);

        $stfield = STFields::create($validated);
        return response()->json($stfield);
    }

    /**
     * Display the specified resource.
     */
    public function show(STFields $stfield)
    {
        return response()->json($stfield);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, STFields $stfield )
    {        
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string|max:255',
            'enabled' => 'required|integer',
        ]);

        $stfield->update($validated);
        return response()->json($stfield);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(STFields $stfield)
    {        
        $stfield->delete();
        return response()->json(['message' => 'Deleted']);
    }
}
