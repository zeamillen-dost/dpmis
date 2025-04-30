<?php

namespace App\Http\Controllers;

use App\Models\Libraries\ProponentRoles;
use Illuminate\Http\JsonResponse;

class fetchProponentRoles extends Controller
{
    public function getProponentRoles(): JsonResponse
    {
        $proponent_role = ProponentRoles::select('role_id', 'title')
                            ->orderBy('title')
                            ->get();

        return response()->json($proponent_role);
    }
}
