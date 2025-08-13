<?php

namespace App\Http\Controllers\Libraries;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use App\Models\Libraries\STActivityClassifications;

class STActivityClassificationsController extends Controller
{
    public function page()
    {
        return Inertia::render('Libraries/STActivityClassifications');
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $query = STActivityClassifications::query();

        // Filter (search by title or description)
        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('title', 'like', '%' . $request->search . '%');
            });
        }

        // Sorting
        if (
            $request->filled('sort') &&
            in_array($request->sort, ['s_and_t_activity_id', 'title','description','enabled'])
        ) {
            $query->orderBy($request->sort, $request->direction === 'desc' ? 'desc' : 'asc');
        }

        // Pagination
        $perPage = $request->input('perPage', 10);
        $classifications = $query->paginate($perPage)->appends($request->all());

        return response()->json([
            'classifications' => $classifications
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

        $classification = STActivityClassifications::create($validated);
        return response()->json($classification);
    }

    /**
     * Display the specified resource.
     */
    public function show(STActivityClassifications $classification)
    {
        return response()->json($classification);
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
    public function update(Request $request, STActivityClassifications $classification )
    {        
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string|max:255',
            'enabled' => 'required|integer',
        ]);

        $classification->update($validated);
        return response()->json($classification);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(STActivityClassifications $classification)
    {        
        $classification->delete();
        return response()->json(['message' => 'Deleted']);
    }
}
