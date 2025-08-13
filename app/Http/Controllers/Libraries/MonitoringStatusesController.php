<?php

namespace App\Http\Controllers\Libraries;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use App\Models\Libraries\MonitoringStatus;

class MonitoringStatusesController extends Controller
{
    public function page()
    {
        return Inertia::render('Libraries/MonitoringStatuses');
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $query = MonitoringStatus::query();

        // Filter (search by title or description)
        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('title', 'like', '%' . $request->search . '%');
            });
        }

        // Sorting
        if (
            $request->filled('sort') &&
            in_array($request->sort, ['pms_id', 'title','description','enabled'])
        ) {
            $query->orderBy($request->sort, $request->direction === 'desc' ? 'desc' : 'asc');
        }

        // Pagination
        $perPage = $request->input('perPage', 10);
        $monitoringstatuses = $query->paginate($perPage)->appends($request->all());

        return response()->json([
            'monitoringstatuses' => $monitoringstatuses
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
            'enabled' => 'required|integer',
        ]);

        $monitoringstatus = MonitoringStatus::create($validated);
        return response()->json($monitoringstatus);
    }

    /**
     * Display the specified resource.
     */
    public function show(MonitoringStatus $monitoringstatus)
    {
        return response()->json($monitoringstatus);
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
    public function update(Request $request, MonitoringStatus $monitoringstatus )
    {        
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string|max:255',
            'enabled' => 'required|integer',
        ]);

        $monitoringstatus->update($validated);
        return response()->json($monitoringstatus);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(MonitoringStatus $monitoringstatus)
    {        
        $monitoringstatus->delete();
        return response()->json(['message' => 'Deleted']);
    }
}
