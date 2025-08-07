<?php

namespace App\Http\Controllers\Libraries;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use App\Models\Libraries\DostPillars;

class DostPillarsController extends Controller
{
    public function page()
    {
        return Inertia::render('Libraries/Pillars');
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        // Start query using Eloquent
        $query = DostPillars::withCount(["submissionData"]);

        // Filter (search by title or description)
        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('title', 'like', '%' . $request->search . '%');
            });
        }

        // Sorting
        if (
            $request->filled('sort') &&
            in_array($request->sort, ['pillars_id', 'title','enabled'])
        ) {
            $query->orderBy($request->sort, $request->direction === 'desc' ? 'desc' : 'asc');
        }

        // Pagination
        $perPage = $request->input('perPage', 10);
        $pillars = $query->paginate($perPage)->appends($request->all());

        return response()->json([
            'pillars' => $pillars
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

        $pillar = DostPillars::create($validated);
        return response()->json($pillar);
    }

    /**
     * Display the specified resource.
     */
    public function show(DostPillars $pillar)
    {
        return response()->json($pillar);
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
    public function update(Request $request, DostPillars $pillar)
    {        
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'enabled' => 'required|integer',
        ]);

        $pillar->update($validated);
        return response()->json($pillar);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(DostPillars $pillar)
    {        
        $pillar->delete();
        return response()->json(['message' => 'Deleted']);
    }
}
