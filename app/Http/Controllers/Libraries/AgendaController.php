<?php

namespace App\Http\Controllers\Libraries;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use App\Models\Libraries\{Agenda,AgendaItems};

class AgendaController extends Controller
{

    public function page()
    {
        return Inertia::render('Libraries/Agendas');
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        // Start query using Eloquent
        $query = Agenda::with(["items"]);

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
            in_array($request->sort, ['dost_agenda_id', 'title', 'description','enabled'])
        ) {
            $query->orderBy($request->sort, $request->direction === 'desc' ? 'desc' : 'asc');
        }

        // Pagination
        $perPage = $request->input('perPage', 10);
        $agendas = $query->paginate($perPage)->appends($request->all());

        return response()->json([
            'agendas' => $agendas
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
            'enabled' => 'required|integer',
        ]);

        $agenda = Agenda::create($validated);
        return response()->json($agenda);
    }

    /**
     * Display the specified resource.
     */
    public function show(Agenda $agenda)
    {
        return response()->json($agenda);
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
    public function update(Request $request, Agenda $agenda)
    {        
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'required|string|max:255',
            'enabled' => 'required|integer',
        ]);

        $agenda->update($validated);
        return response()->json($agenda);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Agenda $agenda)
    {        
        $agenda->delete();
        return response()->json(['message' => 'Deleted']);
    }
}
