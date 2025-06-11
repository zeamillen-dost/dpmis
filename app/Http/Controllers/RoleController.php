<?php

namespace App\Http\Controllers;

use App\Models\Libraries\ProponentRoles;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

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

    public function getProponentRolesWithCount()
    {
        $roles = DB::table('utxvj_pm_proponent_roles as roles')
            ->leftJoin('utxvj_pm_submission_proponents as proponents', 'roles.role_id', '=', 'proponents.role_id')
            ->select(
                'roles.role_id',
                'roles.title',
                DB::raw('COUNT(proponents.proponent_id) as users_count')
            )
            ->groupBy('roles.role_id', 'roles.title')
            ->orderBy('roles.role_id')
            ->get();

        return response()->json($roles);
    }


}
