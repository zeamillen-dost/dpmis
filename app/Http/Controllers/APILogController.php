<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use App\Models\APILogs;
use App\Models\API;

class APILogController extends Controller
{
    public function page()
    {
        $apiList = API::all();
        return Inertia::render('Admin/APILogs', ["apiList" => $apiList]);
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        // Start query using Eloquent
        $query = APILogs::with(["api","submission.submissionData"]);

        // Filter (search by title or description)
        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('remarks', 'like', '%' . $request->search . '%')
                ->orWhere('status', 'like', '%' . $request->search . '%');
            });
        }

        // Sorting
        if (
            $request->filled('sort') &&
            in_array($request->sort, ['api_log_id', 'user_id','ip_address','submission_id','date_created','type','table','query','description'])
        ) {
            $query->orderBy($request->sort, $request->direction === 'desc' ? 'desc' : 'asc');
        }

        // Pagination
        $perPage = $request->input('perPage', 10);
        $apiLogs = $query->paginate($perPage)->appends($request->all());

        return response()->json([
            'apiLogs' => $apiLogs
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
            'api_id' => 'required|integer',
            'submission_id' => 'required|integer',
            'status' => 'nullable|integer',
            'remarks' => 'nullable|string|max:255',
            'date_added' => 'required|string|max:255',
        ]);

        $apiLog = APILogs::create($validated);
        return response()->json($apiLog);
    }

    /**
     * Display the specified resource.
     */
    public function show(APILogs $apiLog)
    {
        return response()->json($apiLog);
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
    public function update(Request $request, APILogs $apiLog)
    {        
        $validated = $request->validate([
            'api_id' => 'required|integer',
            'submission_id' => 'required|integer',
            'status' => 'nullable|integer',
            'remarks' => 'nullable|string|max:255',
            'date_added' => 'required|string|max:255',
        ]);

        $apiLog->update($validated);
        return response()->json($apiLog);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(APILogs $apiLog)
    {        
        $apiLog->delete();
        return response()->json(['message' => 'Deleted']);
    }
}
