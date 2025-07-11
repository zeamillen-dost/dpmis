<?php

namespace App\Http\Controllers\Libraries;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use App\Models\Statuses;

class StatusController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $statuses = Statuses::all();
        return Inertia::render('Libraries/Status', [
            'statuses' => $statuses,
        ]);
    }

    public function list(Request $request)
    {
        // Start query using Eloquent
        $query = Statuses::withCount(['submissions']);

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
            in_array($request->sort, ['status_id', 'title', 'description', 'submissions_count'])
        ) {
            $query->orderBy($request->sort, $request->direction === 'desc' ? 'desc' : 'asc');
        }

        // Pagination
        $perPage = $request->input('perPage', 10);
        $statuses = $query->paginate($perPage)->appends($request->all());

        return response()->json([
            'statuses' => $statuses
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
            'description' => 'required|string|max:255',
            'legend' => 'required|string|max:255',
        ]);

        $status = Statuses::create($validated);
        return response()->json($status);
    }

    /**
     * Display the specified resource.
     */
    public function show(Statuses $status)
    {
        return response()->json($status);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $i)
    {        
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Statuses $status)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'required|string|max:255',
            'legend' => 'required|string|max:255',
        ]);

        $status->update($validated);
        return response()->json($status);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Statuses $status)
    {
        $status->delete();
        return response()->json(['message' => 'Deleted']);
    }
}
