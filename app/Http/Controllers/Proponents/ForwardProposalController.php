<?php

// app/Http/Controllers/ForwardProposalController.php
namespace App\Http\Controllers\Proponents;

use App\Http\Controllers\Controller;
use App\Models\CallProposals;
use App\Models\ConceptProposal;
use App\Models\Libraries\Agencies;
use App\Models\Libraries\DostPillars;
use App\Models\Libraries\PriorityAreas;
use App\Models\Statuses;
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
use App\Http\Controllers\Proponents\ConceptSubmissionsController;
use Illuminate\Support\Str;


class ForwardProposalController extends Controller
{
     public function __construct(
        private CouncilForwarder $forwarder,
        private APITokenService $tokens   // <-- now available as $this->tokens
    ) {}
    //limitatiomn in error
    // public function store(Request $req)
    // {
    //     $data = $req->validate([
    //         'council'        => 'required|string|in:NRCP,PCAARRD,PCIEERD,PCHRD,TAPI',
    //         'concept_id'     => 'nullable|integer',
    //         'concept_ids'    => 'nullable|array',
    //         'concept_ids.*'  => 'integer',
    //         'remarks'        => 'nullable|string',
    //         'debug'          => 'nullable|boolean',
    //     ]);

    //     // ✅ Create request ID early so EVERYTHING is correlated (token + payload + send + response)
    //     $requestId = (string) Str::uuid();

    //     $conceptIds = [];
    //     if (!empty($data['concept_id'])) {
    //         $conceptIds = [$data['concept_id']];
    //     } elseif (!empty($data['concept_ids'])) {
    //         $conceptIds = $data['concept_ids'];
    //     }

    //     if (empty($conceptIds)) {
    //         return response()->json([
    //             'ok'         => false,
    //             'request_id' => $requestId,
    //             'message'    => 'The concept id field is required.',
    //             'errors'     => ['concept_id' => ['The concept id field is required.']],
    //         ], 422);
    //     }

    //     $programIds = $conceptIds;

    //     $componentConceptIds = DB::table('utxvj_pm_submissions_conceptproposal')
    //         ->whereIn(DB::raw("TRIM(CAST(reference_id AS CHAR))"), array_map('strval', $programIds))
    //         ->whereNotNull('reference_id')
    //         ->pluck('concept_id')
    //         ->toArray();

    //     $allConceptIds = !empty($componentConceptIds)
    //         ? array_values(array_unique(array_merge($programIds, $componentConceptIds)))
    //         : $programIds;

    //     $rawPayloads = [];

    //     $api = $this->tokens->getEntryByCode($data['council']);
    //     if (!$api) {
    //         return response()->json([
    //             'ok'         => false,
    //             'request_id' => $requestId,
    //             'message'    => 'Unknown or disabled council',
    //         ], 422);
    //     }

    //     // ✅ Token request
    //     $token = $this->tokens->getAccessToken($api);

    //     // ✅ Safe token/client logging (DO NOT log full token)
    //     Log::info('Council token acquired', [
    //         'request_id'   => $requestId,
    //         'council'      => $data['council'],
    //         'api_uri'      => $api->uri ?? null,
    //         'client_id'    => $api->client_id ?? null,
    //         'username'     => $api->username ?? null,
    //         'token_prefix' => is_string($token) ? substr($token, 0, 12) : null,
    //         'token_suffix' => is_string($token) ? substr($token, -6) : null,
    //         'token_len'    => is_string($token) ? strlen($token) : null,
    //     ]);

    //     $endpointPath = $api->endpoint_concept ?: 'v1/concept';
    //     $baseUri      = rtrim($api->uri, '/');
    //     $endpointUrl  = $baseUri . '/' . ltrim($endpointPath, '/');

    //     $isDebug = $req->boolean('debug');

    //     foreach ($allConceptIds as $conceptId) {

    //         $proposal = DB::table('utxvj_pm_submissions_conceptproposal')
    //             ->where('concept_id', $conceptId)
    //             ->first();

    //         if (!$proposal) continue;

    //         $user = User::with([
    //             'userData.institution',   // for Organization
    //             'userProjects.fundingAgency',
    //             'userProjects.proponentRole',
    //         ])->find($proposal->user_id);

    //         $userData = $user?->userData;
    //         // $userInfo = $user ? [
    //         //     'name'  => trim(($user->name ?? '')
    //         //         ?: trim(($userData->first_name ?? '') . ' ' . ($userData->last_name ?? ''))),
    //         //     'email' => $user->email,
    //         // ] : null;

    //         // 1) Name / 2) Position / 3) Organization / 4) Department/Division / 5) Contact Details
    //         $projectLeader = $user ? [
    //             'name' => trim(
    //                 ($user->name ?? '')
    //                 ?: trim(($userData->first_name ?? '') . ' ' . ($userData->last_name ?? ''))
    //             ),

    //             // "Position" (you can swap this to whatever field you really use)
    //             'position' => $userData?->designation ?? null,


    //             // "Organization"
    //             'organization' => $userData?->institution?->title
    //                 ?? $userData->institution_other
    //                 ?? null,

    //             // "Department / Division" (you can also use $userData->department if you have it)
    //             'department_division' => $proposal->user_department ?? null,

    //             'contact_details' => [
    //                 'telephone' => $userData->landline ?? null,
    //                 'mobile'    => $userData->mobile ?? null,
    //                 'email'     => $user->email ?? null,
    //             ],
    //         ] : null;

    //         // 6) Other Ongoing Projects Being Handled by the Project Leader
    //         $statusMap = [
    //             17 => 'Ongoing',
    //             22 => 'Completed',
    //         ];

    //         $ongoingProjects = $user
    //         ? $user->userProjects
    //             ->filter(fn($p) => (int) trim((string)($p->project_status ?? '')) === 17)
    //             ->values()
    //             ->map(fn($p) => [
    //                 'title' => $p->title,

    //                 // keep what council needs (string)
    //                 'funding_agency' => $p->fundingAgency?->title ?? $p->other_funding_agency ?? null,
    //                 'involvement'    => $p->proponentRole?->title ?? null,

    //                 // translate status to string
    //                 'status'        => (int) trim((string)($p->project_status ?? '')),
    //                 'status_label'  => $statusMap[(int) trim((string)($p->project_status ?? ''))] ?? 'Unknown',
    //             ])
    //             ->all()
    //         : [];



    //         $programTypeMap = [1 => 'Basic', 2 => 'Applied'];
    //         $programAreaMap = [
    //             1 => 'Agriculture',
    //             2 => 'Health',
    //             3 => 'Industry, Energy and Emerging Technology',
    //             4 => 'Disaster Risk Reduction and Climate Change Adaptation'
    //         ];
    //         $typeOfProjectMap = [
    //             1 => 'Research and Development',
    //             2 => 'R&D Results Utilization',
    //             3 => 'Innovative Human Resource Development',
    //             4 => 'Provision of Quality S&T Service'
    //         ];

    //         $call = CallProposals::find($proposal->call_proposal_id);

    //         $pillars = DostPillars::whereIn(
    //             'pillars_id', explode(',', $proposal->pillars_id ?? '')
    //         )->get(['pillars_id', 'title'])
    //         ->map(fn($p) => [
    //             'pillars_id'    => $p->pillars_id,
    //             'pillars_title' => $p->title
    //         ]);

