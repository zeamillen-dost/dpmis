<?php

// app/Http/Controllers/ForwardProposalController.php
namespace App\Http\Controllers\Proponents;

use App\Http\Controllers\Controller;
use App\Providers\CouncilForwarder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use App\Models\API;
use App\Providers\APITokenService;
use Illuminate\Support\Facades\DB;
use App\Models\Submissions;
use App\Models\Transitions;

use Inertia\Inertia;




class ForwardProposalController extends Controller
{

    // public function store(Request $req)
    // {
    //     $data = $req->validate([
    //         'council'      => 'required|string|in:NRCP,PCAARRD,PCIEERD,PCHRD',
    //         'proposal_id'  => 'required|integer',
    //         // optionally anything else you want to pass
    //     ]);

    //     // TODO: fetch your local proposal & map to the council’s expected schema
    //     // Example (replace with your actual fields):
    //     $proposal = \DB::table('utxvj_pm_submissions_conceptproposal')
    //         ->where('concept_id', $data['proposal_id'])
    //         ->first();

    //     if (!$proposal) {
    //         return response()->json(['message' => 'Proposal not found'], 404);
    //     }

    //     // Build payload. Map your fields to what councils expect.
    //     // Put your full mapping here.
    //     $payload = [
    //         'title' => $proposal->public_title,
    //         'summary' => $proposal->descriptive_summary,
    //         'amount' => (float)($proposal->estimated_amount ?? 0),
    //         'start_date' => $proposal->target_start_date,
    //         'end_date'   => $proposal->target_completion_date,
    //         // … add leader profile, agencies, LIB, sites, etc.
    //     ];

    //     try {
    //         $result = $this->forwarder->forwardProposal(
    //             $data['council'],
    //             $payload,
    //             function (array $pl, $api) {
    //                 // Example: NRCP might need a tiny rename or special field:
    //                 if (str_contains(strtoupper($api->title), 'NRCP')) {
    //                     $pl['project_title'] = $pl['title'];
    //                     unset($pl['title']);
    //                 }
    //                 return $pl;
    //             }
    //         );

    //         // You can log and/or save the external tracking id if returned
    //         Log::info('Forwarded proposal', [
    //             'council' => $data['council'],
    //             'proposal_id' => $data['proposal_id'],
    //             'result' => $result
    //         ]);

    //         return response()->json([
    //             'ok' => true,
    //             'message' => "Forwarded to {$data['council']} successfully.",
    //             'result' => $result,
    //         ]);

    //     } catch (\GuzzleHttp\Exception\ClientException $e) {
    //         $body = (string) $e->getResponse()->getBody();
    //         Log::warning('Council forward client error', ['message' => $e->getMessage(), 'body' => $body]);
    //         return response()->json([
    //             'ok' => false,
    //             'message' => "Council API rejected the request.",
    //             'error' => json_decode($body, true) ?? $body,
    //         ], 422);

    //     } catch (\Throwable $e) {
    //         Log::error('Council forward error', ['message' => $e->getMessage(), 'trace' => $e->getTraceAsString()]);
    //         return response()->json([
    //             'ok' => false,
    //             'message' => 'Unexpected error forwarding to council.',
    //         ], 500);
    //     }
    // }

     public function __construct(
        private CouncilForwarder $forwarder,
        private APITokenService $tokens   // <-- now available as $this->tokens
    ) {}

    public function store(Request $req)
    {
        $data = $req->validate([
            'council'     => 'required|string|in:NRCP,PCAARRD,PCIEERD,PCHRD',
            'concept_id' => 'required|integer',
            'debug'       => 'nullable|boolean',
        ]);

        $proposal = DB::table('utxvj_pm_submissions_conceptproposal')
            ->where('concept_id', $data['concept_id'])
            ->first();

        if (!$proposal) {
            return response()->json(['message' => 'Proposal not found'], 404);
        }

        // Build the payload you plan to send
        $payload = [
            'title'       => $proposal->public_title,
            'summary'     => $proposal->descriptive_summary,
            'amount'      => (float)($proposal->estimated_amount ?? 0),
            'start_date'  => $proposal->target_start_date,
            'end_date'    => $proposal->target_completion_date,
        ];

        // Get API entry + token (works for both debug and real send)
        $api   = $this->tokens->getEntryByCode($data['council']);
        if (!$api) {
            return response()->json(['message' => 'Unknown or disabled council'], 422);
        }
        $token = $this->tokens->getAccessToken($api);

        // If debug mode, interrupt and return everything without sending
        if ($req->boolean('debug')) {
            return response()->json([
                'debug'   => true,
                'message' => 'Debugging council forward — nothing sent.',
                'api' => [
                    'id'        => $api->api_id,
                    'title'     => $api->title,
                    'base_uri'  => $api->uri,
                    'endpoints' => [
                        'token'     => $api->endpoint_token,
                        'projects'  => $api->endpoint_projects,
                        'programs'  => $api->endpoint_programs,
                        'lib'       => $api->endpoint_lib,
                        'files'     => $api->endpoint_file,
                        'statuses'  => $api->endpoint_statuses,
                    ],
                ],
                'token'   => $token,
                'payload' => $payload,
            ]);
        }

        // Real forward
        try {
            $result = $this->forwarder->forwardProposal(
                $data['council'],
                $payload,
                function (array $pl, $apiRow) {
                    if (str_contains(strtoupper($apiRow->title), 'NRCP')) {
                        $pl['project_title'] = $pl['title'];
                        unset($pl['title']);
                    }
                    return $pl;
                }
            );

            Log::info('Forwarded proposal', [
                'council' => $data['council'],
                'concept_id' => $data['concept_id'],
                'result' => $result
            ]);

            return response()->json([
                'ok'      => true,
                'message' => "Forwarded to {$data['council']} successfully.",
                'result'  => $result,
            ]);

        } catch (\GuzzleHttp\Exception\ClientException $e) {
            $body = (string) $e->getResponse()->getBody();
            Log::warning('Council forward client error', ['message' => $e->getMessage(), 'body' => $body]);
            return response()->json([
                'ok'      => false,
                'message' => 'Council API rejected the request.',
                'error'   => json_decode($body, true) ?? $body,
            ], 422);

        } catch (\Throwable $e) {
            Log::error('Council forward error', ['message' => $e->getMessage()]);
            return response()->json([
                'ok'      => false,
                'message' => 'Unexpected error forwarding to council.',
            ], 500);
        }
    }


    public function show($id)
    {
        $submission = Submissions::with([
            'concept', 'currentStatus', // etc.
        ])->findOrFail($id);

        // 👇 Fetch available actions based on current status
        $availableActions = Transitions::where('connected_status_id', $submission->current_status)
            ->where('enabled', 1) // Optional if you only want enabled
            ->orderBy('title')
            ->get();
dd([
    'submission' => $submission->only(['submission_id', 'current_status']),
    'actions' => $availableActions->pluck('title', 'transition_id'),
]);

        return Inertia::render('User/SubmissionDetails', [
            'submission' => $submission,
            'availableActions' => $availableActions,
        ]);
    }
}


