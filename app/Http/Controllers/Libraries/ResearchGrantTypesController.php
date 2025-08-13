<?php

namespace App\Http\Controllers\Libraries;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use App\Models\Libraries\ResearchGrantTypes;

class ResearchGrantTypesController extends Controller
{
    public function page()
    {
        return Inertia::render('Libraries/ResearchGrantTypes');
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $query = ResearchGrantTypes::query();

        // Filter (search by title or description)
        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('title', 'like', '%' . $request->search . '%')
                ->orwWhere('description', 'like', '%' . $request->search . '%')
                ->orwWhere('code', 'like', '%' . $request->search . '%');
            });
        }

        // Sorting
        if (
            $request->filled('sort') &&
            in_array($request->sort, ['research_grant_type_id', 'title', 'code','description', 'processing_time','enabled'])
        ) {
            $query->orderBy($request->sort, $request->direction === 'desc' ? 'desc' : 'asc');
        }

        // Pagination
        $perPage = $request->input('perPage', 10);
        $researchGrantTypes = $query->paginate($perPage)->appends($request->all());

        return response()->json([
            'researchGrantTypes' => $researchGrantTypes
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
            'code' => 'required|string|max:255',
            'description' => 'nullable|string|max:255',
            'processing_time' => 'required|integer',
            'enabled' => 'required|integer',
        ]);

        $researchGrantType = ResearchGrantTypes::create($validated);
        return response()->json($researchGrantType);
    }

    /**
     * Display the specified resource.
     */
    public function show(ResearchGrantTypes $researchGrantType)
    {
        return response()->json($researchGrantType);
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
    public function update(Request $request, ResearchGrantTypes $researchGrantType )
    {        
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'code' => 'required|string|max:255',
            'description' => 'nullable|string|max:255',
            'processing_time' => 'required|integer',
            'enabled' => 'required|integer',
        ]);

        $researchGrantType->update($validated);
        return response()->json($researchGrantType);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(ResearchGrantTypes $researchGrantType)
    {        
        $researchGrantType->delete();
        return response()->json(['message' => 'Deleted']);
    }
}
