<?php

namespace App\Http\Controllers\Libraries;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use App\Models\Libraries\PriorityAreas;

class PriorityAreasController extends Controller
{
    public function page()
    {
        return Inertia::render('Libraries/PriorityAreas');
    }
        /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        // Start query using Eloquent
        $query = PriorityAreas::query();

        // Filter (search by title or description)
        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('title', 'like', '%' . $request->search . '%');
            });
        }

        // Sorting
        if (
            $request->filled('sort') &&
            in_array($request->sort, ['pareas_id', 'title','enabled'])
        ) {
            $query->orderBy($request->sort, $request->direction === 'desc' ? 'desc' : 'asc');
        }

        // Pagination
        $perPage = $request->input('perPage', 10);
        $priorityAreas = $query->paginate($perPage)->appends($request->all());

        return response()->json([
            'priorityAreas' => $priorityAreas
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
            'enabled' => 'required|integer',
        ]);

        $priorityArea = PriorityAreas::create($validated);
        return response()->json($priorityArea);
    }

    /**
     * Display the specified resource.
     */
    public function show(PriorityAreas $priorityArea)
    {
        return response()->json($priorityArea);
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
    public function update(Request $request, PriorityAreas $priorityArea)
    {        
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'enabled' => 'required|integer',
        ]);

        $priorityArea->update($validated);
        return response()->json($priorityArea);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(PriorityAreas $priorityArea)
    {        
        $priorityArea->delete();
        return response()->json(['message' => 'Deleted']);
    }
}