    //         $pareas = PriorityAreas::whereIn(
    //             'pareas_id', explode(',', $proposal->pareas_id ?? '')
    //         )->get(['pareas_id', 'title'])
    //         ->map(fn($a) => [
    //             'pareas_id'    => $a->pareas_id,
    //             'pareas_title' => $a->title
    //         ]);

    //         $agency = Agencies::find($proposal->cooperating_agency_id);
    //         $cooperatingAgency = $agency ? [[
    //             'agency_id' => $agency->agency_id,
    //             'name'      => $agency->title,
    //             'acronym'   => $agency->acronym,
    //         ]] : [];

    //         $sites = DB::table('utxvj_pm_submission_implementation_sites as s')
    //             ->leftJoin('utxvj_pm_countries as c', 's.country_id', '=', 'c.country_id')
    //             ->leftJoin('utxvj_pm_regions as r', 's.region_id', '=', 'r.region_id')
    //             ->leftJoin('utxvj_pm_provinces as p', 's.province_id', '=', 'p.province_id')
    //             ->leftJoin('utxvj_pm_municipalities as m', 's.municipality_id', '=', 'm.municipality_id')
    //             ->leftJoin('utxvj_pm_barangays as b', 's.barangay_id', '=', 'b.barangay_id')
    //             ->where('s.concept_id', $proposal->concept_id)
    //             ->get([
    //                 's.site_id',
    //                 's.site as implementation_sites',
    //                 's.municipality_id', 'm.title as municipality',
    //                 's.province_id', 'p.title as province',
    //                 's.region_id', 'r.title as region',
    //                 's.barangay_id', 'b.title as barangay',
    //                 's.foreign_barangay',
    //                 's.foreign_municipality',
    //                 's.foreign_district',
    //                 's.foreign_province',
    //                 's.foreign_region',
    //                 's.country_id', 'c.title as country',
    //             ]);

    //         $budgetRows = DB::table('utxvj_pm_submissions_estimatedbudgetary')
    //             ->where('concept_id', $proposal->concept_id)
    //             ->orderBy('year_no', 'asc')
    //             ->get(['concept_lib', 'year_no', 'eb_amount', 'created_at'])
    //             ->map(fn($b) => [
    //                 'concept_lib' => (int) $b->concept_lib,
    //                 'year'        => (int) $b->year_no,
    //                 'amount'      => (float) $b->eb_amount,
    //                 'created'     => $b->created_at,
    //             ]);

    //         $rawPayloads[] = [
    //             'concept' => [
    //                 'concept_id'              => $proposal->concept_id,
    //                 'reference_id'            => $proposal->reference_id,
    //                 'proposal_code'           => $proposal->proposal_code,
    //                 'public_title'            => $proposal->public_title,
    //                 'descriptive_summary'     => $proposal->descriptive_summary,
    //                 'overall_summary'         => $proposal->overall_summary,
    //                 'principal_research'      => $proposal->prqa_byProgram,
    //                 'date_submitted'          => $proposal->date_submitted,
    //                 'start_date'              => $proposal->target_start_date,
    //                 'end_date'                => $proposal->target_completion_date,
    //                 'created_at'              => $proposal->created_at,
    //                 'updated_at'              => $proposal->updated_at,
    //                 // 'user'           => $userInfo,        // keep if councils already expect it
    //                 'project_leader' => $projectLeader,   // ✅ add this
    //                 'other_ongoing_projects' => $ongoingProjects, // ✅ add this
    //                 'proposal_type'           => (int) $proposal->proposal_type,
    //                 'proposal_classification' => (int) $proposal->proposal_classification,
    //                 'program_type'            => $programTypeMap[$proposal->program_id] ?? $proposal->program_id,
    //                 'program_area'            => $programAreaMap[$proposal->program_type] ?? $proposal->program_type,
    //                 'type_of_project'         => $typeOfProjectMap[$proposal->type_of_project] ?? $proposal->type_of_project,
    //             ],
    //             'call_proposal'       => $call ? [
    //                 'call_id'   => $call->call_proposal_id,
    //                 'call_name' => $call->title
    //             ] : null,
    //             'dostpillars'         => $pillars,
    //             'priority_areas'      => $pareas,
    //             'cooperating_agency'  => $cooperatingAgency,
    //             'sites'               => $sites,
    //             'estimated_budgetary' => ['rows' => $budgetRows],
    //         ];
    //     }

    //     if (empty($rawPayloads)) {
    //         return response()->json([
    //             'ok'         => false,
    //             'request_id' => $requestId,
    //             'message'    => 'No concept payload built.',
    //         ], 422);
    //     }

    //     // ==========================================================
    //     // ✅ PAYLOAD WRAPPING RULES (as requested)
    //     // - Non-program single => { project: ... }
    //     // - Program => { program: ..., components: [...] } ALWAYS
    //     // - Multi non-program => { projects: [...] }
    //     // ==========================================================

    // // ✅ Build combined payload ONLY if we actually have a PROGRAM (proposal_type 1,3,5)
    // $programPayload = collect($rawPayloads)->first(function ($p) {
    //     $type = (int) data_get($p, 'concept.proposal_type');
    //     $ref  = data_get($p, 'concept.reference_id');

    //     // program must be: proposal_type is a PROGRAM type AND reference_id empty
    //     return in_array($type, [1, 3, 5], true) && empty($ref);
    // });

    // $payloadToSend = null;
    // $mode = '';

    // if ($programPayload) {
    //     $programConceptId = (int) data_get($programPayload, 'concept.concept_id');

    //     $components = collect($rawPayloads)
    //         ->filter(function ($p) use ($programConceptId) {
    //             return (int) data_get($p, 'concept.reference_id') === $programConceptId;
    //         })
    //         ->values()
    //         ->all();

    //     // ✅ Program always wrapped with components (can be empty)
    //     $payloadToSend = [
    //         'program'    => $programPayload,
    //         'components' => $components,
    //     ];
    //     $mode = 'program+components';

    // } else {
    //     // ✅ No program found => treat as project(s)
    //     if (count($rawPayloads) === 1) {
    //         $payloadToSend = [
    //             'project' => $rawPayloads[0],
    //         ];
    //         $mode = 'project';
    //     } else {
    //         $payloadToSend = [
    //             'projects' => $rawPayloads,
    //         ];
    //         $mode = 'projects';
    //     }
    // }

    //     if ($isDebug) {
    //         return response()->json([
    //             'debug'      => true,
    //             'request_id' => $requestId,
    //             'endpoint'   => $endpointUrl,
    //             'mode'       => $mode,
    //             'payload_sent' => $payloadToSend,
    //         ], 200, [], JSON_PRETTY_PRINT);
    //     }

    //     // ✅ payload snapshot log (can be large)
    //     Log::info('Council payload prepared', [
    //         'request_id'       => $requestId,
    //         'url'              => $endpointUrl,
    //         'mode'             => $mode,
    //         'program_concept_id' => data_get($payloadToSend, 'program.concept.concept_id'),
    //         'project_concept_id' => data_get($payloadToSend, 'project.concept.concept_id'),
    //         'projects_count'     => isset($payloadToSend['projects']) ? count($payloadToSend['projects']) : 0,
    //         'components_count'   => isset($payloadToSend['components']) ? count($payloadToSend['components']) : 0,
    //         'payload_json'       => json_encode($payloadToSend, JSON_UNESCAPED_UNICODE),
    //     ]);

