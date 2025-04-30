<?php

namespace App\Http\Controllers;

use App\Models\Libraries\PMpriorityAreas;
use Illuminate\Http\JsonResponse;

class fetchPMpriority extends Controller
{
    public function getPMpriority(): JsonResponse
    {
        $pa = PMpriorityAreas::select('pa_id', 'title')
                            ->orderBy('title')
                            ->get();

        return response()->json($pa);
    }
}
