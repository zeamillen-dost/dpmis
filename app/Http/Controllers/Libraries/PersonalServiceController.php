<?php

namespace App\Http\Controllers\Libraries;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use App\Models\Libraries\{PersonalService, PersonalServiceItems};

class PersonalServiceController extends Controller
{
    
    public function page()
    {
        $psList = PersonalService::all();
        return Inertia::render('Libraries/PSItems',[
            'psList' => $psList
        ]);
    }
    
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    { 

        $query = PersonalServiceItems::with(['personalService']);

        // Filter (search by title or description)
        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('title', 'like', '%' . $request->search . '%')
                ->orWhere('year_rate', 'like', '%' . $request->search . '%')
                ->orWhere('salary_grade', 'like', '%' . $request->search . '%')
                ->orWhere('mode_payment', 'like', '%' . $request->search . '%');
            });
        }

        // Sorting
        if (
            $request->filled('sort') &&
            in_array($request->sort, ['ps_item_id', 'ps_id', 'salary_grade','salary','mode_payment','year_rate','enabled'])
        ) {
            $query->orderBy($request->sort, $request->direction === 'desc' ? 'desc' : 'asc');
        }

        // Pagination
        $perPage = $request->input('perPage', 10);
        $psItems = $query->paginate($perPage)->appends($request->all());

        return response()->json([
            'psItems' => $psItems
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
            'ps_id' => 'required|integer',
            'salary_grade' => 'required|integer',
            'salary' => 'required|decimal',
            'mode_payment' => 'required|string|max:255',
            'year_rate' => 'required|integer',
            'enabled' => 'required|integer',
        ]);

        $psItem = PersonalServiceItems::create($validated);
        return response()->json($psItem);
    }

    /**
     * Display the specified resource.
     */
    public function show(PersonalServiceItems $psItem)
    {
        return response()->json($psItem);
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
    public function update(Request $request, PersonalServiceItems $psItem )
    {        
        $validated = $request->validate([
            'ps_id' => 'required|integer',
            'salary_grade' => 'required|integer',
            'salary' => 'required|decimal',
            'mode_payment' => 'required|string|max:255',
            'year_rate' => 'required|integer',
            'enabled' => 'required|integer',
        ]);

        $psItem->update($validated);
        return response()->json($psItem);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(PersonalServiceItems $psItem)
    {        
        $psItem->delete();
        return response()->json(['message' => 'Deleted']);
    }
}
