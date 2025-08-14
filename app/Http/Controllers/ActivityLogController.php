<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use App\Models\Logs;

class ActivityLogController extends Controller
{
    public function page()
    {
        return Inertia::render('Admin/ActivityLogs');
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        // Start query using Eloquent
        $query = Logs::with(["user",
                    'submission.submissionData' => function ($q) {
                        $q->select('submission_id', 'public_title', 'proposal_code'); // only needed columns
                    }
                ]);

        // Filter (search by title or description)
        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('description', 'like', '%' . $request->search . '%')
                ->orWhere('table', 'like', '%' . $request->search . '%')
                ->orWhere('query', 'like', '%' . $request->search . '%');
            });
        }

        // Sorting
        if (
            $request->filled('sort') &&
            in_array($request->sort, ['log_id', 'user_id','ip_address','submission_id','date_created','type','table','query','description'])
        ) {
            $query->orderBy($request->sort, $request->direction === 'desc' ? 'desc' : 'asc');
        }

        // Pagination
        $perPage = $request->input('perPage', 10);
        $activityLogs = $query->paginate($perPage)->appends($request->all());

        return response()->json([
            'activityLogs' => $activityLogs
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
            'ip_address' => 'required|string|max:255',
            'type' => 'required|integer',
            'table' => 'nullable|string|max:255',
            'query' => 'nullable|string|max:255',
            'description' => 'required|string|max:255',
        ]);

        $log = Logs::create($validated);
        return response()->json($log);
    }

    /**
     * Display the specified resource.
     */
    public function show(Logs $log)
    {
        return response()->json($log);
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
    public function update(Request $request, Logs $log)
    {        
        $validated = $request->validate([
            'ip_address' => 'required|string|max:255',
            'type' => 'required|integer',
            'table' => 'nullable|string|max:255',
            'query' => 'nullable|string|max:255',
            'description' => 'required|string|max:255',
        ]);

        $log->update($validated);
        return response()->json($log);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Logs $log)
    {        
        $log->delete();
        return response()->json(['message' => 'Deleted']);
    }
}