    //     Log::info('Outgoing request', [
    //         'request_id' => $requestId,
    //         'url'        => $endpointUrl,
    //         'mode'       => $mode,
    //         'headers'    => [
    //             'accept'       => 'application/json',
    //             'content_type' => 'application/json',
    //             'auth_prefix'  => is_string($token) ? substr((string) $token, 0, 12) : null,
    //         ],
    //     ]);

    //     $response = Http::withToken($token)
    //         ->withHeaders([
    //             'X-Request-ID' => $requestId,
    //         ])
    //         ->acceptJson()
    //         ->contentType('application/json')
    //         ->post($endpointUrl, $payloadToSend);

    //    $rawBody = $response->body();

    //     Log::info('Council response', [
    //         'request_id' => $requestId,
    //         'url'        => $endpointUrl,
    //         'http'       => $response->status(),
    //         'body_length'=> strlen($rawBody),
    //     ]);

    //     if (!$response->successful()) {
    //         return response()->json([
    //             'ok'         => false,
    //             'request_id' => $requestId,
    //             'mode'       => $mode,
    //             'endpoint'   => $endpointUrl,
    //             'error'      => $response->body(),
    //         ], 500, [], JSON_PRETTY_PRINT);
    //     }
    //     try {
    //         foreach ($conceptIds as $conceptId) {
    //             $this->notifyForwardedToCouncil($conceptId, $data['council']);
    //         }
    //     } catch (\Throwable $e) {
    //         Log::error('notifyForwardedToCouncil failed', [
    //             'request_id' => $requestId,
    //             'concept_ids' => $conceptIds,
    //             'council' => $data['council'],
    //             'message' => $e->getMessage(),
    //         ]);
    //     }
    //     return response()->json([
    //         'ok'         => true,
    //         'request_id' => $requestId,
    //         'mode'       => $mode,
    //         'endpoint'   => $endpointUrl,
    //         'payload'    => $response->json(),
    //     ], $response->status(), [], JSON_PRETTY_PRINT);
    // }


    public function store(Request $req)
{
    $data = $req->validate([
        'council'        => 'required|string|in:NRCP,PCAARRD,PCIEERD,PCHRD,TAPI',
        'concept_id'     => 'nullable|integer',
        'concept_ids'    => 'nullable|array',
        'concept_ids.*'  => 'integer',
        'remarks'        => 'nullable|string',
        'debug'          => 'nullable|boolean',
    ]);

    $requestId = (string) Str::uuid();
    $jsonFlags = JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE;

    $payloadFile = null;
    $responseFile = null;

    $writeDebugFile = function (string $prefix, $content) use ($requestId, $jsonFlags) {
        $dir = storage_path('logs/council');

        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }

        $path = $dir . '/' . $prefix . '-' . $requestId . '.log';

        if (is_array($content) || is_object($content)) {
            $content = json_encode($content, $jsonFlags);
        }

        if (!is_string($content)) {
            $content = print_r($content, true);
        }

        file_put_contents($path, $content);

        return $path;
    };

    $sanitizeString = function ($value) {
        if ($value === null || !is_string($value)) {
            return $value;
        }

        // Remove invalid UTF-8 bytes when possible
        if (function_exists('iconv')) {
            $converted = @iconv('UTF-8', 'UTF-8//IGNORE', $value);
            if ($converted !== false) {
                $value = $converted;
            }
        }

        // Remove ASCII control chars except tab/newline/carriage return
        $value = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $value);

