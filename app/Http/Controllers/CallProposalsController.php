<?php 
namespace App\Http\Controllers;

use App\Models\CallProposals;
use Illuminate\Http\JsonResponse;

class CallProposalsController extends Controller
{
    public function index(): JsonResponse
    {
        $calls = CallProposals::with('agency')
            ->where('enabled', 1)
            ->where('start_date', '<=', now())
            ->where('end_date', '>=', now())
            ->orderBy('call_proposal_id', 'desc')
            ->select('call_proposal_id', 'title')
            ->get();

        return response()->json($calls);
    }
}
