<?php

namespace App\Http\Controllers\Libraries;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use App\Models\Libraries\{Agenda,AgendaItems};

class AgendaItemsController extends Controller
{
    
    public function page()
    {
        return Inertia::render('Libraries/AgendaItems');
    }
    
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        // Start query using Eloquent
        $query = AgendaItems::with(["agenda"]);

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
            in_array($request->sort, ['dost_agenda_item_id', 'title', 'description','enabled'])
        ) {
            $query->orderBy($request->sort, $request->direction === 'desc' ? 'desc' : 'asc');
        }

        // Pagination
        $perPage = $request->input('perPage', 10);
        $agendaItems = $query->paginate($perPage)->appends($request->all());

        return response()->json([
            'agendaItems' => $agendaItems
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
            'dost_agenda_id' => 'required|integer',
            'title' => 'required|string|max:255',
            'description' => 'required|string|max:255',
            'enabled' => 'required|integer',
        ]);

        $agendaItem = AgendaItems::create($validated);
        return response()->json($agendaItem);
    }

    /**
     * Display the specified resource.
     */
    public function show(AgendaItems $agendaItem)
    {
        return response()->json($agendaItem);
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
    public function update(Request $request, AgendaItems $agendaItem)
    {        
        $validated = $request->validate([
            'dost_agenda_id' => 'required|integer',
            'title' => 'required|string|max:255',
            'description' => 'required|string|max:255',
            'enabled' => 'required|integer',
        ]);

        $agendaItem->update($validated);
        return response()->json($agendaItem);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(AgendaItems $agendaItem)
    {        
        $agendaItem->delete();
        return response()->json(['message' => 'Deleted']);
    }
}
