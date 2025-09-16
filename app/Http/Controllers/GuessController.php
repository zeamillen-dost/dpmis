<?php

namespace App\Http\Controllers;

use App\Models\ConceptProposal;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Support\Facades\DB;

use App\Models\Submissions;
use App\Models\SubmissionStatuses;
use App\Models\CallProposals;

class GuessController extends Controller
{    
    //
    public function index(){
        return Inertia::render('Track');
    }

    public function getCallForProposals(Request $request)
    {
        $search = $request->input('search');
        $sortBy = $request->input('sortBy', 'call_proposal_id');
        $sortDir = $request->input('sortDir', 'desc');
        $limit = $request->input('limit', 10); // default 10 per page
    
        $query = CallProposals::with('agency')
            ->where('enabled', 1);
    
        // Search by title
        if (!empty($search)) {
            $query->where('title', 'like', '%' . $search . '%');
        }
    
        // Sorting
        switch ($sortBy) {
            case 'agency.title':
                $query->join('utxvj_pm_agencies as ag', 'ag.agency_id', '=', 'utxvj_pm_call_proposals.agency_id')
                      ->orderBy('ag.title', $sortDir)
                      ->select('utxvj_pm_call_proposals.*');
                break;
    
            case 'activecall':
                $query->orderByRaw("
                    CASE
                        WHEN enabled = 1 AND start_date <= NOW() AND end_date >= NOW() THEN 1
                        WHEN start_date > NOW() THEN 2
                        ELSE 0
                    END $sortDir
                ");
                break;
    
            case 'title':
            case 'start_date':
            case 'end_date':
            case 'year_funded':
            case 'remarks':
                $query->orderBy($sortBy, $sortDir);
                break;
    
            default:
                $query->orderBy('call_proposal_id', 'desc');
                break;
        }
    
        // Return paginated result
        return response()->json($query->paginate($limit));
    }

    public function getSubmissionStatuses(Request $request)
    {
        $proposal_code = $request->proposal_code;

        if (!$proposal_code) {
            return response()->json(['message' => 'Proposal code is required'], 400);
        }

        // First, attempt to find by SubmissionData
        $submission = Submissions::whereHas('submissionData', function ($query) use ($proposal_code) {
            $query->where('proposal_code', $proposal_code);
        })->first();

        if ($submission) {
            
            return response()->json([
                'type' => 'submission',
                'proposal_code' => $submission->submissionData->proposal_code,
                'status' => $submission->currentStatus?->title,
                'legend' => $submission->currentStatus?->legend,
                'date_status_modified' => $submission->date_status_modified,
                'statuses' => $submission->statuses->map(function ($status) {
                    $submissionStatus = SubmissionStatuses::where('submission_status_id', $status->pivot->submission_status_id)
                                        ->with(['transition', 'user'])
                                        ->first();

                    return [
                        'status' => $status->title ?? null,
                        'legend' => $status->legend ?? "",
                        'agency_status_name' => $submissionStatus->agency_status_name ?? null,
                        'date_created' => $submissionStatus->date_created ?? null,
                        'transition' => $submissionStatus?->transition?->title_past,
                        'user' => $submissionStatus?->user ? $submissionStatus->user->name : null
                    ];
                })
            ]);
        }

        // If no submission found, fallback to ConceptProposal
        $concept = ConceptProposal::where('proposal_code', $proposal_code)->first();

        if ($concept) {
            return response()->json([
                'type' => 'concept',
                'proposal_code' => $concept->proposal_code,
                'status' => $concept->status?->title ?? $concept->current_status,
                'legend' => $concept->status?->legend ?? '',
                'date_status_modified' => $concept->date_submitted ?? $concept->updated_at,
                'statuses' => SubmissionStatuses::where('concept_id', $concept->concept_id)
                    ->with(['transition', 'user', 'status'])
                    ->get()
                    ->map(function ($status) {
                        return [
                            'status' => $status->status?->title ?? $status->status_id,
                            'legend' => $status->status?->legend ?? '',
                            'agency_status_name' => $status->agency_status_name,
                            'date_created' => $status->date_created,
                            'transition' => $status->transition?->title_past,
                            'user' => $status->user?->name,
                        ];
                    })
            ]);
        }

        return response()->json(['message' => 'No matching submission or concept proposal found.'], 404);
    }



    public function getDownloadableFiles(){

    }

    public function getActiveExecomFile(){
        
    }
}
