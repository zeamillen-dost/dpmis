<?php

namespace App\Http\Controllers;

use App\Models\Libraries\ProponentRoles;
use Illuminate\Http\Request;

class RoleController extends Controller
{
    // GET /api/proponent_roles
    public function index()
    {
        return response()->json(ProponentRoles::all());
    }

    // POST /api/proponent_roles
    public function store(Request $request)
    {
        $request->validate([
            'title' => 'required|string|max:255'
        ]);

        $role = ProponentRoles::create([
            'title' => $request->title
        ]);

        return response()->json($role, 201);
    }

    // PUT /api/proponent_roles/{id}
    public function update(Request $request, $id)
    {
        $request->validate([
            'title' => 'required|string|max:255'
        ]);

        $role = ProponentRoles::findOrFail($id);
        $role->title = $request->title;
        $role->save();

        return response()->json($role);
    }
}
