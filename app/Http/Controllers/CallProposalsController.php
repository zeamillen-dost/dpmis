<?php 
namespace App\Http\Controllers;

use App\Models\CallProposals;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;

class CallProposalsController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $callsQuery = CallProposals::with('agency')
            ->where('enabled', 1)
            ->where('start_date', '<=', now())
            ->where('end_date', '>=', now());

        // ✅ add where clause (0 = concept, 1 = fullblown)
        if ($request->filled('is_fullblown')) {
            $callsQuery->where('is_fullblown', (int) $request->is_fullblown);
        }

        $calls = $callsQuery
            ->orderBy('call_proposal_id', 'desc')
            ->get([
                'call_proposal_id',
                'title',
                'cfp_classification',     // ✅ ADD
                'accepted_proposal_type', // optional but useful
                'agency_id',              // optional
                'is_fullblown',           // optional
                'start_date',             // optional
                'end_date',               // optional
            ]);

        return response()->json($calls);
    }


    public function adminIndex(Request $request): JsonResponse
    {
        $query = CallProposals::with('agency')
            ->orderBy($request->get('sortBy', 'call_proposal_id'), $request->get('sortDir', 'desc'));

        if ($request->filled('search')) {
            $query->where('title', 'LIKE', "%{$request->search}%");
        }

        if ($request->filled('fundingAgency')) {
            $query->where('agency_id', $request->fundingAgency);
        }

        if ($request->filled('cfpClassification')) {
            $query->where('cfp_classification', $request->cfpClassification);
        }

        if ($request->filled('status')) {
            switch ($request->status) {
                case 'open':
                    $query->where('start_date', '<=', now())->where('end_date', '>=', now());
                    break;
                case 'soon':
                    $query->where('start_date', '>', now());
                    break;
                case 'closed':
                    $query->where('end_date', '<', now());
                    break;
            }
        }


        return response()->json($query->paginate($request->get('limit', 10)));
    }


    public function updateIndex()
    {
        return Inertia::render('User/AdmiCallProposal');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'code' => 'required|string|max:100',
            'description' => 'required|string',
            'cfp_classification' => 'required|integer',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'evaluation_start_date' => 'required|date',
            'year_funded' => 'required|integer',
            'accepted_proposal_type' => 'nullable|integer',
            'agency_id' => 'nullable|integer',
            'processing_time' => 'nullable|integer',
            'remarks' => 'nullable|string',
            'enabled' => 'required|boolean',
            'is_fullblown' => 'nullable|in:0,1',
        ]);

        $proposal = CallProposals::create($validated);

        return response()->json([
            'message' => 'Call for Proposal created successfully!',
            'proposal' => $proposal
        ], 201);
    }

    public function showJson($id): JsonResponse
    {
        $call = CallProposals::findOrFail($id);
        return response()->json($call);
    }

    // UPDATE
    public function update(Request $request, $id)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'code' => 'required|string|max:100',
            'description' => 'required|string',
            'cfp_classification' => 'required|integer',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'evaluation_start_date' => 'required|date',
            'year_funded' => 'required|integer',
            'agency_id' => 'nullable|integer',
            'remarks' => 'nullable|string',
            'enabled' => 'required|boolean',
            'accepted_proposal_type' => 'nullable|integer',
            'processing_time' => 'nullable|integer',
            'is_fullblown' => 'nullable|in:0,1',
        ]);

        $call = CallProposals::findOrFail($id);
        $call->update($validated);

        return response()->json([
            'message' => 'Call for Proposal updated successfully!',
            'proposal' => $call
        ]);
    }

    // DELETE
    public function destroy($id)
    {
        $call = CallProposals::findOrFail($id);
        $call->delete();

        return response()->json([
            'message' => 'Call for Proposal deleted successfully.'
        ]);
    }


}
