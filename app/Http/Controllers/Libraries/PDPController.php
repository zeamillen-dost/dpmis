<?php

namespace App\Http\Controllers\Libraries;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use App\Models\Libraries\{PDP, PDPItems};

class PDPController extends Controller
{
    
    public function page()
    {
        $pdpList = PDP::all();
        return Inertia::render('Libraries/PDPItems',['pdpList' => $pdpList]);
    }

        /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    { 

        $query = PDPItems::with(['pdp'])->withCount(["submissionData"]);

        // Filter (search by title or description)
        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('title', 'like', '%' . $request->search . '%');
            });
        }

        // Sorting
        if (
            $request->filled('sort') &&
            in_array($request->sort, ['pdp_item_id', 'pdp_id', 'isMainPDP', 'title','description','enabled'])
        ) {
            $query->orderBy($request->sort, $request->direction === 'desc' ? 'desc' : 'asc');
        }

        // Pagination
        $perPage = $request->input('perPage', 10);
        $pdpItems = $query->paginate($perPage)->appends($request->all());

        return response()->json([
            'pdpItems' => $pdpItems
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
            'pdp_id' => 'required|integer',
            'description' => 'nullable|string|max:255',
            'isMainPDP' => 'nullable|integer',
            'enabled' => 'required|integer',
        ]);

        $pdpItem = PDPItems::create($validated);
        return response()->json($pdpItem);
    }

    /**
     * Display the specified resource.
     */
    public function show(PDPItems $pdpItem)
    {
        return response()->json($pdpItem);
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
    public function update(Request $request, PDPItems $pdpItem )
    {        
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'pdp_id' => 'required|integer',
            'description' => 'nullable|string|max:255',
            'isMainPDP' => 'nullable|integer',
            'enabled' => 'required|integer',
        ]);

        $pdpItem->update($validated);
        return response()->json($pdpItem);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(PDPItems $pdpItem)
    {        
        $pdpItem->delete();
        return response()->json(['message' => 'Deleted']);
    }
}
