<?php

// app/Http/Controllers/ForwardProposalController.php
namespace App\Http\Controllers\Proponents;

use App\Http\Controllers\Controller;
use App\Models\CallProposals;
use App\Models\Libraries\Agencies;
use App\Models\Libraries\DostPillars;
use App\Models\Libraries\PriorityAreas;
use App\Providers\CouncilForwarder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use App\Models\API;
use App\Providers\APITokenService;
use Illuminate\Support\Facades\DB;
use App\Models\Submissions;
use App\Models\Transitions;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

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

    //before forwarding modification
    // public function store(Request $req) 
    // {
    //     $data = $req->validate([
    //         'council'     => 'required|string|in:NRCP,PCAARRD,PCIEERD,PCHRD',
    //         'concept_id' => 'required|integer',
    //         'debug'       => 'nullable|boolean',
    //     ]);

    //     $proposal = DB::table('utxvj_pm_submissions_conceptproposal')
    //         ->where('concept_id', $data['concept_id'])
    //         ->first();

    //     if (!$proposal) {
    //         return response()->json(['message' => 'Proposal not found'], 404);
    //     }

    //     // Build the payload you plan to send
    //     $payload = [
    //         'title'       => $proposal->public_title,
    //         'summary'     => $proposal->descriptive_summary,
    //         'amount'      => (float)($proposal->estimated_amount ?? 0),
    //         'start_date'  => $proposal->target_start_date,
    //         'end_date'    => $proposal->target_completion_date,
    //     ];

    //     // Get API entry + token (works for both debug and real send)
    //     $api   = $this->tokens->getEntryByCode($data['council']);
    //     if (!$api) {
    //         return response()->json(['message' => 'Unknown or disabled council'], 422);
    //     }
    //     $token = $this->tokens->getAccessToken($api);

    //     // If debug mode, interrupt and return everything without sending
    //     if ($req->boolean('debug')) {
    //         return response()->json([
    //             'debug'   => true,
    //             'message' => 'Debugging council forward — nothing sent.',
    //             'api' => [
    //                 'id'        => $api->api_id,
    //                 'title'     => $api->title,
    //                 'base_uri'  => $api->uri,
    //                 'endpoints' => [
    //                     'token'     => $api->endpoint_token,
    //                     'projects'  => $api->endpoint_projects,
    //                     'programs'  => $api->endpoint_programs,
    //                     'lib'       => $api->endpoint_lib,
    //                     'files'     => $api->endpoint_file,
    //                     'statuses'  => $api->endpoint_statuses,
    //                 ],
    //             ],
    //             'token'   => $token,
    //             'payload' => $payload,
    //         ]);
    //     }

    //     // Real forward
    //     try {
    //         $result = $this->forwarder->forwardProposal(
    //             $data['council'],
    //             $payload,
    //             function (array $pl, $apiRow) {
    //                 if (str_contains(strtoupper($apiRow->title), 'NRCP')) {
    //                     $pl['project_title'] = $pl['title'];
    //                     unset($pl['title']);
    //                 }
    //                 return $pl;
    //             }
    //         );

    //         Log::info('Forwarded proposal', [
    //             'council' => $data['council'],
    //             'concept_id' => $data['concept_id'],
    //             'result' => $result
    //         ]);

    //         return response()->json([
    //             'ok'      => true,
    //             'message' => "Forwarded to {$data['council']} successfully.",
    //             'result'  => $result,
    //         ]);

    //     } catch (\GuzzleHttp\Exception\ClientException $e) {
    //         $body = (string) $e->getResponse()->getBody();
    //         Log::warning('Council forward client error', ['message' => $e->getMessage(), 'body' => $body]);
    //         return response()->json([
    //             'ok'      => false,
    //             'message' => 'Council API rejected the request.',
    //             'error'   => json_decode($body, true) ?? $body,
    //         ], 422);

    //     } catch (\Throwable $e) {
    //         Log::error('Council forward error', ['message' => $e->getMessage()]);
    //         return response()->json([
    //             'ok'      => false,
    //             'message' => 'Unexpected error forwarding to council.',
    //         ], 500);
    //     }
    // }



    public function store(Request $req)
    {
        $data = $req->validate([
            'council'    => 'required|string|in:NRCP,PCAARRD,PCIEERD,PCHRD',
            'concept_id' => 'required|integer',
            'debug'      => 'nullable|boolean',
        ]);

        $proposal = DB::table('utxvj_pm_submissions_conceptproposal')
            ->where('concept_id', $data['concept_id'])
            ->first();

        if (!$proposal) {
            return response()->json(['message' => 'Proposal not found'], 404);
        }

        // Translate enumerations
        $proposalTypeMap = [
            1 => 'R&D Program',
            2 => 'R&D Project',
            3 => 'Non R&D Program',
            4 => 'Non R&D Project',
            5 => 'Start-up R&D Program',
            6 => 'Start-up Non R&D Program',
            7 => 'Technicom'
        ];

        $classificationMap = [
            1 => 'New Proposal',
            2 => 'Resubmitted Proposal',
            3 => 'Directed Proposal',
        ];

        $programTypeMap = [1 => 'Basic', 2 => 'Applied'];

        $programAreaMap = [
            1 => 'Agriculture',
            2 => 'Health',
            3 => 'Industry, Energy and Emerging Technology',
            4 => 'Disaster Risk Reduction and Climate Change Adaptation',
        ];

        //  Call Proposal
        $call = CallProposals::where('call_proposal_id', $proposal->call_proposal_id)
            ->first();

        //  DOST Pillars
        $pillars = DostPillars::whereIn('pillars_id', explode(',', $proposal->pillars_id ?? ''))
            ->get(['pillars_id', 'title'])
            ->map(fn($p) => ['pillars_id' => $p->pillars_id, 'pillars_title' => $p->title]);

        //  Priority Areas
        $pareas = PriorityAreas::whereIn('pareas_id', explode(',', $proposal->pareas_id ?? ''))
            ->get(['pareas_id', 'title'])
            ->map(fn($a) => ['pareas_id' => $a->pareas_id, 'pareas_title' => $a->title]);

        //  Cooperating Agency
        $agency = Agencies::where('agency_id', $proposal->cooperating_agency_id)
            ->first();

        $cooperatingAgency = $agency ? [[
            'agency_id' => $agency->agency_id,
            'name'      => $agency->title,
            'acronym'   => $agency->acronym,
        ]] : [];

        //  Implementation Sites
        $sites = DB::table('utxvj_pm_submission_implementation_sites as s')
            ->leftJoin('utxvj_pm_countries as c', 's.country_id', '=', 'c.country_id')
            ->leftJoin('utxvj_pm_regions as r', 's.region_id', '=', 'r.region_id')
            ->leftJoin('utxvj_pm_provinces as p', 's.province_id', '=', 'p.province_id')
            ->leftJoin('utxvj_pm_municipalities as m', 's.municipality_id', '=', 'm.municipality_id')
            ->leftJoin('utxvj_pm_barangays as b', 's.barangay_id', '=', 'b.barangay_id')
            ->where('s.concept_id', $proposal->concept_id)
            ->get([
                's.site_id',
                's.site as implementation_sites',
                's.municipality_id', 'm.title as municipality',
                's.province_id', 'p.title as province',
                's.region_id', 'r.title as region',
                's.barangay_id', 'b.title as barangay',
                's.foreign_barangay', 's.foreign_municipality', 's.foreign_district',
                's.foreign_province', 's.foreign_region',
                's.country_id', 'c.title as country',
            ]);

        //  Files
        $files = DB::table('utxvj_pm_submissions_concept_files')
            ->where('concept_id', $proposal->concept_id)
            ->get()
            ->map(fn($f) => [
                'id'          => $f->concept_file_id,
                'title'       => $f->title,
                'type'        => $f->type,
                'uploaded_at' => $f->date_uploaded,
            ]);

        //  Budget
        $budgetRows = DB::table('utxvj_pm_submissions_estimatedbudgetary')
            ->where('concept_id', $proposal->concept_id)
            ->get(['concept_lib', 'lib_id', 'eb_amount', 'created_at'])
            ->map(fn($b) => [
                'concept_lib' => $b->concept_lib,
                'lib_id'      => $b->lib_id,
                'amount'      => (float)$b->eb_amount,
                'created'     => $b->created_at,
            ]);

        //  Build Payload
        $payload = [
            'concept' => [
                'concept_id'              => $proposal->concept_id,
                'reference_id'            => $proposal->reference_id,
                'proposal_code'           => $proposal->proposal_code,
                'public_title'            => $proposal->public_title,
                'descriptive_summary'     => $proposal->descriptive_summary,
                'overall_summary'         => $proposal->overall_summary,
                'principal_research'      => $proposal->prqa_byProgram,
                'status_id'               => $proposal->current_status,
                'date_submitted'          => $proposal->date_submitted,
                'start_date'              => $proposal->target_start_date,
                'end_date'                => $proposal->target_completion_date,
                'created_at'              => $proposal->created_at,
                'updated_at'              => $proposal->updated_at,
                'user_id'                 => $proposal->user_id,

                // enums
                'proposal_type'           => $proposalTypeMap[$proposal->proposal_type] ?? $proposal->proposal_type,
                'proposal_classification' => $classificationMap[$proposal->proposal_classification] ?? $proposal->proposal_classification,
                'program_type'            => $programTypeMap[$proposal->program_id] ?? $proposal->program_id,
                'program_area'            => $programAreaMap[$proposal->program_type] ?? $proposal->program_type,
            ],

            'call_proposal'      => $call ? ['call_id' => $call->call_proposal_id, 'call_name' => $call->title] : null,
            'dostpillars'        => $pillars,
            'priority_areas'     => $pareas,
            'cooperating_agency' => $cooperatingAgency,
            'sites'              => $sites,
            'files'              => $files,
            'estimated_budgetary'             => [
                'rows'  => $budgetRows,
            ],
        ];

        // Council API token
        $api   = $this->tokens->getEntryByCode($data['council']);
        if (!$api) {
            return response()->json(['message' => 'Unknown or disabled council'], 422);
        }

        $token = $this->tokens->getAccessToken($api);

        DB::table('utxvj_pm_submissions_conceptproposal')
            ->where('concept_id', $data['concept_id'])
            ->update(['current_status' => 37]);

        DB::table('utxvj_pm_submission_statuses')->insert([
            'submission_id'   => null, // concept proposals don’t always have submission_id
            'concept_id'      => $proposal->concept_id,
            'status_id'       => 37, // Forwarded to Council
            'remarks'         => "Forwarded to {$data['council']}",
            'evaluation_level'=> 0,
            'user_id'         => Auth::id(),
            'agency_status_id'         => 0,
            'agency_status_name'         => "",
            'agency_status_type'         => 0,
            'agency_created_by'         => 0,
            'is_closed'         => 0,
            'is_council_notified'         => 0,
            'date_modified'    => Carbon::now(),
            'date_created'    => Carbon::now(),
            'date_actual'     => Carbon::now(),
        ]);

        if ($req->boolean('debug')) {
            return response()->json([
                'debug'   => true,
                'message' => 'Debugging council forward — nothing sent.',
                'api'     => [
                    'id'        => $api->api_id,
                    'title'     => $api->title,
                    'base_uri'  => $api->uri,
                    'endpoints' => [
                        'token'    => $api->endpoint_token,
                        'projects' => $api->endpoint_projects,
                        'programs' => $api->endpoint_programs,
                        'lib'      => $api->endpoint_lib,
                        'files'    => $api->endpoint_file,
                        'statuses' => $api->endpoint_statuses,
                    ],
                ],
                'token'   => $token,
                'payload' => $payload,
                 //'status_updated_to' => 37,
            ]);
        }

        return response()->json([
            'ok'      => true,
            'message' => "Forwarded to {$data['council']} successfully (simulated).",
            'payload' => $payload,
            'status_updated_to' => 37,
        ]);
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
        return Inertia::render('User/SubmissionDetails', [
            'submission' => $submission,
            'availableActions' => $availableActions,
        ]);
    }
}


