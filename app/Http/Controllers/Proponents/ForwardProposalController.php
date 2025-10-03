<?php

// app/Http/Controllers/ForwardProposalController.php
namespace App\Http\Controllers\Proponents;

use App\Http\Controllers\Controller;
use App\Models\CallProposals;
use App\Models\ConceptProposal;
use App\Models\Libraries\Agencies;
use App\Models\Libraries\DostPillars;
use App\Models\Libraries\PriorityAreas;
use App\Models\User;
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
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;
use Inertia\Inertia;
use Illuminate\Http\Request as HttpRequest;
use Symfony\Component\HttpFoundation\Request as SymfonyRequest;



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



    // public function store(Request $req)
    // {
    //     $data = $req->validate([
    //         'council'    => 'required|string|in:NRCP,PCAARRD,PCIEERD,PCHRD',
    //         'concept_id' => 'required|integer',
    //         'remarks'    => 'nullable|string',
    //         'debug'      => 'nullable|boolean',
    //     ]);

    //     $proposal = DB::table('utxvj_pm_submissions_conceptproposal')
    //         ->where('concept_id', $data['concept_id'])
    //         ->first();

    //     if (!$proposal) {
    //         return response()->json(['message' => 'Proposal not found'], 404);
    //     }

    //     //  Fetch User Info
    //     $user = User::find($proposal->user_id);
    //     $userInfo = $user ? [
    //         'name'  => trim($user->name ?? ($user->userData->first_name ?? '') . ' ' . ($user->userData->last_name ?? '')),
    //         'email' => $user->email,
    //     ] : null;

    //     // === ENUM maps (same as before) ===
    //     $proposalTypeMap = [
    //         1 => 'R&D Program',
    //         2 => 'R&D Project',
    //         3 => 'Non R&D Program',
    //         4 => 'Non R&D Project',
    //         5 => 'Start-up R&D Program',
    //         6 => 'Start-up Non R&D Program',
    //         7 => 'Technicom'
    //     ];
    //     $classificationMap = [1 => 'New Proposal', 2 => 'Resubmitted Proposal', 3 => 'Directed Proposal'];
    //     $programTypeMap = [1 => 'Basic', 2 => 'Applied'];
    //     $programAreaMap = [
    //         1 => 'Agriculture',
    //         2 => 'Health',
    //         3 => 'Industry, Energy and Emerging Technology',
    //         4 => 'Disaster Risk Reduction and Climate Change Adaptation',
    //     ];

    //     // Call Proposal
    //     $call = CallProposals::find($proposal->call_proposal_id);

    //     // DOST Pillars
    //     $pillars = DostPillars::whereIn('pillars_id', explode(',', $proposal->pillars_id ?? ''))
    //         ->get(['pillars_id', 'title'])
    //         ->map(fn($p) => ['pillars_id' => $p->pillars_id, 'pillars_title' => $p->title]);

    //     // Priority Areas
    //     $pareas = PriorityAreas::whereIn('pareas_id', explode(',', $proposal->pareas_id ?? ''))
    //         ->get(['pareas_id', 'title'])
    //         ->map(fn($a) => ['pareas_id' => $a->pareas_id, 'pareas_title' => $a->title]);

    //     // Cooperating Agency
    //     $agency = Agencies::find($proposal->cooperating_agency_id);
    //     $cooperatingAgency = $agency ? [[
    //         'agency_id' => $agency->agency_id,
    //         'name'      => $agency->title,
    //         'acronym'   => $agency->acronym,
    //     ]] : [];

    //     // Implementation Sites
    //     $sites = DB::table('utxvj_pm_submission_implementation_sites as s')
    //         ->leftJoin('utxvj_pm_countries as c', 's.country_id', '=', 'c.country_id')
    //         ->leftJoin('utxvj_pm_regions as r', 's.region_id', '=', 'r.region_id')
    //         ->leftJoin('utxvj_pm_provinces as p', 's.province_id', '=', 'p.province_id')
    //         ->leftJoin('utxvj_pm_municipalities as m', 's.municipality_id', '=', 'm.municipality_id')
    //         ->leftJoin('utxvj_pm_barangays as b', 's.barangay_id', '=', 'b.barangay_id')
    //         ->where('s.concept_id', $proposal->concept_id)
    //         ->get([
    //             's.site_id',
    //             's.site as implementation_sites',
    //             's.municipality_id', 'm.title as municipality',
    //             's.province_id', 'p.title as province',
    //             's.region_id', 'r.title as region',
    //             's.barangay_id', 'b.title as barangay',
    //             's.foreign_barangay', 's.foreign_municipality', 's.foreign_district',
    //             's.foreign_province', 's.foreign_region',
    //             's.country_id', 'c.title as country',
    //         ]);

    //     // Files
    //     $files = DB::table('utxvj_pm_submissions_concept_files')
    //         ->where('concept_id', $proposal->concept_id)
    //         ->get()
    //         ->map(fn($f) => [
    //             'id'          => $f->concept_file_id,
    //             'title'       => $f->title,
    //             'type'        => $f->type,
    //             'uploaded_at' => $f->date_uploaded,
    //         ]);

    //     // Budget
    //     $budgetRows = DB::table('utxvj_pm_submissions_estimatedbudgetary')
    //         ->where('concept_id', $proposal->concept_id)
    //         ->get(['concept_lib', 'lib_id', 'eb_amount', 'created_at'])
    //         ->map(fn($b) => [
    //             'concept_lib' => $b->concept_lib,
    //             'amount'      => (float)$b->eb_amount,
    //             'created'     => $b->created_at,
    //         ]);

    //     // Build Payload
    //     $payload = [
    //         'concept' => [
    //             'concept_id'              => $proposal->concept_id,
    //             'reference_id'            => $proposal->reference_id,
    //             'proposal_code'           => $proposal->proposal_code,
    //             'public_title'            => $proposal->public_title,
    //             'descriptive_summary'     => $proposal->descriptive_summary,
    //             'overall_summary'         => $proposal->overall_summary,
    //             'principal_research'      => $proposal->prqa_byProgram,
    //             'status_id'               => $proposal->current_status,
    //             'date_submitted'          => $proposal->date_submitted,
    //             'start_date'              => $proposal->target_start_date,
    //             'end_date'                => $proposal->target_completion_date,
    //             'created_at'              => $proposal->created_at,
    //             'updated_at'              => $proposal->updated_at,

    //             //  user block instead of raw user_id
    //             'user' => $userInfo,

    //             // enums
    //             'proposal_type'           => $proposalTypeMap[$proposal->proposal_type] ?? $proposal->proposal_type,
    //             'proposal_classification' => $classificationMap[$proposal->proposal_classification] ?? $proposal->proposal_classification,
    //             'program_type'            => $programTypeMap[$proposal->program_id] ?? $proposal->program_id,
    //             'program_area'            => $programAreaMap[$proposal->program_type] ?? $proposal->program_type,
    //         ],

    //         'call_proposal'      => $call ? ['call_id' => $call->call_proposal_id, 'call_name' => $call->title] : null,
    //         'dostpillars'        => $pillars,
    //         'priority_areas'     => $pareas,
    //         'cooperating_agency' => $cooperatingAgency,
    //         'sites'              => $sites,
    //         'files'              => $files,
    //         'estimated_budgetary'=> ['rows' => $budgetRows],
    //     ];

       
    //     // Council API token
    //     $api   = $this->tokens->getEntryByCode($data['council']);
    //     if (!$api) {
    //         return response()->json(['message' => 'Unknown or disabled council'], 422);
    //     }

    //     $token = $this->tokens->getAccessToken($api);

    //     DB::table('utxvj_pm_submissions_conceptproposal')
    //         ->where('concept_id', $data['concept_id'])
    //         ->update(['current_status' => 40]);
        
    //     $currentStatus = $proposal->current_status ?? null;

    //     $transitionId = DB::table('utxvj_z_ajtechs_transitions')
    //         ->where('connected_status_id', $currentStatus)
    //         ->where('outgoing_status_id', 40)
    //         ->value('transition_id');

    //     DB::table('utxvj_pm_submission_statuses')->insert([
    //         'submission_id'   => null, // concept proposals don’t always have submission_id
    //         'concept_id'      => $proposal->concept_id,
    //         'status_id'       => 40, // Forwarded to Council
    //         'remarks'              => $data['remarks'] ?? "Forwarded to {$data['council']}", //  use submitted remarks or fallback
    //         'evaluation_level'=> 0,
    //         'user_id'         => Auth::id(),
    //         'agency_status_id'         => 0,
    //         'agency_status_name'         => "",
    //         'agency_status_type'         => 0,
    //         'agency_created_by'         => 0,
    //         'is_closed'         => 0,
    //         'is_council_notified'         => 0,
    //         'transition_id'        => $transitionId,
    //         'date_modified'    => Carbon::now(),
    //         'date_created'    => Carbon::now(),
    //         'date_actual'     => Carbon::now(),
    //     ]);

    //     $this->notifyForwardedToCouncil($proposal->concept_id, $data['council']);


    //     if ($req->boolean('debug')) {
    //         return response()->json([
    //             'debug'   => true,
    //             'message' => 'Debugging council forward — nothing sent.',
    //             'payload' => $payload,
    //         ]);
    //     }

    //     return response()->json([
    //         'ok'      => true,
    //         'message' => "Forwarded successfully (simulated).",
    //         'payload' => $payload,
    //     ]);
    // }


    public function store(Request $req)
    {
        $data = $req->validate([
            'council'    => 'required|string|in:NRCP,PCAARRD,PCIEERD,PCHRD',
            'concept_id' => 'required|integer',
            'remarks'    => 'nullable|string',
            'debug'      => 'nullable|boolean',
        ]);

        $proposal = DB::table('utxvj_pm_submissions_conceptproposal')
            ->where('concept_id', $data['concept_id'])
            ->first();

        if (!$proposal) {
            return response()->json(['message' => 'Proposal not found'], 404);
        }

        // Fetch User Info
        $user = User::find($proposal->user_id);
        $userInfo = $user ? [
            'name'  => trim(($user->name ?? '')
                ?: trim(($user->userData->first_name ?? '') . ' ' . ($user->userData->last_name ?? ''))),
            'email' => $user->email,
        ] : null;

        // === ENUM maps (same as before) ===
        $proposalTypeMap   = [1=>'R&D Program',2=>'R&D Project',3=>'Non R&D Program',4=>'Non R&D Project',5=>'Start-up R&D Program',6=>'Start-up Non R&D Program',7=>'Technicom'];
        $classificationMap = [1=>'New Proposal',2=>'Resubmitted Proposal',3=>'Directed Proposal'];
        $programTypeMap    = [1=>'Basic',2=>'Applied'];
        $programAreaMap    = [1=>'Agriculture',2=>'Health',3=>'Industry, Energy and Emerging Technology',4=>'Disaster Risk Reduction and Climate Change Adaptation'];

        // Call Proposal
        $call = CallProposals::find($proposal->call_proposal_id);

        // DOST Pillars
        $pillars = DostPillars::whereIn('pillars_id', explode(',', $proposal->pillars_id ?? ''))
            ->get(['pillars_id', 'title'])
            ->map(fn($p) => ['pillars_id' => $p->pillars_id, 'pillars_title' => $p->title]);

        // Priority Areas
        $pareas = PriorityAreas::whereIn('pareas_id', explode(',', $proposal->pareas_id ?? ''))
            ->get(['pareas_id', 'title'])
            ->map(fn($a) => ['pareas_id' => $a->pareas_id, 'pareas_title' => $a->title]);

        // Cooperating Agency
        $agency = Agencies::find($proposal->cooperating_agency_id);
        $cooperatingAgency = $agency ? [[
            'agency_id' => $agency->agency_id,
            'name'      => $agency->title,
            'acronym'   => $agency->acronym,
        ]] : [];

        // Implementation Sites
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

        // Files
        $files = DB::table('utxvj_pm_submissions_concept_files')
            ->where('concept_id', $proposal->concept_id)
            ->get()
            ->map(fn($f) => [
                'id'          => $f->concept_file_id,
                'title'       => $f->title,
                'type'        => $f->type,
                'uploaded_at' => $f->date_uploaded,
            ]);

        // Budget
        $budgetRows = DB::table('utxvj_pm_submissions_estimatedbudgetary')
            ->where('concept_id', $proposal->concept_id)
            ->get(['concept_lib', 'lib_id', 'eb_amount', 'created_at'])
            ->map(fn($b) => [
                'concept_lib' => $b->concept_lib,
                'amount'      => (float)$b->eb_amount,
                'created'     => $b->created_at,
            ]);

        // Build Payload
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
                'user'                    => $userInfo,
                'proposal_type'           => $proposalTypeMap[$proposal->proposal_type] ?? $proposal->proposal_type,
                'proposal_classification' => $classificationMap[$proposal->proposal_classification] ?? $proposal->proposal_classification,
                'program_type'            => $programTypeMap[$proposal->program_id] ?? $proposal->program_id,
                'program_area'            => $programAreaMap[$proposal->program_type] ?? $proposal->program_type,
            ],
            'call_proposal'       => $call ? ['call_id' => $call->call_proposal_id, 'call_name' => $call->title] : null,
            'dostpillars'         => $pillars,
            'priority_areas'      => $pareas,
            'cooperating_agency'  => $cooperatingAgency,
            'sites'               => $sites,
            'files'               => $files,
            'estimated_budgetary' => ['rows' => $budgetRows],
        ];

        // === TOKEN ===
        try {
            $token = $this->getPassportTokenInternal(); // << use this
        } catch (\Throwable $e) {
            return response()->json([
                'ok'      => false,
                'message' => 'Failed to obtain OAuth token.',
                'error'   => $e->getMessage(),
            ], 500);
        }


        // If debug, show payload & a masked token and EXIT early (no DB writes)
        if ($req->boolean('debug')) {
            return response()->json([
                'debug'        => true,
                'message'      => 'Debugging council forward — nothing sent.',
                'token_sample' => substr($token, 0, 20) . '…',
                'payload'      => $payload,
            ]);
        }

        // === Side-effects only below (non-debug) ===

        // If you still need the council DB row (kept from your original):
        $api = $this->tokens->getEntryByCode($data['council']);
        if (!$api) {
            return response()->json(['message' => 'Unknown or disabled council'], 422);
        }

        // Example future call to a council endpoint with the token:
        // Http::withToken($token)->post(rtrim($api->uri, '/') . '/your/endpoint', $payload)->throw();

        DB::table('utxvj_pm_submissions_conceptproposal')
            ->where('concept_id', $data['concept_id'])
            ->update(['current_status' => 40]);

        $currentStatus = $proposal->current_status ?? null;

        $transitionId = DB::table('utxvj_z_ajtechs_transitions')
            ->where('connected_status_id', $currentStatus)
            ->where('outgoing_status_id', 40)
            ->value('transition_id');

        DB::table('utxvj_pm_submission_statuses')->insert([
            'submission_id'        => null,
            'concept_id'           => $proposal->concept_id,
            'status_id'            => 40,
            'remarks'              => $data['remarks'] ?? "Forwarded to {$data['council']}",
            'evaluation_level'     => 0,
            'user_id'              => Auth::id(),
            'agency_status_id'     => 0,
            'agency_status_name'   => '',
            'agency_status_type'   => 0,
            'agency_created_by'    => 0,
            'is_closed'            => 0,
            'is_council_notified'  => 0,
            'transition_id'        => $transitionId,
            'date_modified'        => Carbon::now(),
            'date_created'         => Carbon::now(),
            'date_actual'          => Carbon::now(),
        ]);

        $this->notifyForwardedToCouncil($proposal->concept_id, $data['council']);

        return response()->json([
            'ok'      => true,
            'message' => 'Forwarded successfully (simulated).',
            'payload' => $payload,
        ]);
    }


    


    protected function getPassportTokenInternal(): string
    {
        $form = [
            'grant_type'    => 'client_credentials',
            'client_id'     => config('services.passport.client_id'),
            'client_secret' => config('services.passport.client_secret'),
            'scope'         => config('services.passport.scope', 'dpmis:read dpmis:write'),
        ];

        // Build an INTERNAL request to /oauth/token (no network)
        $symReq = SymfonyRequest::create(
            '/oauth/token',
            'POST',
            $form,
            [], // cookies
            [], // files
            ['HTTP_ACCEPT' => 'application/json', 'CONTENT_TYPE' => 'application/x-www-form-urlencoded']
        );

        /** @var \Illuminate\Contracts\Http\Kernel $kernel */
        $kernel   = app()->make(\Illuminate\Contracts\Http\Kernel::class);
        $illReq   = HttpRequest::createFromBase($symReq);
        $response = $kernel->handle($illReq);

        $status = $response->getStatusCode();
        $body   = $response->getContent();

        // Always terminate for sub-requests too
        $kernel->terminate($illReq, $response);

        if ($status < 200 || $status >= 300) {
            throw new \RuntimeException("OAuth token request failed: HTTP {$status} " . substr($body ?? '', 0, 300));
        }

        $json  = json_decode($body ?? '{}', true);
        $token = $json['access_token'] ?? null;
        if (!$token) {
            throw new \RuntimeException('OAuth token response missing access_token.');
    }

    return $token;
    }
    protected function notifyForwardedToCouncil($conceptId, $councilName)
    {
        $concept = ConceptProposal::with('user.userData')->findOrFail($conceptId);

        $proposalCode    = $concept->proposal_code ?? 'Concept-' . $concept->concept_id;
        $userData        = $concept->user->userData ?? null;
        $proponentEmail  = $concept->user->email ?? null;

        // Default values
        $salutation = $userData?->title?->title ?? 'Mr./Ms.';  // if you have title relation loaded, otherwise hardcode logic
        $fullName = $userData 
            ? trim("{$userData->first_name} {$userData->middle_name} {$userData->last_name} {$userData->suffix_name}")
            : $concept->user->name ?? 'Proponent';

        $params = [
            '{$salutation}'    => $salutation,
            '{$name}'          => $fullName,
            '{$proposal_code}' => $proposalCode,
            '{$title}'         => $concept->public_title,
            '{$council}'       => $councilName,
        ];

        // Load email template
        $template = DB::table('utxvj_pm_emails')->where('email_key', 'Concept_Forwarded')->first();

        if ($template && $proponentEmail) {
            $subject = str_replace(array_keys($params), array_values($params), $template->subject);
            $body    = str_replace(array_keys($params), array_values($params), $template->body);

            // --- Send Email ---
            Mail::send([], [], function ($message) use ($proponentEmail, $subject, $body) {
                $message->to($proponentEmail)
                        ->subject($subject)
                        ->html($body);
            });

            // --- Save to messages ---
            DB::table('utxvj_pm_messages')->insert([
                'sender_id'    => $concept->user_id,
                'from'         => config('mail.from.address', 'noreply@dpmis.dost.gov.ph'),
                'to'           => $proponentEmail,
                'subject'      => $subject,
                'body'         => $body,
                'date_created' => now(),
                'date_modefied'=> now(),
                'status'       => 0
            ]);

            DB::table('utxvj_pm_submission_messages')->insert([
                'email_id'         => $template->email_id,
                'concept_id'       => $concept->concept_id,
                'submission_id'    => null,
                'sender_role_id'   => 0,
                'receiver_role_id' => $template->to_role ?? 2, // proponent
                'status'           => 0,
                'created_at'       => now(),
                'updated_at'       => now(),
            ]);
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
        return Inertia::render('User/SubmissionDetails', [
            'submission' => $submission,
            'availableActions' => $availableActions,
        ]);
    }
}


