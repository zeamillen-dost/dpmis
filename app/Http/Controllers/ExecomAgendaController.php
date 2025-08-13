<?php

namespace App\Http\Controllers;

use App\Models\ExecomAgenda;
use Illuminate\Http\Request;
use Inertia\Inertia;

class ExecomAgendaController extends Controller
{
    //
    public function index()
    {
        $execomAgendas = ExecomAgenda::latest()->paginate(10);
        return Inertia::render('ExecomAgendas/Index', [
            'execomAgendas' => $execomAgendas
        ]);
    }

    public function create()
    {
        return Inertia::render('ExecomAgendas/Create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'title' => 'required|max:255',
            'content' => 'required',
            'enabled' => 'boolean'
        ]);

        $execomAgenda = ExecomAgenda::create($request->all());

        return response()->json([
            'success' => true,
            'message' => 'Execom Agenda created successfully.',
            'data'    => $execomAgenda
        ], 201);
    }

    public function edit($id)
    {
        $execomAgenda = ExecomAgenda::where('id', $id)->first();
        return Inertia::render('ExecomAgendas/Create', [
            'mode' => "edit",
            'execomAgenda' => $execomAgenda
        ]);
    }

    public function update(Request $request, $id)
    {
        $execomAgenda = ExecomAgenda::where('id', $id)->first();
        $request->validate([
            'title' => 'required|max:255',
            'content' => 'required',
            'enabled' => 'boolean'
        ]);

        $execomAgenda->update($request->all());

        
        return response()->json([
            'success' => true,
            'message' => 'Execom Agenda updated successfully.',
            'data'    => $execomAgenda
        ], 200);

        // return redirect()->route('execom-gendas.index')->with('success', 'Execom Agenda updated successfully.');
    }

    public function destroy($id)
    {
        $execomAgenda = ExecomAgenda::where('id', $id)->first();
        $execomAgenda->delete();
        return redirect()->route('execom-gendas.index')->with('success', 'Execom Agenda deleted.');
    }

    // Public page
    public function showPublic()
    {
        $execomAgenda = ExecomAgenda::where('enabled', 1)->where('enabled', true)->first();
        return Inertia::render('ExecomAgendas/ShowPublic', [
            'execomAgenda' => $execomAgenda
        ]);
    }

    public function publicList()
    {
        $execomAgendas = ExecomAgenda::where('enabled', true)->latest()->paginate(10);
        return Inertia::render('ExecomAgendas/PublicList', [
            'execomAgendas' => $execomAgendas
        ]);
    }
}
