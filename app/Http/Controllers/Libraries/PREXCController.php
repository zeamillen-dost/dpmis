<?php

namespace App\Http\Controllers\Libraries;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use App\Models\Libraries\PREXC;

class PREXCController extends Controller
{
    
    public function page()
    {
        return Inertia::render('Libraries/PrexcPage');
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $query = PREXC::withCount(["submissionData"]);

        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('title', 'like', '%' . $request->search . '%');
            });
        }

        // Sorting
        if (
            $request->filled('sort') &&
            in_array($request->sort, ['prexc_id', 'title','enabled'])
        ) {
            $query->orderBy($request->sort, $request->direction === 'desc' ? 'desc' : 'asc');
        }

        // Pagination
        $perPage = $request->input('perPage', 10);
        $prexcs = $query->paginate($perPage)->appends($request->all());

        return response()->json([
            'prexcs' => $prexcs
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

        $prexc = PREXC::create($validated);
        return response()->json($prexc);
    }

    /**
     * Display the specified resource.
     */
    public function show(PREXC $prexc)
    {
        return response()->json($prexc);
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
    public function update(Request $request, PREXC $prexc )
    {        
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'enabled' => 'required|integer',
        ]);

        $prexc->update($validated);
        return response()->json($prexc);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(PREXC $prexc)
    {        
        $prexc->delete();
        return response()->json(['message' => 'Deleted']);
    }
}
