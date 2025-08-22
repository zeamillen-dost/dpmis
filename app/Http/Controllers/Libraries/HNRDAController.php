<?php

namespace App\Http\Controllers\Libraries;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use App\Models\Libraries\{HNRDA, HNRDAItems};

class HNRDAController extends Controller
{

    public function page()
    {
        $hnrdaList = HNRDA::all();
        return Inertia::render('Libraries/HNRDAItems',['hnrdaList' => $hnrdaList]);
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    { 

        $query = HNRDAItems::with(['hnrda'])->withCount(["submissionData"]);

        // Filter (search by title or description)
        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('title', 'like', '%' . $request->search . '%');
            });
        }

        // Sorting
        if (
            $request->filled('sort') &&
            in_array($request->sort, ['hnrda_item_id', 'hnrda_id', 'title','description','enabled'])
        ) {
            $query->orderBy($request->sort, $request->direction === 'desc' ? 'desc' : 'asc');
        }

        // Pagination
        $perPage = $request->input('perPage', 10);
        $hnrdaItems = $query->paginate($perPage)->appends($request->all());

        return response()->json($hnrdaItems->items());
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
            'hnrda_id' => 'required|integer',
            'description' => 'nullable|string|max:255',
            'enabled' => 'required|integer',
        ]);

        $hnrdaItem = HNRDAItems::create($validated);
        return response()->json($hnrdaItem);
    }

    /**
     * Display the specified resource.
     */
    public function show(HNRDAItems $hnrdaItem)
    {
        return response()->json($hnrdaItem);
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
    public function update(Request $request, HNRDAItems $hnrdaItem )
    {        
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'hnrda_id' => 'required|integer',
            'description' => 'nullable|string|max:255',
            'enabled' => 'required|integer',
        ]);

        $hnrdaItem->update($validated);
        return response()->json($hnrdaItem);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(HNRDAItems $hnrdaItem)
    {        
        $hnrdaItem->delete();
        return response()->json(['message' => 'Deleted']);
    }

    public function list()
    {
        return response()->json(
            HNRDA::select('hnrda_id as value', 'title')
                ->where('enabled', 1)
                ->get()
        );
    }

    public function itemlist()
    {
        // Fully unpaginated response
        $items = HNRDAItems::select('hnrda_item_id', 'hnrda_item_id as value', 'title')
            ->where('enabled', 1)
            ->orderBy('hnrda_item_id', 'asc') // Optional
            ->get();

        return response()->json($items);
    }




}
