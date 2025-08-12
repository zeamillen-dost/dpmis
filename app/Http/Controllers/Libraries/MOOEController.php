<?php

namespace App\Http\Controllers\Libraries;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use App\Models\Libraries\{MOOE, MOOEItems,MOOESubcategories};

class MOOEController extends Controller
{
    
    public function page()
    {
        $mooeList = MOOE::all();
        $mooeSubcategoriesList = MOOESubcategories::all();
        return Inertia::render('Libraries/MOOEItems',[
            'mooeList' => $mooeList,
            'mooeSubcategoriesList' => $mooeSubcategoriesList
        ]);
    }


    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    { 

        $query = MOOEItems::with(['mooe', 'subcategory']);

        // Filter (search by title or description)
        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('title', 'like', '%' . $request->search . '%')
                ->orWhere('uacs_code', 'like', '%' . $request->search . '%');
            });
        }

        // Sorting
        if (
            $request->filled('sort') &&
            in_array($request->sort, ['mooe_item_id','mooe_id', 'mooe_subcat_id','uacs_code','title','description','enabled'])
        ) {
            $query->orderBy($request->sort, $request->direction === 'desc' ? 'desc' : 'asc');
        }

        // Pagination
        $perPage = $request->input('perPage', 10);
        $mooeItems = $query->paginate($perPage)->appends($request->all());

        return response()->json([
            'mooeItems' => $mooeItems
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
            'uacs_code' => 'required|string|max:255',
            'mooe_id' => 'required|integer',
            'mooe_subcat_id' => 'required|integer',
            'description' => 'nullable|string|max:255',
            'enabled' => 'required|integer',
        ]);

        $mooeItem = MOOEItems::create($validated);
        return response()->json($mooeItem);
    }

    /**
     * Display the specified resource.
     */
    public function show(MOOEItems $mooeItem)
    {
        return response()->json($mooeItem);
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
    public function update(Request $request, MOOEItems $mooeItem )
    {        
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'uacs_code' => 'required|string|max:255',
            'mooe_id' => 'required|integer',
            'mooe_subcat_id' => 'required|integer',
            'description' => 'nullable|string|max:255',
            'enabled' => 'required|integer',
        ]);

        $mooeItem->update($validated);
        return response()->json($mooeItem);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(MOOEItems $mooeItem)
    {        
        $mooeItem->delete();
        return response()->json(['message' => 'Deleted']);
    }
}
