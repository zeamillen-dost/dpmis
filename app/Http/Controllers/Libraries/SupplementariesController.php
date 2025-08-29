<?php

namespace App\Http\Controllers\Libraries;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use App\Models\Libraries\Supplementaries;

class SupplementariesController extends Controller
{
    public function page()
    {
        return Inertia::render('Libraries/Supplementaries');
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $query = Supplementaries::query();

        // Filter (search by title or description)
        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('title', 'like', '%' . $request->search . '%')
                ->orWhere('description', 'like', '%' . $request->search . '%');
            });
        }

        // Sorting
        if (
            $request->filled('sort') &&
            in_array($request->sort, ['supplementary_id', 'title','description','ordering','enabled'])
        ) {
            $query->orderBy($request->sort, $request->direction === 'desc' ? 'desc' : 'asc');
        }

        // Pagination
        $perPage = $request->input('perPage', 10);
        $supplementaries = $query->paginate($perPage)->appends($request->all());

        return response()->json([
            'supplementaries' => $supplementaries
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
            'ordering' => 'required|integer',
            'enabled' => 'required|integer',
        ]);

        $supplementary = Supplementaries::create($validated);
        return response()->json($supplementary);
    }

    /**
     * Display the specified resource.
     */
    public function show(Supplementaries $supplementary)
    {
        return response()->json($supplementary);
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
    public function update(Request $request, Supplementaries $supplementary )
    {        
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string|max:255',
            'ordering' => 'required|integer',
            'enabled' => 'required|integer',
        ]);

        $supplementary->update($validated);
        return response()->json($supplementary);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Supplementaries $supplementary)
    {        
        $supplementary->delete();
        return response()->json(['message' => 'Deleted']);
    }

    public function dropdown()
    {
        $items = Supplementaries::where('enabled', 1)
            ->orderBy('ordering')
            ->get(['supplementary_id as id', 'title']);

        return response()->json($items);
    }

    public function all()
    {
        $items = Supplementaries::where('enabled', 1)
            ->orderBy('ordering')
            ->get();

        return response()->json([
            'data' => $items
        ]);
    }


}
