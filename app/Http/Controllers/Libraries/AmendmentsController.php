<?php

namespace App\Http\Controllers\Libraries;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use App\Models\Libraries\Amendments;

class AmendmentsController extends Controller
{
    
    public function page()
    {
        return Inertia::render('Libraries/Amendments');
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        // Start query using Eloquent
        $query = Amendments::query();

        // Filter (search by title or description)
        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('title', 'like', '%' . $request->search . '%')
                ->orWhere('group_amend', 'like', '%' . $request->search . '%');
            });
        }

        // Sorting
        if (
            $request->filled('sort') &&
            in_array($request->sort, ['amendment_id', 'title', 'group_amend'])
        ) {
            $query->orderBy($request->sort, $request->direction === 'desc' ? 'desc' : 'asc');
        }

        // Pagination
        $perPage = $request->input('perPage', 10);
        $ammendments = $query->paginate($perPage)->appends($request->all());

        return response()->json([
            'ammendments' => $ammendments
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
            'group_amend' => 'required|integer',
        ]);

        $ammendment = Amendments::create($validated);
        return response()->json($ammendment);
    }

    /**
     * Display the specified resource.
     */
    public function show(Amendments $ammendment)
    {
        return response()->json($ammendment);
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
    public function update(Request $request, Amendments $ammendment)
    {        
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'group_amend' => 'required|integer',
        ]);

        $ammendment->update($validated);
        return response()->json($ammendment);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Amendments $ammendment)
    {        
        $ammendment->delete();
        return response()->json(['message' => 'Deleted']);
    }
}
