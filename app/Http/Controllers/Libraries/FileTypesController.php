<?php

namespace App\Http\Controllers\Libraries;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use App\Models\Libraries\FileTypes;

class FileTypesController extends Controller
{
    
    public function page()
    {
        return Inertia::render('Libraries/FileTypes');
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $query = FileTypes::query();

        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('title', 'like', '%' . $request->search . '%');
            });
        }

        // Sorting
        if (
            $request->filled('sort') &&
            in_array($request->sort, ['filetype_id', 'title'])
        ) {
            $query->orderBy($request->sort, $request->direction === 'desc' ? 'desc' : 'asc');
        }

        // Pagination
        $perPage = $request->input('perPage', 10);
        $filetypes = $query->paginate($perPage)->appends($request->all());

        return response()->json([
            'filetypes' => $filetypes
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
        ]);

        $filetype = FileTypes::create($validated);
        return response()->json($filetype);
    }

    /**
     * Display the specified resource.
     */
    public function show(FileTypes $filetype)
    {
        return response()->json($filetype);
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
    public function update(Request $request, FileTypes $filetype )
    {        
        $validated = $request->validate([
            'title' => 'required|string|max:255',
        ]);

        $filetype->update($validated);
        return response()->json($filetype);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(FileTypes $filetype)
    {        
        $filetype->delete();
        return response()->json(['message' => 'Deleted']);
    }
}
