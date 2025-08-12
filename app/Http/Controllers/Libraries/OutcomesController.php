<?php

namespace App\Http\Controllers\Libraries;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use App\Models\Libraries\Outcomes;

class OutcomesController extends Controller
{
    public function page()
    {
        return Inertia::render('Libraries/Outcomes');
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $query = Outcomes::withCount(["submissionData"]);

        // Filter (search by title or description)
        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('title', 'like', '%' . $request->search . '%');
            });
        }

        // Sorting
        if (
            $request->filled('sort') &&
            in_array($request->sort, ['dost_outcome_id', 'title','description','enabled'])
        ) {
            $query->orderBy($request->sort, $request->direction === 'desc' ? 'desc' : 'asc');
        }

        // Pagination
        $perPage = $request->input('perPage', 10);
        $outcomes = $query->paginate($perPage)->appends($request->all());

        return response()->json([
            'outcomes' => $outcomes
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

        $outcome = Outcomes::create($validated);
        return response()->json($outcome);
    }

    /**
     * Display the specified resource.
     */
    public function show(Outcomes $outcome)
    {
        return response()->json($outcome);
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
    public function update(Request $request, Outcomes $outcome )
    {        
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string|max:255',
            'enabled' => 'required|integer',
        ]);

        $outcome->update($validated);
        return response()->json($outcome);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Outcomes $outcome)
    {        
        $outcome->delete();
        return response()->json(['message' => 'Deleted']);
    }
}