        return $value;
    };

    $sanitizeArrayRecursive = function (&$item) use ($sanitizeString) {
        if (is_string($item)) {
            $item = $sanitizeString($item);
        }
    };

    try {
        $conceptIds = [];

        if (!empty($data['concept_id'])) {
            $conceptIds = [(int) $data['concept_id']];
        } elseif (!empty($data['concept_ids'])) {
            $conceptIds = array_map('intval', $data['concept_ids']);
        }

        if (empty($conceptIds)) {
            return response()->json([
                'ok'         => false,
                'request_id' => $requestId,
                'message'    => 'The concept id field is required.',
                'errors'     => [
                    'concept_id' => ['The concept id field is required.'],
                ],
            ], 422, [], $jsonFlags);
        }

        $programIds = $conceptIds;

        $componentConceptIds = DB::table('utxvj_pm_submissions_conceptproposal')
            ->whereIn(DB::raw("TRIM(CAST(reference_id AS CHAR))"), array_map('strval', $programIds))
            ->whereNotNull('reference_id')
            ->pluck('concept_id')
            ->toArray();

        $allConceptIds = !empty($componentConceptIds)
            ? array_values(array_unique(array_merge($programIds, $componentConceptIds)))
            : $programIds;

        $rawPayloads = [];

        $api = $this->tokens->getEntryByCode($data['council']);
        if (!$api) {
            return response()->json([
                'ok'         => false,
                'request_id' => $requestId,
                'message'    => 'Unknown or disabled council',
            ], 422, [], $jsonFlags);
        }

        $token = $this->tokens->getAccessToken($api);

        Log::info('Council token acquired', [
            'request_id'   => $requestId,
            'council'      => $data['council'],
            'api_uri'      => $api->uri ?? null,
            'client_id'    => $api->client_id ?? null,
            'username'     => $api->username ?? null,
            'token_prefix' => is_string($token) ? substr($token, 0, 12) : null,
            'token_suffix' => is_string($token) ? substr($token, -6) : null,
            'token_len'    => is_string($token) ? strlen($token) : null,
        ]);

        $endpointPath = $api->endpoint_concept ?: 'v1/concept';
        $baseUri      = rtrim($api->uri, '/');
        $endpointUrl  = $baseUri . '/' . ltrim($endpointPath, '/');

        $isDebug = $req->boolean('debug');

        foreach ($allConceptIds as $conceptId) {
            $proposal = DB::table('utxvj_pm_submissions_conceptproposal')
                ->where('concept_id', $conceptId)
                ->first();

            if (!$proposal) {
                continue;
            }

            $user = User::with([
                'userData.institution',
                'userProjects.fundingAgency',
                'userProjects.proponentRole',
            ])->find($proposal->user_id);

            $userData = $user?->userData;

            $projectLeader = $user ? [
                'name' => trim(
                    ($user->name ?? '')
                    ?: trim(($userData->first_name ?? '') . ' ' . ($userData->last_name ?? ''))
                ),
                'position' => $userData?->designation ?? null,
                'organization' => $userData?->institution_id == 4386
                    ? ($userData->institution_other ?? null)
                    : ($userData?->institution?->title ?? null),
                'department_division' => $proposal->user_department ?? null,
                'contact_details' => [
                    'telephone' => $userData->landline ?? null,
                    'mobile'    => $userData->mobile ?? null,
                    'email'     => $user->email ?? null,
                ],
            ] : null;

            $statusMap = [
                17 => 'Ongoing',
                22 => 'Completed',
            ];

            $ongoingProjects = $user
                ? $user->userProjects
                    ->filter(fn($p) => (int) trim((string) ($p->project_status ?? '')) === 17)
                    ->values()
                    ->map(fn($p) => [
                        'title'         => $p->title,
                        'funding_agency'=> $p->fundingAgency?->title ?? $p->other_funding_agency ?? null,
                        'involvement'   => $p->proponentRole?->title ?? null,
                        'status'        => (int) trim((string) ($p->project_status ?? '')),
                        'status_label'  => $statusMap[(int) trim((string) ($p->project_status ?? ''))] ?? 'Unknown',
                    ])
                    ->all()
                : [];

            $programTypeMap = [
                1 => 'Basic',
                2 => 'Applied',
            ];

            $programAreaMap = [
                1 => 'Agriculture',
                2 => 'Health',
                3 => 'Industry, Energy and Emerging Technology',
                4 => 'Disaster Risk Reduction and Climate Change Adaptation',
            ];

            $typeOfProjectMap = [
                1 => 'Research and Development',
                2 => 'R&D Results Utilization',
                3 => 'Innovative Human Resource Development',
                4 => 'Provision of Quality S&T Service',
            ];

            $call = CallProposals::find($proposal->call_proposal_id);

            $pillarIds = collect(explode(',', (string) ($proposal->pillars_id ?? '')))
                ->map(fn($x) => trim($x))
                ->filter()
                ->values()
                ->all();

            $pareaIds = collect(explode(',', (string) ($proposal->pareas_id ?? '')))
                ->map(fn($x) => trim($x))
                ->filter()
                ->values()
                ->all();

            $pillars = !empty($pillarIds)
                ? DostPillars::whereIn('pillars_id', $pillarIds)
                    ->get(['pillars_id', 'title'])
                    ->map(fn($p) => [
                        'pillars_id'    => $p->pillars_id,
                        'pillars_title' => $p->title,
                    ])
                    ->values()
                    ->all()
                : [];

            $pareas = !empty($pareaIds)
                ? PriorityAreas::whereIn('pareas_id', $pareaIds)
                    ->get(['pareas_id', 'title'])
                    ->map(fn($a) => [
                        'pareas_id'    => $a->pareas_id,
                        'pareas_title' => $a->title,
                    ])
                    ->values()
                    ->all()
                : [];

            $agency = Agencies::find($proposal->cooperating_agency_id);
            $cooperatingAgency = $agency ? [[
                'agency_id' => $agency->agency_id,
                'name'      => $agency->title,
                'acronym'   => $agency->acronym,
            ]] : [];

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
                    's.foreign_barangay',
                    's.foreign_municipality',
                    's.foreign_district',
                    's.foreign_province',
                    's.foreign_region',
                    's.country_id', 'c.title as country',
                ])
                ->map(fn($site) => (array) $site)
                ->values()
                ->all();

            $budgetRows = DB::table('utxvj_pm_submissions_estimatedbudgetary')
                ->where('concept_id', $proposal->concept_id)
                ->orderBy('year_no', 'asc')
                ->get(['concept_lib', 'year_no', 'eb_amount', 'created_at'])
                ->map(fn($b) => [
                    'concept_lib' => (int) $b->concept_lib,
                    'year'        => (int) $b->year_no,
                    'amount'      => (float) $b->eb_amount,
                    'created'     => $b->created_at,
                ])
                ->values()
                ->all();

            $conceptPayload = [
                'concept_id'              => $proposal->concept_id,
                'reference_id'            => $proposal->reference_id,
                'proposal_code'           => $proposal->proposal_code,
                'public_title'            => $sanitizeString($proposal->public_title),
                'descriptive_summary'     => $sanitizeString($proposal->descriptive_summary),
                'overall_summary'         => $sanitizeString($proposal->overall_summary),
                'principal_research'      => $sanitizeString($proposal->prqa_byProgram),
                'date_submitted'          => $proposal->date_submitted,
                'start_date'              => $proposal->target_start_date,
                'end_date'                => $proposal->target_completion_date,
                'created_at'              => $proposal->created_at,
                'updated_at'              => $proposal->updated_at,
                'project_leader'          => $projectLeader,
                'other_ongoing_projects'  => $ongoingProjects,
                'proposal_type'           => (int) $proposal->proposal_type,
                'proposal_classification' => (int) $proposal->proposal_classification,
                'program_type'            => $programTypeMap[$proposal->program_id] ?? $proposal->program_id,
                'program_area'            => $programAreaMap[$proposal->program_type] ?? $proposal->program_type,
                'type_of_project'         => $typeOfProjectMap[$proposal->type_of_project] ?? $proposal->type_of_project,
            ];

            $singlePayload = [
                'concept' => $conceptPayload,
                'call_proposal' => $call ? [
                    'call_id'   => $call->call_proposal_id,
                    'call_name' => $sanitizeString($call->title),
                ] : null,
                'dostpillars'         => $pillars,
                'priority_areas'      => $pareas,
                'cooperating_agency'  => $cooperatingAgency,
                'sites'               => $sites,
                'estimated_budgetary' => [
                    'rows' => $budgetRows,
                ],
            ];

            array_walk_recursive($singlePayload, $sanitizeArrayRecursive);

            $rawPayloads[] = $singlePayload;
        }

        if (empty($rawPayloads)) {
            return response()->json([
                'ok'         => false,
                'request_id' => $requestId,
                'message'    => 'No concept payload built.',
            ], 422, [], $jsonFlags);
        }

        $programPayload = collect($rawPayloads)->first(function ($p) {
            $type = (int) data_get($p, 'concept.proposal_type');
            $ref  = data_get($p, 'concept.reference_id');

            return in_array($type, [1, 3, 5], true) && empty($ref);
        });

        $payloadToSend = null;
        $mode = '';

        if ($programPayload) {
            $programConceptId = (int) data_get($programPayload, 'concept.concept_id');

            $components = collect($rawPayloads)
                ->filter(function ($p) use ($programConceptId) {
                    return (int) data_get($p, 'concept.reference_id') === $programConceptId;
                })
                ->values()
                ->all();

            $payloadToSend = [
                'program'    => $programPayload,
                'components' => $components,
            ];
            $mode = 'program+components';
        } else {
            if (count($rawPayloads) === 1) {
                $payloadToSend = [
                    'project' => $rawPayloads[0],
                ];
                $mode = 'project';
            } else {
                $payloadToSend = [
                    'projects' => $rawPayloads,
                ];
                $mode = 'projects';
            }
        }

        $payloadFile = $writeDebugFile('payload', $payloadToSend);

        if ($isDebug) {
            return response()->json([
                'debug'        => true,
                'request_id'   => $requestId,
                'endpoint'     => $endpointUrl,
                'mode'         => $mode,
                'payload_file' => $payloadFile,
                'payload_sent' => $payloadToSend,
            ], 200, [], $jsonFlags);
        }

        Log::info('Council payload prepared', [
            'request_id'         => $requestId,
            'url'                => $endpointUrl,
            'mode'               => $mode,
            'program_concept_id' => data_get($payloadToSend, 'program.concept.concept_id'),
            'project_concept_id' => data_get($payloadToSend, 'project.concept.concept_id'),
            'projects_count'     => isset($payloadToSend['projects']) ? count($payloadToSend['projects']) : 0,
            'components_count'   => isset($payloadToSend['components']) ? count($payloadToSend['components']) : 0,
            'payload_file'       => $payloadFile,
        ]);

        Log::info('Outgoing request', [
            'request_id' => $requestId,
            'url'        => $endpointUrl,
            'mode'       => $mode,
            'headers'    => [
                'accept'       => 'application/json',
                'content_type' => 'application/json',
                'auth_prefix'  => is_string($token) ? substr((string) $token, 0, 12) : null,
            ],
        ]);

        $response = Http::withToken($token)
            ->withHeaders([
                'X-Request-ID' => $requestId,
            ])
            ->acceptJson()
            ->contentType('application/json')
            ->timeout(120)
            ->post($endpointUrl, $payloadToSend);

        $rawBody = $response->body();
        $decodedBody = json_decode($rawBody, true);
        $nestedError = null;

        if (is_array($decodedBody) && isset($decodedBody['error']) && is_string($decodedBody['error'])) {
            $decodedNestedError = json_decode($decodedBody['error'], true);
            $nestedError = json_last_error() === JSON_ERROR_NONE
                ? $decodedNestedError
                : ['raw' => $decodedBody['error']];
        }

        $responseFile = $writeDebugFile('response', $rawBody);

        Log::info('Council response summary', [
            'request_id'   => $requestId,
            'url'          => $endpointUrl,
            'http'         => $response->status(),
            'body_length'  => strlen($rawBody),
            'response_file'=> $responseFile,
        ]);

        if (!$response->successful()) {
            Log::error('Council upstream failure', [
                'request_id'    => $requestId,
                'url'           => $endpointUrl,
                'http'          => $response->status(),
                'payload_file'  => $payloadFile,
                'response_file' => $responseFile,
                'message'       => data_get($nestedError, 'message')
                    ?? data_get($decodedBody, 'message')
                    ?? 'No upstream message provided',
                'line'          => data_get($nestedError, 'trace.0.line')
                    ?? data_get($decodedBody, 'trace.0.line'),
                'file'          => data_get($nestedError, 'trace.0.file')
                    ?? data_get($decodedBody, 'trace.0.file'),
                'decoded_body'  => $decodedBody,
                'nested_error'  => $nestedError,
            ]);

            return response()->json([
                'ok'              => false,
                'request_id'      => $requestId,
                'mode'            => $mode,
                'endpoint'        => $endpointUrl,
                'upstream_status' => $response->status(),
                'payload_file'    => $payloadFile,
                'response_file'   => $responseFile,
                'error'           => $nestedError ?? $decodedBody ?? ['raw' => $rawBody],
            ], $response->status(), [], $jsonFlags);
        }

        $responsePayload = $response->json();

        if ($responsePayload === null && $rawBody !== '') {
            $responsePayload = ['raw' => $rawBody];
        }

        try {
            foreach ($conceptIds as $conceptId) {
                $this->notifyForwardedToCouncil($conceptId, $data['council']);
            }
        } catch (\Throwable $e) {
            Log::error('notifyForwardedToCouncil failed', [
                'request_id' => $requestId,
                'concept_ids'=> $conceptIds,
                'council'    => $data['council'],
                'message'    => $e->getMessage(),
                'file'       => $e->getFile(),
                'line'       => $e->getLine(),
            ]);
        }

        return response()->json([
            'ok'           => true,
            'request_id'   => $requestId,
            'mode'         => $mode,
            'endpoint'     => $endpointUrl,
            'payload_file' => $payloadFile,
            'response_file'=> $responseFile,
            'payload'      => $responsePayload,
        ], $response->status(), [], $jsonFlags);

    } catch (\Throwable $e) {
        Log::error('Council store failed unexpectedly', [
            'request_id'    => $requestId,
            'message'       => $e->getMessage(),
            'file'          => $e->getFile(),
            'line'          => $e->getLine(),
            'payload_file'  => $payloadFile,
            'response_file' => $responseFile,
            'trace'         => $e->getTraceAsString(),
        ]);

        return response()->json([
            'ok'            => false,
            'request_id'    => $requestId,
            'message'       => $e->getMessage(),
            'file'          => $e->getFile(),
            'line'          => $e->getLine(),
            'payload_file'  => $payloadFile,
            'response_file' => $responseFile,
        ], 500, [], $jsonFlags);
    }
}


    protected function notifyForwardedToCouncil($conceptId, $councilName)
    {
        $concept = ConceptProposal::with('user.userData.title')->findOrFail($conceptId);

        $proposalCode   = $concept->proposal_code ?? 'Concept-' . $concept->concept_id;
        $userData       = $concept->user->userData ?? null;
        $proponentEmail = $concept->user->email ?? null;

        // get council email from api table
        $api = API::where('enabled', 1)
            ->where(function ($q) use ($councilName) {
                $q->where('title', 'like', '%' . $councilName . '%');
            })
            ->first();

        $councilEmail = $api->email ?? null;

        $councilCc = [];
        if (!empty($api?->email_cc)) {
            $councilCc = array_filter(array_map('trim', explode(',', $api->email_cc)));
        }

        // Default values
        $salutation = $userData?->title?->title ?? 'Mr./Ms.';
        $fullName = $userData
            ? trim("{$userData->first_name} {$userData->middle_name} {$userData->last_name} {$userData->suffix_name}")
            : ($concept->user->name ?? 'Proponent');

        $params = [
            '{$salutation}'    => $salutation,
            '{$name}'          => $fullName,
            '{$proposal_code}' => $proposalCode,
            '{$title}'         => $concept->public_title,
            '{$council}'       => $councilName,
        ];

        // Load email template
        $template = DB::table('utxvj_pm_emails')
            ->where('email_key', 'Concept_Forwarded')
            ->first();

        if (!$template) {
            Log::warning('Concept_Forwarded email template not found', [
                'concept_id' => $concept->concept_id,
                'council'    => $councilName,
            ]);
            return;
        }

        $subject = str_replace(array_keys($params), array_values($params), $template->subject);
        $body    = str_replace(array_keys($params), array_values($params), $template->body);

        // Build recipients
        $toRecipients = [];
        $ccRecipients = [];

        if (!empty($proponentEmail)) {
            $toRecipients[] = trim($proponentEmail);
        }

        if (!empty($councilEmail)) {
            $ccRecipients[] = trim($councilEmail);
        }

        if (!empty($councilCc)) {
            $ccRecipients = array_merge($ccRecipients, $councilCc);
        }

        $toRecipients = array_values(array_unique(array_filter($toRecipients)));
        $ccRecipients = array_values(array_unique(array_filter($ccRecipients)));

        // prevent duplicate if same email exists in both
        $ccRecipients = array_values(array_diff($ccRecipients, $toRecipients));

        if (empty($toRecipients) && empty($ccRecipients)) {
            Log::warning('No recipients found for Concept_Forwarded email', [
                'concept_id' => $concept->concept_id,
                'council'    => $councilName,
            ]);
            return;
        }

        Mail::send('mail.app', [
            'subject' => $subject,
            'body'    => $body,
        ], function ($message) use ($toRecipients, $ccRecipients, $subject) {
            if (!empty($toRecipients)) {
                $message->to($toRecipients);
            }

            if (!empty($ccRecipients)) {
                $message->cc($ccRecipients);
            }

            $message->from('noreply-dpmis@dost.gov.ph', 'DPMIS Notifications')
                    ->subject($subject);
        });

        DB::table('utxvj_pm_messages')->insert([
            'sender_id'     => $concept->user_id,
            'from'          => config('mail.from.address', 'noreply@dpmis.dost.gov.ph'),
            'to'            => implode(',', $toRecipients)
                                . (!empty($ccRecipients) ? ' | CC: ' . implode(',', $ccRecipients) : ''),
            'subject'       => $subject,
            'body'          => $body,
            'date_created'  => now(),
            'date_modefied' => now(),
            'status'        => 0
        ]);

        DB::table('utxvj_pm_submission_messages')->insert([
            'email_id'         => $template->email_id,
            'concept_id'       => $concept->concept_id,
            'submission_id'    => null,
            'sender_role_id'   => 0,
            'receiver_role_id' => $template->to_role ?? 2,
            'status'           => 0,
            'created_at'       => now(),
            'updated_at'       => now(),
        ]);

        Log::info('Concept forwarded email sent', [
            'concept_id'      => $concept->concept_id,
            'council'         => $councilName,
            'to'              => $toRecipients,
            'cc'              => $ccRecipients,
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

     // protected function getPassportTokenInternal(): string
    // {
    //     $form = [
    //         'grant_type'    => 'client_credentials',
    //         'client_id'     => config('services.passport.client_id'),
    //         'client_secret' => config('services.passport.client_secret'),
    //         'scope'         => config('services.passport.scope', 'dpmis:write'),
    //     ];

    //     // Build an INTERNAL request to /oauth/token (no network)
    //     $symReq = SymfonyRequest::create(
    //         '/oauth/token',
    //         'POST',
    //         $form,
    //         [], // cookies
    //         [], // files
    //         ['HTTP_ACCEPT' => 'application/json', 'CONTENT_TYPE' => 'application/x-www-form-urlencoded']
    //     );

    //     /** @var \Illuminate\Contracts\Http\Kernel $kernel */
    //     $kernel   = app()->make(\Illuminate\Contracts\Http\Kernel::class);
    //     $illReq   = HttpRequest::createFromBase($symReq);
    //     $response = $kernel->handle($illReq);

    //     $status = $response->getStatusCode();
    //     $body   = $response->getContent();

    //     // Always terminate for sub-requests too
    //     $kernel->terminate($illReq, $response);

    //     if ($status < 200 || $status >= 300) {
    //         throw new \RuntimeException("OAuth token request failed: HTTP {$status} " . substr($body ?? '', 0, 300));
    //     }

    //     $json  = json_decode($body ?? '{}', true);
    //     $token = $json['access_token'] ?? null;
    //     if (!$token) {
    //         throw new \RuntimeException('OAuth token response missing access_token.');
    // }

    // return $token;
    // }

    public function getAvailableActions(Request $request)
    {
        $user = $request->user()->load('roles');
        $submissionId = $request->query('submission_id') ?? $request->input('submission_id');

        // 1️⃣ Load the submission to get its current_status
        $submission = Submissions::find($submissionId);
        if (!$submission) {
            return response()->json([
                'ok' => false,
                'message' => 'Submission not found.'
            ]);
        }

        // 2️⃣ Gather all user role IDs (exclude Proponent)
        $userRoleIds = $user->roles
            ->pluck('role_id')
            ->reject(fn($id) => $id == 2)
            ->values()
            ->toArray();

        if (empty($userRoleIds)) {
            return response()->json([
                'ok' => false,
                'message' => 'User has no assigned roles (Proponent excluded).'
            ]);
        }

        // 3️⃣ Fetch transitions based on roles AND submission’s current status
        $actions = DB::table('utxvj_z_ajtechs_transitions as t')
            ->leftJoin('utxvj_pm_statuses as s', 's.status_id', '=', 't.outgoing_status_id')
            ->select(
                't.transition_id',
                DB::raw("CONCAT(t.title, ' (', s.title, ')') AS title"),
                't.role_id',
                't.form_id',
                't.email_id',
                't.enabled',
                't.connected_status_id',
                't.outgoing_status_id',
                's.title AS status_title'
            )
            ->where('t.enabled', 1)
            ->where('t.connected_status_id', $submission->current_status) // ✅ fixed column name
            ->where(function ($q) use ($userRoleIds) {
                foreach ($userRoleIds as $rid) {
                    $q->orWhereRaw("FIND_IN_SET(?, t.role_id)", [$rid]);
                }
            })
            ->orderBy('t.transition_id')
            ->get();

        // 4️⃣ Role labels
        $roleTitles = $user->roles->pluck('title', 'role_id');

        // 5️⃣ Response
        if ($actions->isEmpty()) {
            return response()->json([
                'ok' => false,
                'message' => 'No available actions found for your current status and role(s).',
                'roles' => $roleTitles,
                'current_status' => $submission->current_status,
            ]);
        }

        return response()->json([
            'ok' => true,
            'roles' => $roleTitles,
            'current_status' => $submission->current_status,
            'actions' => $actions,
        ]);
    }

//    public function autoForwardPending()
//     {
//         $pending = DB::table('utxvj_pm_api_concept_tmp_logs')
//             ->where('sending', 0)
//             ->get();

//         if ($pending->isEmpty()) {
//             return "No pending proposals.\n";
//         }

//         foreach ($pending as $row) {

//             $concept = DB::table('utxvj_pm_submissions_conceptproposal')
//                 ->where('concept_id', $row->concept_id)
//                 ->first();

//             if (!$concept) {
//                 continue;
//             }

//             // Determine council by agency_id
//             $councilCode = $this->mapAgencyToCouncil($row->agency_id);

//             // Reuse your existing forwarding logic
//             $req = new Request([
//                 'concept_id' => $row->concept_id,
//                 'council'    => $councilCode,
//                 'remarks'    => 'Auto forward',
//                 'debug'      => false,
//             ]);

//             $response = $this->store($req);

//             $httpCode = method_exists($response, 'getStatusCode') ? $response->getStatusCode() : null;
//             $body     = method_exists($response, 'getContent') ? $response->getContent() : '';

//             Log::info('Council HTTP result (cron)', [
//                 'concept_id' => $row->concept_id,
//                 'http'       => $httpCode,
//                 'body'       => substr((string) $body, 0, 1000),
//             ]);

//             // Log result
//             DB::table('utxvj_pm_api_concept_logs')->insert([
//                 'api_id'     => $row->agency_id,
//                 'concept_id' => $row->concept_id,
//                 'status' => in_array($httpCode, [200, 201], true) ? 1 : 0,
//                 'remarks'    => (string) $body,
//             ]);

//             $isSuccess = in_array($httpCode, [200, 201], true);

//             if ($isSuccess) {
//                 // ✅ success -> remove from queue
//                 DB::table('utxvj_pm_api_concept_tmp_logs')
//                     ->where('api_concept_log_id', $row->api_concept_log_id)
//                     ->delete();

//                 // ✅ ONLY set forwarded status if success
//                 $statusRequest = new Request([
//                     'concept_id'         => $row->concept_id,
//                     'status_id'          => 40,
//                     'remarks'            => 'Forwarded to Council',
//                     'user_id'            => 0,
//                     'agency_status_name' => 'Forwarded to Council',
//                     'agency_status_type' => 40,
//                 ]);

//                 (new ConceptSubmissionsController)->saveSubmissionStatus($statusRequest, 'concept');

//             } else {
//                 // ❌ failed -> retain for manual resend, mark as 1
//                 DB::table('utxvj_pm_api_concept_tmp_logs')
//                     ->where('api_concept_log_id', $row->api_concept_log_id)
//                     ->update(['sending' => 1]);
//             }
//         }

//         return "Cron processed " . count($pending) . " proposals.\n";
//     }



    public function autoForwardPending()
    {
        // ✅ prevent overlapping cron runs
        $cronLock = Cache::lock('cron:autoForwardPending', 300); // 5 minutes
        if (!$cronLock->get()) {
            return "Cron already running. Skipping.\n";
        }

        try {
            $processed = 0;
            $limit     = 50;

            while ($processed < $limit) {

                // ✅ pick ONE pending row (sending=0)
                $row = DB::table('utxvj_pm_api_concept_tmp_logs')
                    ->where('sending', 0)
                    ->orderBy('api_concept_log_id', 'asc')
                    ->first();

                if (!$row) break;

                // ✅ claim ONLY this row (atomic)
                $claimed = DB::table('utxvj_pm_api_concept_tmp_logs')
                    ->where('api_concept_log_id', $row->api_concept_log_id)
                    ->where('sending', 0)
                    ->update(['sending' => 1]);

                if ($claimed === 0) {
                    continue; // already claimed by another run
                }

                $processed++;

                // ✅ per-row/per-concept lock (optional but safe)
                $conceptLock = Cache::lock("cron:forward:{$row->agency_id}:{$row->concept_id}", 120);
                if (!$conceptLock->get()) {
                    // KEEP sending=1 (admin will manually reset to 0 if needed)
                    DB::table('utxvj_pm_api_concept_logs')->insert([
                        'api_id'     => $row->agency_id,
                        'concept_id' => $row->concept_id,
                        'status'     => 0,
                        'remarks'    => 'Skipped: concept lock not acquired (already processing).',
                    ]);
                    continue;
                }

                try {
                    $concept = DB::table('utxvj_pm_submissions_conceptproposal')
                        ->where('concept_id', $row->concept_id)
                        ->first();

                    if (!$concept) {
                        // ✅ ERROR: keep sending=1, log it, do NOT delete
                        DB::table('utxvj_pm_api_concept_logs')->insert([
                            'api_id'     => $row->agency_id,
                            'concept_id' => $row->concept_id,
                            'status'     => 0,
                            'remarks'    => 'Concept not found in utxvj_pm_submissions_conceptproposal.',
                        ]);
                        continue;
                    }

                    $councilCode = $this->mapAgencyToCouncil($row->agency_id);

                    $req = new Request([
                        'concept_id' => $row->concept_id,
                        'council'    => $councilCode,
                        'remarks'    => 'Auto forward',
                        'debug'      => false,
                    ]);

                    // ✅ call store() safely so one error won’t stop the whole batch
                    try {
                        $response = $this->store($req);
                    } catch (\Throwable $e) {
                        // ✅ ERROR: keep sending=1, log it, do NOT delete
                        DB::table('utxvj_pm_api_concept_logs')->insert([
                            'api_id'     => $row->agency_id,
                            'concept_id' => $row->concept_id,
                            'status'     => 0,
                            'remarks'    => 'Exception: ' . $e->getMessage(),
                        ]);

                        Log::error('Cron forward exception', [
                            'concept_id' => $row->concept_id,
                            'agency_id'  => $row->agency_id,
                            'council'    => $councilCode,
                            'error'      => $e->getMessage(),
                        ]);

                        continue;
                    }

                    $httpCode = method_exists($response, 'getStatusCode') ? $response->getStatusCode() : null;
                    $body     = method_exists($response, 'getContent') ? $response->getContent() : '';

                    $isSuccess = in_array($httpCode, [200, 201], true);

                    // ✅ ALWAYS log result (success OR error)
                    DB::table('utxvj_pm_api_concept_logs')->insert([
                        'api_id'     => $row->agency_id,
                        'concept_id' => $row->concept_id,
                        'status'     => $isSuccess ? 1 : 0,
                        'remarks'    => substr((string) $body, 0, 65000), // avoid DB truncation if TEXT
                    ]);

                    if ($isSuccess) {
                        // remove from queue
                        DB::table('utxvj_pm_api_concept_tmp_logs')
                            ->where('api_concept_log_id', $row->api_concept_log_id)
                            ->delete();

                        // 1️⃣ update PROGRAM
                        $statusRequest = new Request([
                            'concept_id'         => $row->concept_id,
                            'status_id'          => 40,
                            'remarks'            => 'Forwarded to Council',
                            'user_id'            => 0,
                            'agency_status_name' => 'Forwarded to Council',
                            'agency_status_type' => 40,
                        ]);

                        (new ConceptSubmissionsController)
                            ->saveSubmissionStatus($statusRequest, 'concept');

                        // 2️⃣ update COMPONENT PROJECTS
                        $componentIds = DB::table('utxvj_pm_submissions_conceptproposal')
                            ->where('reference_id', $row->concept_id)
                            ->pluck('concept_id');

                        foreach ($componentIds as $componentId) {
                            $componentStatusRequest = new Request([
                                'concept_id'         => $componentId,
                                'status_id'          => 40,
                                'remarks'            => 'Forwarded to Council (via Program)',
                                'user_id'            => 0,
                                'agency_status_name' => 'Forwarded to Council',
                                'agency_status_type' => 40,
                            ]);

                            (new ConceptSubmissionsController)
                                ->saveSubmissionStatus($componentStatusRequest, 'concept');
                        }
                    } else {
                        // ✅ ERROR: DO NOTHING to queue row (keep sending=1 for admin manual reset)
                    }

                } finally {
                    optional($conceptLock)->release();
                }
            }

            return $processed > 0
                ? "Cron processed {$processed} proposals.\n"
                : "No pending proposals.\n";

        } finally {
            optional($cronLock)->release();
        }
    }

    private function mapAgencyToCouncil($agencyId)
    {
        return match ($agencyId) {
            4389 => 'PCAARRD',
            4388 => 'PCIEERD',
            4387 => 'PCHRD',
            4390 => 'NRCP',
            4471 => 'TAPI',
            0 => 'DOST GIA'
        };
    }

    public function payloadPreview(Request $req)
{
    $data = $req->validate([
        'concept_id'     => 'nullable|integer',
        'concept_ids'    => 'nullable|array',
        'concept_ids.*'  => 'integer',
    ]);

    // Normalize concept IDs
    $conceptIds = [];
    if (!empty($data['concept_id'])) {
        $conceptIds = [$data['concept_id']];
    } elseif (!empty($data['concept_ids'])) {
        $conceptIds = $data['concept_ids'];
    }

    if (empty($conceptIds)) {
        return response()->json([
            'message' => 'concept_id or concept_ids is required',
        ], 422);
    }

    // Include component projects automatically (program → components)
    $componentConceptIds = DB::table('utxvj_pm_submissions_conceptproposal')
        ->whereIn(DB::raw("TRIM(CAST(reference_id AS CHAR))"), array_map('strval', $conceptIds))
        ->whereNotNull('reference_id')
        ->pluck('concept_id')
        ->toArray();

    $allConceptIds = array_values(array_unique(
        array_merge($conceptIds, $componentConceptIds)
    ));

    $rawPayloads = [];

    foreach ($allConceptIds as $conceptId) {

        $proposal = DB::table('utxvj_pm_submissions_conceptproposal')
            ->where('concept_id', $conceptId)
            ->first();

        if (!$proposal) continue;

       $user = User::with([
                'userData.institution',   // for Organization
                'userProjects.fundingAgency',
                'userProjects.proponentRole',
            ])->find($proposal->user_id);

            $userData = $user?->userData;
            // $userInfo = $user ? [
            //     'name'  => trim(($user->name ?? '')
            //         ?: trim(($userData->first_name ?? '') . ' ' . ($userData->last_name ?? ''))),
            //     'email' => $user->email,
            // ] : null;

            // 1) Name / 2) Position / 3) Organization / 4) Department/Division / 5) Contact Details
            $projectLeader = $user ? [
                'name' => trim(
                    ($user->name ?? '')
                    ?: trim(($userData->first_name ?? '') . ' ' . ($userData->last_name ?? ''))
                ),

                // "Position" (you can swap this to whatever field you really use)
                'position' => $userData?->designation ?? null,


                // "Organization"
                'organization' => $userData?->institution_id == 4386
                    ? ($userData->institution_other ?? null)
                    : ($userData?->institution?->title ?? null),

                // "Department / Division" (you can also use $userData->department if you have it)
                'department_division' => $proposal->user_department ?? null,

                'contact_details' => [
                    'telephone' => $userData->landline ?? null,
                    'mobile'    => $userData->mobile ?? null,
                    'email'     => $user->email ?? null,
                ],
            ] : null;

            // 6) Other Ongoing Projects Being Handled by the Project Leader
            $statusMap = [
                17 => 'Ongoing',
                22 => 'Completed',
            ];


            $ongoingProjects = $user
            ? $user->userProjects
                ->filter(fn($p) => (int) trim((string)($p->project_status ?? '')) === 17)
                ->values()
                ->map(fn($p) => [
                    'title' => $p->title,

                    // keep what council needs (string)
                    'funding_agency' => $p->fundingAgency?->title ?? $p->other_funding_agency ?? null,
                    'role'    => $p->proponentRole?->title ?? null,

                    // translate status to string
                    'status'  => $statusMap[(int) trim((string)($p->project_status ?? ''))] ?? 'Unknown',
                ])
                ->all()
            : [];

        // ===== ENUM MAPS =====
        $programTypeMap    = [1 => 'Basic', 2 => 'Applied'];
        $programAreaMap    = [
            1 => 'Agriculture',
            2 => 'Health',
            3 => 'Industry, Energy and Emerging Technology',
            4 => 'Disaster Risk Reduction and Climate Change Adaptation'
        ];
        $typeOfProjectMap  = [
            1 => 'Research and Development',
            2 => 'R&D Results Utilization',
            3 => 'Innovative Human Resource Development',
            4 => 'Provision of Quality S&T Service'
        ];

        // ===== CALL PROPOSAL =====
        $call = CallProposals::find($proposal->call_proposal_id);

        // ===== STATUS =====
        // $status = Statuses::whereIn(
        //     'status_id', explode(',', $proposal->current_status ?? '')
        // )->get(['status_id', 'title'])
        //     ->map(fn($s) => [
        //         'status_id' => $s->status_id,
        //         'status_id_title' => $s->title
        //     ]);

        // ===== PILLARS =====
        $pillars = DostPillars::whereIn(
            'pillars_id', explode(',', $proposal->pillars_id ?? '')
        )->get(['pillars_id', 'title'])
            ->map(fn($p) => [
                'pillars_id' => $p->pillars_id,
                'pillars_title' => $p->title
            ]);

        // ===== PRIORITY AREAS =====
        $pareas = PriorityAreas::whereIn(
            'pareas_id', explode(',', $proposal->pareas_id ?? '')
        )->get(['pareas_id', 'title'])
            ->map(fn($a) => [
                'pareas_id' => $a->pareas_id,
                'pareas_title' => $a->title
            ]);

        // ===== COOPERATING AGENCY =====
        $agency = Agencies::find($proposal->cooperating_agency_id);
        $cooperatingAgency = $agency ? [[
            'agency_id' => $agency->agency_id,
            'name'      => $agency->title,
            'acronym'   => $agency->acronym,
        ]] : [];

        // ===== SITES =====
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
                's.foreign_barangay',
                's.foreign_municipality',
                's.foreign_district',
                's.foreign_province',
                's.foreign_region',
                's.country_id', 'c.title as country',
            ]);

        // ===== ESTIMATED BUDGET =====
        $budgetRows = DB::table('utxvj_pm_submissions_estimatedbudgetary')
            ->where('concept_id', $proposal->concept_id)
            ->orderBy('year_no', 'asc')
            ->get(['concept_lib', 'year_no', 'eb_amount', 'created_at']) // ✅ include year_no
            ->map(fn($b) => [
                'concept_lib' => (int) $b->concept_lib,
                'year'        => (int) $b->year_no, // ✅ now it will be 1,2,3
                'amount'      => (float) $b->eb_amount,
                'created'     => $b->created_at,
            ]);



        $rawPayloads[] = [
            'concept' => [
                'concept_id'              => $proposal->concept_id,
                'reference_id'            => $proposal->reference_id,
                'proposal_code'           => $proposal->proposal_code,
                'public_title'            => $proposal->public_title,
                'descriptive_summary'     => $proposal->descriptive_summary,
                'overall_summary'         => $proposal->overall_summary,
                'principal_research'      => $proposal->prqa_byProgram,
                'date_submitted'          => $proposal->date_submitted,
                'start_date'              => $proposal->target_start_date,
                'end_date'                => $proposal->target_completion_date,
                'created_at'              => $proposal->created_at,
                'updated_at'              => $proposal->updated_at,
                // 'user'           => $userInfo,        // keep if councils already expect it
                'project_leader' => $projectLeader,   // ✅ add this
                'other_ongoing_projects' => $ongoingProjects, // ✅ add this
                'proposal_type'           => (int) $proposal->proposal_type,
                'proposal_classification' => (int) $proposal->proposal_classification,
                'program_type'            => $programTypeMap[$proposal->program_id] ?? $proposal->program_id,
                'program_area'            => $programAreaMap[$proposal->program_type] ?? $proposal->program_type,
                'type_of_project'         => $typeOfProjectMap[$proposal->type_of_project] ?? $proposal->type_of_project,
            ],
           // 'status'              => $status,
            'call_proposal'       => $call ? [
                'call_id'   => $call->call_proposal_id,
                'call_name' => $call->title
            ] : null,
            'dostpillars'         => $pillars,
            'priority_areas'      => $pareas,
            'cooperating_agency'  => $cooperatingAgency,
            'sites'               => $sites,
            'estimated_budgetary' => ['rows' => $budgetRows],
        ];
    }

    // ======================================================
    // ✅ GROUP: program + components (only if program exists)
    // ======================================================
    $programPayload = collect($rawPayloads)->first(function ($p) {
        $ref = data_get($p, 'concept.reference_id');
        return empty($ref); // null, 0, '' => program
    });

    // If no program found, behave like before
    if (!$programPayload) {
        return response()->json([
            'project' => count($rawPayloads) === 1 ? $rawPayloads[0] : $rawPayloads
        ], 200, [], JSON_PRETTY_PRINT);
    }

    $programConceptId = (int) data_get($programPayload, 'concept.concept_id');

    $components = collect($rawPayloads)
        ->filter(fn($p) => (int) data_get($p, 'concept.reference_id') === $programConceptId)
        ->values()
        ->all();

    // If there are no components, still return single payload (project-like)
    if (empty($components)) {
        return response()->json([
            'project' => $programPayload
        ], 200, [], JSON_PRETTY_PRINT);
    }

    // ✅ Final grouped output
    return response()->json([
        'program'    => $programPayload,
        'components' => $components,
    ], 200, [], JSON_PRETTY_PRINT);
    }





}


