<?php

namespace App\Http\Controllers\Libraries;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use App\Models\Libraries\GADItems;
use App\Models\Libraries\GAD;

class GADController extends Controller
{
    public function page()
    {
        $gadList = GAD::all();
        return Inertia::render('Libraries/GadItems',['gadList' => $gadList]);
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        // Start query using Eloquent
        $query = GADItems::with(["gad"]);

        // Filter (search by title or description)
        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('title', 'like', '%' . $request->search . '%');
            });
        }

        // Sorting
        if (
            $request->filled('sort') &&
            in_array($request->sort, ['gad_item_id', 'title','enabled'])
        ) {
            $query->orderBy($request->sort, $request->direction === 'desc' ? 'desc' : 'asc');
        }

        // Pagination
        $perPage = $request->input('perPage', 10);
        $gadItems = $query->paginate($perPage)->appends($request->all());

        return response()->json([
            'gadItems' => $gadItems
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
            'gad_id' => 'required|integer',
            'no_score' => 'nullable|decimal',
            'partly_score' => 'nullable|decimal',
            'yes_score' => 'nullable|decimal',
            'enabled' => 'required|integer',
        ]);

        $gadItem = GADItems::create($validated);
        return response()->json($gadItem);
    }

    /**
     * Display the specified resource.
     */
    public function show(GADItems $gadItem)
    {
        return response()->json($gadItem);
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
    public function update(Request $request, GADItems $gadItem)
    {        
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'gad_id' => 'required|integer',
            'no_score' => 'nullable|decimal',
            'partly_score' => 'nullable|decimal',
            'yes_score' => 'nullable|decimal',
            'enabled' => 'required|integer',
        ]);

        $gadItem->update($validated);
        return response()->json($gadItem);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(GADItems $gadItem)
    {        
        $gadItem->delete();
        return response()->json(['message' => 'Deleted']);
    }
}
