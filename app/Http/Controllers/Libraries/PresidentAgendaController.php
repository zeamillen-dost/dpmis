<?php

namespace App\Http\Controllers\Libraries;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use App\Models\Libraries\{PresidentAgenda, PresidentAgendaItems};

class PresidentAgendaController extends Controller
{
    
    public function page()
    {
        $presidentAgendaList = PresidentAgenda::all();
        return Inertia::render('Libraries/PresidentAgenda',['presidentAgendaList' => $presidentAgendaList]);
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    { 

        $query = PresidentAgendaItems::with(['presidentAgenda'])->withCount(["submissionData"]);

        // Filter (search by title or description)
        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('title', 'like', '%' . $request->search . '%');
            });
        }

        // Sorting
        if (
            $request->filled('sort') &&
            in_array($request->sort, ['president_agenda_item_id', 'president_agenda_id', 'title','description','enabled'])
        ) {
            $query->orderBy($request->sort, $request->direction === 'desc' ? 'desc' : 'asc');
        }

        // Pagination
        $perPage = $request->input('perPage', 10);
        $presidentAgendaItems = $query->paginate($perPage)->appends($request->all());

        return response()->json([
            'presidentAgendaItems' => $presidentAgendaItems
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
            'president_agenda_id' => 'required|integer',
            'description' => 'nullable|string|max:255',
            'enabled' => 'required|integer',
        ]);

        $presidentAgendaItem = PresidentAgendaItems::create($validated);
        return response()->json($presidentAgendaItem);
    }

    /**
     * Display the specified resource.
     */
    public function show(PresidentAgendaItems $presidentAgendaItem)
    {
        return response()->json($presidentAgendaItem);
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
    public function update(Request $request, PresidentAgendaItems $presidentAgendaItem )
    {        
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'president_agenda_id' => 'required|integer',
            'description' => 'nullable|string|max:255',
            'enabled' => 'required|integer',
        ]);

        $presidentAgendaItem->update($validated);
        return response()->json($presidentAgendaItem);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(PresidentAgendaItems $presidentAgendaItem)
    {        
        $presidentAgendaItem->delete();
        return response()->json(['message' => 'Deleted']);
    }
}
