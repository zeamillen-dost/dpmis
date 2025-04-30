<?php

namespace App\Http\Controllers;

use App\Models\Libraries\Agencies;
use Illuminate\Http\JsonResponse;

class FetchAgencies extends Controller
{
    public function getAgencies(): JsonResponse
    {
        $agencies = Agencies::select('agency_id', 'title')
                            ->orderBy('title')
                            ->get();

        return response()->json($agencies);
    }
}
