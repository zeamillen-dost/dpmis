<?php

namespace App\Http\Controllers\Libraries;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use App\Models\Libraries\NonRDType;

class NonRDTypeController extends Controller
{
    
    public function page()
    {
        return Inertia::render('Libraries/NonRDTypePage');
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $query = NonRDType::withCount(["submissionData"]);

        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('title', 'like', '%' . $request->search . '%');
            });
        }

        // Sorting
        if (
            $request->filled('sort') &&
            in_array($request->sort, ['nonrd_id', 'title','enabled'])
        ) {
            $query->orderBy($request->sort, $request->direction === 'desc' ? 'desc' : 'asc');
        }

        // Pagination
        $perPage = $request->input('perPage', 10);
        $nonrdTypes = $query->paginate($perPage)->appends($request->all());

        return response()->json([
            'nonrdTypes' => $nonrdTypes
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

        $nonRDType = NonRDType::create($validated);
        return response()->json($nonRDType);
    }

    /**
     * Display the specified resource.
     */
    public function show(NonRDType $nonRDType)
    {
        return response()->json($nonRDType);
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
    public function update(Request $request, NonRDType $nonRDType )
    {        
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'enabled' => 'required|integer',
        ]);

        $nonRDType->update($validated);
        return response()->json($nonRDType);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(NonRDType $nonRDType)
    {        
        $nonRDType->delete();
        return response()->json(['message' => 'Deleted']);
    }
}
