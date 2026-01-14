<?php

namespace App\Http\Controllers\Proponents;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Libraries\StatusController;
use App\Models\Libraries\Agencies;
use App\Models\Statuses;
use App\Models\SubmissionStatuses;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationData;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use App\Models\User;
use App\Models\ConceptProposal;
use App\Models\CallProposals;
use App\Models\UserRoles;
use App\Models\EstimatedBudgetary;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Carbon\Carbon;
use App\Models\Libraries\Country;
use App\Models\Libraries\Region;
use App\Models\Libraries\Province;
use App\Models\Libraries\Municipality;
use App\Models\Libraries\Barangay;
use App\Models\Submissions;
use Symfony\Component\Mime\Part\TextPart;
use Symfony\Component\Mime\Email;
use Mail;
use Barryvdh\DomPDF\Facade\Pdf;


class ConceptSubmissionsController extends Controller
{
    public function index(): Response
    {
        $userId = auth()->id();
        $roleIds = UserRoles::where('user_id', $userId)->pluck('role_id')->toArray();
        $isAdmin = collect($roleIds)->intersect([1, 3, 5, 8])->isNotEmpty();

        /**
         * =======================
         * STATUS COUNTS (RAW)
         * =======================
         */
        $rawCounts = ConceptProposal::with('program')
            ->when(!$isAdmin, function ($query) use ($userId) {
                $query->where(function ($q) use ($userId) {
                    $q->where('user_id', $userId)
                    ->orWhereIn('reference_id', function ($sub) use ($userId) {
                        $sub->select('concept_id')
                            ->from('utxvj_pm_submissions_conceptproposal')
                            ->where('user_id', $userId);
                    });
                });
            })
            ->selectRaw('current_status, COUNT(DISTINCT concept_id) as total')
            ->groupBy('current_status')
            ->pluck('total', 'current_status')
            ->toArray();

        /**
         * =======================
         * STATUS LIST
         * =======================
         */
        $statuses = Statuses::all();

        $keepTitlesLower = collect([
            'New proposal','Received','Returned for revision','Disapproved',
            'Approved','Deferred','Disapproved (review stage)',
            'Referred to other council','Passed for initial review',
            'Referred to council for review','Endorsed for DOST-GIA Funding',
            'Forwarded to council','Approved for COUNCIL-GIA Funding',
            'Approved for DOST-GIA Funding','Draft','endorsed','not endorsed',
        ])->map(fn($title) => strtolower($title));

        $statusCounts = $statuses->filter(function ($status) use ($keepTitlesLower) {
            return $keepTitlesLower->contains(strtolower($status->title));
        })->map(function ($status) use ($rawCounts) {
            return [
                'id'    => $status->status_id,
                'title' => $status->title,
                'count' => $rawCounts[$status->status_id] ?? 0,
            ];
        })->sortBy('title')->values();

        // Special logic for IN-PROGRESS EVALUATION
        $inProgressStatusIds = [4, 36, 37, 38, 40, 43, 45, 47, 49];
        $allowedProposalTypes = [2, 4, 6];

        $inProgressCount = ConceptProposal::with('program')
            ->when(!$isAdmin, function ($query) use ($userId) {
                $query->where(function ($q) use ($userId) {
                    $q->where('user_id', $userId)
                    ->orWhereIn('reference_id', function ($sub) use ($userId) {
                        $sub->select('concept_id')
                            ->from('utxvj_pm_submissions_conceptproposal')
                            ->where('user_id', $userId);
                    });
                });
            })
            ->whereIn('current_status', $inProgressStatusIds)
            ->whereIn('proposal_type', $allowedProposalTypes)
            ->count();

        $statusCounts->push([
            'id'    => -1,
            'title' => 'IN-PROGRESS EVALUATION',
            'key'   => 'under_evaluation',
            'count' => $inProgressCount,
        ]);

        /**
         * =======================
         * PROPOSAL LIST
         * =======================
         */
        $proposals = ConceptProposal::with([
                'status',
                'program.user.userData',
                'cooperatingAgency',
                'callProposal',
                 'user.userData.institution',
                
                
            ])
            ->when(!$isAdmin, function ($query) use ($userId) {
                $query->where(function ($q) use ($userId) {
                    $q->where('user_id', $userId)
                    ->orWhereIn('reference_id', function ($sub) use ($userId) {
                        $sub->select('concept_id')
                            ->from('utxvj_pm_submissions_conceptproposal')
                            ->where('user_id', $userId);
                    });
                });
            })
            ->get()
            ->map(function ($proposal) {
                return [
                    'concept_id'     => $proposal->concept_id,
                    'proposal_type'  => $proposal->proposal_type,
                    'reference_id'   => $proposal->reference_id,
                    'proposal_code'  => $proposal->reference_id && $proposal->program
                        ? $proposal->program->proposal_code
                        : $proposal->proposal_code,
                    'public_title'   => $proposal->public_title,
                    'status'         => $proposal->status,
                    'call_proposal'  => $proposal->callProposal,
                    'cooperating_agency' => $proposal->cooperatingAgency,
                    'user'           => $proposal->user,
                    'program'        => $proposal->program,
                    'date_submitted' => $proposal->date_submitted,
                    'current_status' => $proposal->current_status,
                ];
            })
            ->values();



        return Inertia::render('Submissions/ConceptList', [
            'statusCounts' => $statusCounts,
            'isAdmin'      => $isAdmin,
            'roleIds'      => $roleIds,
            'proposals'    => $proposals,
        ]);
    }


    public function add($id = null): Response
    {
        if (!$id && request()->has('id')) {
            return redirect()->route('concepts.add', ['id' => request()->query('id')]);
        }

        $user = auth()->user();

        $userData = User::with(['userData.institution', 'userProjects'])->find($user->id);
        

        $allUsers = User::with([
            'userData.institution',
            'userProjects.fundingAgency',
            'userProjects.proponentRole',
        ])
        ->get()
        ->map(function ($user) {
            return [
                'id' => $user->id,
                'full_name' => $user->userData ? implode(' ', array_filter([
                    optional($user->userData->title)->title,
                    $user->userData->first_name,
                    $user->userData->middle_name,
                    $user->userData->last_name,
                    $user->userData->suffix_name,
                ])) : $user->name,
                'position' => optional($user->userData)->designation,
                'organization' => optional(optional($user->userData)->institution)->title,
                'phone' => optional($user->userData)->mobile,
                'email' => $user->email,
                'department' => optional($user->userData)->department,
                'ongoing_projects' => $user->userProjects->map(function ($p) {
                    return [
                        'title' => $p->title,
                        'agency' => optional($p->fundingAgency)->title,
                        'involvement' => optional($p->proponentRole)->title,
                    ];
                })->toArray(),
            ];
        });

        $concept = $id ? ConceptProposal::find($id) : null;

        if ($concept) {
            $concept->rd_program = $concept->rd_program ? json_decode($concept->rd_program, true) : [];
            $concept->pillars_id = $concept->pillars_id ?? '';
            $concept->pareas_id = $concept->pareas_id ?? '';
            $concept->socioE_ids = $concept->socioE_ids ? explode(',', $concept->socioE_ids) : [];

            $concept->site_of_implementations = DB::table('utxvj_pm_submission_implementation_sites')
                ->where('concept_id', $concept->concept_id)
                ->get()
                ->unique(function ($item) {
                    return implode('-', [
                        $item->country_id,
                        $item->region_id,
                        $item->province_id,
                        $item->municipality_id,
                        $item->barangay_id,
                        $item->foreign_region,
                        $item->foreign_province,
                        $item->foreign_municipality,
                        $item->foreign_barangay,
                    ]);
                })
                ->map(function ($site) {
                    return [
                        'site' => $site->site,
                        'country_id' => $site->country_id,
                        'region_id' => $site->region_id,
                        'province_id' => $site->province_id,
                        'municipality_id' => $site->municipality_id,
                        'barangay_id' => $site->barangay_id,
                        'foreign_region' => $site->foreign_region,
                        'foreign_province' => $site->foreign_province,
                        'foreign_municipality' => $site->foreign_municipality,
                        'foreign_barangay' => $site->foreign_barangay,
                    ];
                });

        }

        $libEntries = [];
        if ($concept) {
            $libEntries = EstimatedBudgetary::where('concept_id', $concept->concept_id)
                ->orderBy('lib_id')
                ->get()
                ->values()
                ->map(function ($lib, $index) {
                    return [
                        'yearLabel' => 'Year ' . ($index + 1),
                        'estimatedBudget' => (float) $lib->eb_amount,
                    ];
                });
        }

        $componentProjects = $concept
            ? ConceptProposal::where('reference_id', $concept->concept_id)->get()
            : collect();

        return Inertia::render('Submissions/Concept', [
            'userInfo' => $userData,
            'allUsers' => $allUsers,
            'concept' => $concept,
            'estimatedBudgets' => $libEntries,
            
            'componentProjects' => $componentProjects->map(function ($proj) {
                $user = User::with('userData')->find($proj->user_id);
                $sites = DB::table('utxvj_pm_submission_implementation_sites')
                ->where('concept_id', $proj->concept_id)
                ->get();
                return [
                    'concept_id' => $proj->concept_id,
                    'title' => $proj->public_title,
                    'startDate' => $proj->target_start_date,
                    'endDate' => $proj->target_completion_date,
                    'descriptiveSummary' => $proj->descriptive_summary,
                    'proposalSummary' => $proj->overall_summary,
                    'institution_id' => $proj->cooperating_agency_id,
                    'agency_role_responsibility' => $proj->user_role_responsibility,
                    'selectedPillar' => $proj->pillars_id,
                    'selectedThemes' => $proj->pareas_id,
                    'selectedUserId' => $user?->id,
                    'user_id' => $user?->id,
                    'full_name' => $user->userData ? implode(' ', array_filter([
                        optional($user->userData->title)->title,
                        $user->userData->first_name,
                        $user->userData->middle_name,
                        $user->userData->last_name,
                        $user->userData->suffix_name,
                    ])) : $user->name,
                    'position' => optional($user->userData)->designation,
                    'organization' => optional($user->userData->institution)->title,
                    'department' => $proj->user_department ?? null,
                    'phone' => optional($user->userData)->mobile,
                    'email' => $user->email,
                    'ongoingProjects' => $user->userProjects->map(function ($p) {
                        return [
                            'title' => $p->title,
                            'agency' => optional($p->fundingAgency)->title,
                            'involvement' => optional($p->proponentRole)->title,
                        ];
                    })->toArray(),
                    'program_id' => $proj->program_id,
                    'program_type' => $proj->program_type,
                    'sitesOfImplementation' => $sites->map(function ($site) {
                        return [
                            'site' => $site->site,
                            'country_id' => $site->country_id,
                            'region_id' => $site->region_id,
                            'province_id' => $site->province_id,
                            'municipality_id' => $site->municipality_id,
                            'barangay_id' => $site->barangay_id,
                            'foreign_region' => $site->foreign_region,
                            'foreign_province' => $site->foreign_province,
                            'foreign_municipality' => $site->foreign_municipality,
                            'foreign_barangay' => $site->foreign_barangay,
                        ];
                    }),
                     'amount' => EstimatedBudgetary::where('concept_id', $proj->concept_id)->sum('eb_amount'),
                ];
                
            }),
        ]);
    }


    public function store(Request $request)
    {
        $user = auth()->user();

        $data = $request->validate([
            'public_title' => 'required|string|max:255',
            'target_start_date' => 'required|date',
            'target_completion_date' => 'required|date',
            'principal_research' => 'required|string',
            'department' => 'nullable|string',
            'institution_id' => 'nullable|integer',
            'proponent_role_id' => 'nullable|integer',
            'cooperating_agencies' => 'nullable|array',
            'region_id' => 'nullable|integer',
            'province_id' => 'nullable|integer',
            'municipality_id' => 'nullable|integer',
            'barangay_id' => 'nullable|integer',
            'country_id' => 'nullable|integer',
            'rd_program' => 'nullable|array',
            'pillars_id' => 'nullable|string',
            'pareas_id' => 'nullable|string',
            'current_status' => 'nullable|integer'
        ]);

        $proposal = ConceptProposal::create([
            'user_id' => $user->id,
            'public_title' => $data['public_title'],
            'target_start_date' => $data['target_start_date'],
            'target_completion_date' => $data['target_completion_date'],
            'principal_research' => $data['principal_research'],
            'user_department' => $validated['department'] ?? null,            
            'institution_id' => $data['institution_id'],
            'proponent_role_id' => $data['proponent_role_id'],
            'cooperating_agencies' => json_encode($data['cooperating_agencies'] ?? []),
            'region_id' => $data['region_id'],
            'province_id' => $data['province_id'],
            'municipality_id' => $data['municipality_id'],
            'barangay_id' => $data['barangay_id'],
            'country_id' => $data['country_id'],
            'rd_program' => json_encode($data['rd_program'] ?? []),
            'pillars_id' => $data['pillars_id'],
            'pareas_id' => $data['pareas_id'],
            'current_status' => 3,
        ]);

        return redirect()->route('concepts.index')->with('success', 'Concept proposal submitted successfully.');
    }

    // public function save(Request $request)
    // {
    //     $data = $request->validate([
    //         'concept_id' => 'nullable|integer',
    //         'submission_id' => 'nullable|integer',
    //         'user_id' => 'required|integer',
    //         'call_proposal_id' => 'nullable|integer',
    //         'proposal_type' => 'nullable|integer',
    //         'proposal_classification' => 'nullable|integer',
    //         'public_title' => 'nullable|string',
    //         'pillars_id' => 'nullable|string',
    //         'pareas_id' => 'nullable|string',
    //         'target_start_date' => 'nullable|date',
    //         'target_completion_date' => 'nullable|date',
    //         'descriptive_summary' => 'nullable|string',
    //         'prqa_byProgram' => 'nullable|string',
    //         'user_department' => 'nullable|string',
    //         'user_role_responsibility' => 'nullable|string',
    //         'cooperating_agency_id' => 'nullable|integer',
    //         'country_id' => 'nullable|integer',
    //         'site_of_implementation_id' => 'nullable|integer',
    //         'program_id' => 'nullable|integer',
    //         'program_type' => 'nullable|integer',
    //         'overall_summary' => 'nullable|string',
    //         'current_status' => 'nullable|integer'
    //     ]);

    //     $conceptId = $data['concept_id'] ?? null;
    //     unset($data['concept_id']);
    //     $data['current_status'] = $data['current_status'] ?? 1;
    //     $data['proposal_classification'] = 1;

    //     $concept = ConceptProposal::updateOrCreate(
    //         ['concept_id' => $conceptId],
    //         $data
    //     );

    //      $concept->proposal_code = $this->generateProposalCode(
    //         $concept->call_proposal_id,
    //         $concept->proposal_type,
    //         $concept->concept_id
    //     );
    //     $concept->save();

    //     if ($request->has('estimated_budgetary_years')) {
    //         EstimatedBudgetary::where('concept_id', $concept->concept_id)->delete();

    //         foreach ($request->input('estimated_budgetary_years') as $budget) {
    //             EstimatedBudgetary::create([
    //                 'concept_id' => $concept->concept_id,
    //                 'lib_id' => null, // or just omit this field if nullable
    //                 'submission_id' => $request->input('submission_id'),
    //                 'eb_amount' => $budget['eb_amount'] ?? 0,
    //             ]);
    //         }
    //     }


    //     if ($concept->proposal_type != 1 && $concept->proposal_type != 3 && $concept->proposal_type != 5) {
    //         // Save Site of Implementation
    //             if (!empty($request->site_of_implementations)) {
    //                 foreach ($request->site_of_implementations as $site) {
    //                     $isPH = $site['country_id'] == 177; // 177 = Philippines

    //                     $siteData = [
    //                         'concept_id' => $concept->concept_id,
    //                         'submission_id' => $concept->submission_id ?? null,
    //                         'site' => $site['site'] ?? null,
    //                         'country_id' => $site['country_id'],
    //                         'region_id' => $isPH ? ($site['region_id'] ?? null) : null,
    //                         'province_id' => $isPH ? ($site['province_id'] ?? null) : null,
    //                         'municipality_id' => $isPH ? ($site['municipality_id'] ?? null) : null,
    //                         'barangay_id' => $isPH ? ($site['barangay_id'] ?? null) : null,
    //                         'foreign_region' => !$isPH ? ($site['foreign_region'] ?? null) : null,
    //                         'foreign_province' => !$isPH ? ($site['foreign_province'] ?? null) : null,
    //                         'foreign_municipality' => !$isPH ? ($site['foreign_municipality'] ?? null) : null,
    //                         'foreign_barangay' => !$isPH ? ($site['foreign_barangay'] ?? null) : null,
    //                         'foreign_district' => !$isPH ? ($site['foreign_district'] ?? null) : null,
    //                     ];

    //                     $siteId = DB::table('utxvj_pm_submission_implementation_sites')->insertGetId($siteData);

    //                     $concept->site_of_implementation_id = $siteId;
    //                     $concept->save();
    //                 }

    //             } else {
    //                 // Fallback for top-level site values
    //                 $siteId = DB::table('utxvj_pm_submission_implementation_sites')->insertGetId([
    //                     'concept_id' => $concept->concept_id,
    //                     'submission_id' => $concept->submission_id ?? null,
    //                     'site' => null,
    //                     'country_id' => $request->country_id,
    //                     'region_id' => $request->region_id, 
    //                     'province_id' => $request->province_id,
    //                     'municipality_id' => $request->municipality_id,
    //                     'barangay_id' => $request->barangay_id,
    //                     'foreign_barangay' => null,
    //                     'foreign_municipality' => null,
    //                     'foreign_district' => null,
    //                     'foreign_province' => null,
    //                     'foreign_region' => null,

    //                 ]);

    //                 $concept->site_of_implementation_id = $siteId;
    //                 $concept->save();
    //             }
    //         }



    //     return response()->json(['success' => true, 'concept_id' => $concept->concept_id]);
    // }

    public function saveSubmissionStatus(Request $request, $type = 'concept')
    {
        $validated = $request->validate([
            'submission_id'         => 'nullable|integer',
            'concept_id'            => 'nullable|integer',
            'status_id'             => 'required|integer',
            'transition_id'         => 'nullable|integer',
            'remarks'               => 'nullable|string',
            'date_actual'           => 'nullable|date',
            'user_id'               => 'nullable|integer',
            'agency_status_id'      => 'nullable|integer',
            'agency_status_name'    => 'nullable|string',
            'agency_status_type'    => 'nullable|integer',
            'evaluation_level'      => 'nullable|string',
            'is_closed'             => 'nullable|boolean',
            'is_council_notified'   => 'nullable|boolean',
        ]);

        // Try to resolve transition_id if not manually provided
        $transitionId = $validated['transition_id'] ?? null;

        if (!$transitionId) {
            $transition = DB::table('utxvj_z_ajtechs_transitions')
            ->where('outgoing_status_id', $validated['status_id'])
            ->where('enabled', 1)
            ->orderBy('transition_id')
            ->first();

            if ($transition) {
                $transitionId = $transition->transition_id;
            }
        }

        $status = new SubmissionStatuses();
        $status->submission_id        = $validated['submission_id'] ?? null;
        $status->concept_id           = $validated['concept_id'] ?? null;
        $status->status_id            = $validated['status_id'];
        $status->transition_id        = $transitionId;
        $status->remarks              = strip_tags($validated['remarks'] ?? '');
        $status->user_id              = $validated['user_id'] ?? auth()->id();
        $status->date_modified        = now();
        $status->date_actual          = $validated['date_actual'] ?? now();
        $status->date_created         = now();
        $status->round                = 1;

        $status->agency_status_id     = $validated['agency_status_id'] ?? 1;
        $status->agency_status_name   = $validated['agency_status_name'] ?? '';
        $status->agency_status_type   = $validated['agency_status_type'] ?? 0;
        $status->agency_created_by    = auth()->user()->name ?? '';
        $status->evaluation_level     = $validated['evaluation_level'] ?? 0;
        $status->is_closed            = $validated['is_closed'] ?? 0;
        $status->is_council_notified  = $validated['is_council_notified'] ?? 0;
        $status->created_at           = now();
        $status->updated_at           = now();

        $status->save();

        // Sync latest status to current_status of concept or submission
        if ($type === 'concept' && $validated['concept_id']) {
            ConceptProposal::where('concept_id', $validated['concept_id'])->update([
                'current_status' => $validated['status_id'],
            ]);
        }

        if ($type === 'submission' && $validated['submission_id']) {
            Submissions::where('submission_id', $validated['submission_id'])->update([
                'current_status' => $validated['status_id'],
                'date_status_modified' => now(),
            ]);
        }

        return response()->json(['success' => true, 'saved_status' => $status]);
    }


    public function save(Request $request)
    {
        $step = $request->input('step');
        $proposal_type = $request->input('proposal_type');

        // Step 1: Initial Basic Setup (for both Project and Program)
        if ($step == 1) {
            $data = $request->validate([
                'concept_id' => 'nullable|integer',
                'user_id' => 'required|integer',
                'call_proposal_id' => 'nullable|integer',
                'proposal_type' => 'required|integer'
            ]);

            $concept = ConceptProposal::updateOrCreate(
                ['concept_id' => $data['concept_id'] ?? null],
                [
                    'user_id' => $data['user_id'],
                    'call_proposal_id' => $data['call_proposal_id'],
                    'proposal_type' => $data['proposal_type'],
                    'proposal_classification' => 1,
                    'current_status' => 1
                ]
            );

            $concept->proposal_code = $this->generateProposalCode(
                $concept->call_proposal_id,
                $concept->proposal_type,
                $concept->concept_id
            );
            $concept->save();

            return response()->json(['success' => true, 'concept_id' => $concept->concept_id]);
        }

        // Step 2: Details + Site(s) of Implementation (differs for Project vs Program)
        if ($step == 2) {
            if (in_array($proposal_type, [1, 3, 5])) { // PROGRAM
                $data = $request->validate([
                    'concept_id' => 'required|integer',
                    'public_title' => 'required|string',
                    'target_start_date' => 'required|date',
                    'target_completion_date' => 'required|date',
                    'prqa_byProgram' => 'nullable|string',
                    'user_department' => 'nullable|string',
                    'user_role_responsibility' => 'nullable|string',
                    'overall_summary' => 'nullable|string',
                    'type_of_project' => 'nullable|integer|min:1|max:4', // 👈 added here
                ]);
            } else { // PROJECT
                $data = $request->validate([
                    'concept_id' => 'required|integer',
                    'public_title' => 'required|string',
                    'target_start_date' => 'required|date',
                    'target_completion_date' => 'required|date',
                    'pillars_id' => 'nullable|string',
                    'pareas_id' => 'nullable|string',
                    'descriptive_summary' => 'nullable|string',
                    'prqa_byProgram' => 'nullable|string',
                    'user_department' => 'nullable|string',
                    'user_role_responsibility' => 'nullable|string',
                    'cooperating_agency_id' => 'nullable|integer',
                    'country_id' => 'nullable|integer',
                    'site_of_implementation_id' => 'nullable|integer',
                    'program_id' => 'nullable|integer',
                    'program_type' => 'nullable|integer',
                    'overall_summary' => 'nullable|string',
                    'current_status' => 'nullable|integer',
                    'type_of_project' => 'nullable|integer|min:1|max:4', // 👈 added here
                ]);
            }

            ConceptProposal::where('concept_id', $data['concept_id'])->update($data);

            // Save Site(s) of Implementation (shared for project and program)
            $concept_id = $request->input('concept_id');
            $submission_id = $request->input('submission_id');

            DB::table('utxvj_pm_submission_implementation_sites')
                ->where('concept_id', $concept_id)
                ->delete();

            foreach ($request->input('site_of_implementations', []) as $site) {
                $isPH = $site['country_id'] == 177;
                DB::table('utxvj_pm_submission_implementation_sites')->insert([
                    'concept_id' => $concept_id,
                    'submission_id' => $submission_id,
                    'site' => $site['site'] ?? null,
                    'country_id' => $site['country_id'],
                    'region_id' => $isPH ? ($site['region_id'] ?? null) : null,
                    'province_id' => $isPH ? ($site['province_id'] ?? null) : null,
                    'municipality_id' => $isPH ? ($site['municipality_id'] ?? null) : null,
                    'barangay_id' => $isPH ? ($site['barangay_id'] ?? null) : null,
                    'foreign_region' => !$isPH ? ($site['foreign_region'] ?? null) : null,
                    'foreign_province' => !$isPH ? ($site['foreign_province'] ?? null) : null,
                    'foreign_municipality' => !$isPH ? ($site['foreign_municipality'] ?? null) : null,
                    'foreign_barangay' => !$isPH ? ($site['foreign_barangay'] ?? null) : null,
                ]);
            }

            return response()->json(['success' => true]);
        }


        if ($step == 3) {
            $concept_id = $request->input('concept_id');
            $submission_id = $request->input('submission_id');

            // PROJECT types: Save Estimated Budget
            if (!in_array($proposal_type, [1, 3, 5])) {

                EstimatedBudgetary::where('concept_id', $concept_id)->delete();

                foreach ($request->input('estimated_budgetary_years', []) as $budget) {
                    EstimatedBudgetary::create([
                        'concept_id'    => $concept_id,
                        'lib_id'        => null,
                        'submission_id' => $submission_id,
                        'year_no'       => (int) ($budget['year'] ?? 0),       // ✅ NEW
                        'eb_amount'     => (float) ($budget['eb_amount'] ?? 0),
                    ]);
                }

                return response()->json(['success' => true]);
            }

            return response()->json(['success' => true]);
        }


            if ($step == 4) {
                DB::beginTransaction();

                try {
                    $concept_id = $request->input('concept_id');
                    $concept = ConceptProposal::with('user')->findOrFail($concept_id);

                    // 1️⃣ mark as received
                    $concept->current_status = 3;
                    $concept->date_submitted = now();
                    $concept->save();

                    // 2️⃣ get agency from Call for Proposal
                    $call = CallProposals::find($concept->call_proposal_id);
                    $agencyId = $call->agency_id ?? null;

                    // 3️⃣ queue main program / project
                    if ($agencyId) {
                        $this->addToApiTmpQueue($concept->concept_id, $agencyId);
                    }

                    // 4️⃣ queue all component projects (if any)
                    $components = ConceptProposal::where('reference_id', $concept_id)->get();

                    foreach ($components as $c) {
                        $childCall     = CallProposals::find($c->call_proposal_id);
                        $childAgencyId = $childCall->agency_id ?? $agencyId; // fallback to parent

                        if ($childAgencyId) {
                            $this->addToApiTmpQueue($c->concept_id, $childAgencyId);
                        }
                    }

                    // keep your existing update for components
                    ConceptProposal::where('reference_id', $concept_id)
                        ->update([
                            'current_status' => 3,
                            'date_submitted' => now()
                        ]);

                $proposal_code  = $concept->proposal_code ?? 'Concept-' . $concept->concept_id;
                $user = $concept->user;

                $salutation = $user?->salutation ?? $user?->title ?? 'Mr./Ms.';

                $proponentName = trim(implode(' ', array_filter([
                    $user?->first_name ?? null,
                    $user?->middle_name ?? null,
                    $user?->last_name ?? null,
                ])));

                // fallback if your users table uses single "name" / "surname" fields
                if ($proponentName === '') {
                    $proponentName = trim(($user?->name ?? '') . ' ' . ($user?->surname ?? ''));
                }

                $proponentEmail = $user?->email ?? null;

                $params = [
                    '{$salutation}'    => $salutation,
                    '{$name}'          => $proponentName ?: 'Proponent',   // ✅ full name for Dear line
                    '{$proposal_code}' => $proposal_code,
                    '{$title}'         => $concept->public_title,
                    '{$proponent}'     => $proponentName ?: 'N/A',         // ✅ Proponent label in staff email
                ];



                // Status: 2 (New), then 3 (Received)
                $this->saveSubmissionStatus(new Request([
                    'concept_id'         => $concept->concept_id,
                    'status_id'          => 2,
                    'remarks'            => 'New Proposal Submitted',
                    'agency_status_name' => 'New submitted proposal',
                    'agency_status_type' => 1,
                    'user_id'            => $concept->user_id,
                ]), 'concept');

                $this->saveSubmissionStatus(new Request([
                    'concept_id'         => $concept->concept_id,
                    'status_id'          => 3,
                    'remarks'            => 'Received Concept Proposal',
                    'agency_status_name' => 'Received proposal',
                    'agency_status_type' => 1,
                    'user_id'            => 0,
                ]), 'concept');

                // Commit DB before sending emails
                DB::commit();

                // ---------- Submission_New (to staff) ----------
                $newTemplate = DB::table('utxvj_pm_emails')->where('email_key', 'Submission_New')->first();
                if ($newTemplate) {
                    $toStaff = 'pmis@dost.gov.ph';
                    $subject = str_replace(array_keys($params), array_values($params), $newTemplate->subject);
                    $body    = str_replace(array_keys($params), array_values($params), $newTemplate->body);

                    Mail::send('mail.app', [
                        'subject' => $subject,
                        'body' => $body, // from DB
                    ], function ($message) use ($toStaff, $subject) {
                        $message->to($toStaff)
                                ->subject($subject);
                    });

                    DB::table('utxvj_pm_messages')->insert([
                        'sender_id'     => $concept->user_id,
                        'from'          => $proponentEmail, // if this column name causes syntax issues, rename it in schema to from_email
                        'to'            => $toStaff,
                        'subject'       => $subject,
                        'body'          => $body,
                        'date_created'  => now(),
                        'date_modefied' => now(),
                        'status'        => 0,
                    ]);

                    // ❌ REMOVE created_at/updated_at here (table doesn't have them)
                    DB::table('utxvj_pm_submission_messages')->insert([
                        'email_id'         => $newTemplate->email_id,
                        'concept_id'       => $concept->concept_id,
                        'submission_id'    => null,
                        'sender_role_id'   => 0,
                        'receiver_role_id' => $newTemplate->to_role ?? 3,
                        'status'           => 0,
                    ]);
                }

                // ---------- Submission_Received (to proponent) ----------
                $receivedTemplate = DB::table('utxvj_pm_emails')->where('email_key', 'Submission_Received')->first();
                if ($receivedTemplate && $proponentEmail) {
                    $subject = str_replace(array_keys($params), array_values($params), $receivedTemplate->subject);
                    $body    = str_replace(array_keys($params), array_values($params), $receivedTemplate->body);

                                // Send email to proponent (wrapped in DOST email layout)
                    Mail::send('mail.app', [
                        'subject' => $subject,
                        'body' => $body, // your message content from DB (already parsed with placeholders)
                    ], function ($message) use ($proponentEmail, $subject) {
                        $message->to($proponentEmail)
                                ->from('noreply-dpmis@dost.gov.ph', 'DPMIS Notifications')
                                ->subject($subject);
                    });

                    DB::table('utxvj_pm_messages')->insert([
                        'sender_id'     => $concept->user_id,
                        'from'          => $proponentEmail,
                        'to'            => $proponentEmail,
                        'subject'       => $subject,
                        'body'          => $body,
                        'date_created'  => now(),
                        'date_modefied' => now(),
                        'status'        => 0,
                    ]);

                    // ❌ REMOVE created_at/updated_at here as well
                    DB::table('utxvj_pm_submission_messages')->insert([
                        'email_id'         => $receivedTemplate->email_id,
                        'concept_id'       => $concept->concept_id,
                        'submission_id'    => null,
                        'sender_role_id'   => 0,
                        'receiver_role_id' => $receivedTemplate->to_role ?? 2,
                        'status'           => 0,
                    ]);
                }

                return response()->json(['success' => true]);

            } catch (\Throwable $e) {
                DB::rollBack();
                \Log::error('Proposal submission failed: '.$e->getMessage(), ['file'=>$e->getFile(),'line'=>$e->getLine()]);
                return response()->json([
                    'success' => false,
                    'message' => 'Something went wrong while submitting proposal.'
                ], 500);
            }
        }

        return response()->json(['error' => 'Invalid step or proposal type'], 400);
    }

    protected function addToApiTmpQueue($conceptId, $agencyId)
    {
        DB::table('utxvj_pm_api_concept_tmp_logs')->insert([
            'concept_id' => $conceptId,
            'agency_id'  => $agencyId,
            'sending'    => 0, // 0 = pending
            'date_added' => now(),
        ]);
        \Log::info('Queued concept for API sending', [
            'concept_id' => $conceptId,
            'agency_id'  => $agencyId,
        ]);
    }
    private function generateProposalCode($callProposalId, $proposalType, $conceptId)
    {
        $call = CallProposals::find($callProposalId);
        if (!$call) return null;

        $month = date('m');
        $year = date('Y');
        $prefix = match ((int)$proposalType) {
            1 => 'A1', 2 => 'A2', 3 => 'B1', 4 => 'B2', 5 => 'C1', 6 => 'C2', 7 => 'D2',
            default => 'XX',
        };
        return "CP-$year-$month-$prefix-{$call->code}-$conceptId";
    }

    public function saveComponentProject(Request $request)
    {
        $data = $request->all();
        $componentId = $data['concept_id'] ?? null;
    
        try {
            if ($componentId) {
                $component = $this->updateComponentProject($data);
            } else {
                $component = $this->createComponentProject($data);
            }

            $component->siteOfImplementations()->delete();
            foreach ($data['site_of_implementations'] ?? [] as $site) {
                $component->siteOfImplementations()->create([
                    'country_id' => $site['country_id'],
                    'region_id' => $site['region_id'],
                    'province_id' => $site['province_id'],
                    'municipality_id' => $site['municipality_id'],
                    'barangay_id' => $site['barangay_id'],
                    'foreign_region' => $site['foreign_region'],
                    'foreign_province' => $site['foreign_province'],
                    'foreign_municipality' => $site['foreign_municipality'],
                    'foreign_barangay' => $site['foreign_barangay'],
                ]);
            }

            return response()->json([
                'success' => true,
                'component_id' => $component->concept_id,
                'data' => $component,
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error saving component: ' . $e->getMessage(),
            ], 500);
        }
    }


    public function createComponentProject(array $validated)
    {

        $parentType = $validated['proposal_type'] ?? null;
        $derivedType = match((int)$parentType) {
            1 => 2,   // R&D Program → R&D Project
            3 => 4,   // Non-R&D Program → Non-R&D Project
            5 => 6,   // Startup Program → Startup Project
            7 => 7,   // Technicom stays the same
            default => 2,
        };

        // overwrite incoming proposal_type with derived
        $validated['proposal_type'] = $derivedType;

        $component = ConceptProposal::create([
            'reference_id' => $validated['reference_id'],
            'submission_id' => $validated['submission_id'] ?? null,
            'user_id' => $validated['user_id'],
            'call_proposal_id' => $validated['call_proposal_id'] ?? null,
            'proposal_type' => $validated['proposal_type'] ?? 2,
            'proposal_classification' => $validated['proposal_classification'] ?? 1,
            'public_title' => $validated['public_title'] ?? null,
            'pillars_id' => $validated['pillars_id'] ?? null,
            'pareas_id' => $validated['pareas_id'] ?? null,
            'target_start_date' => $validated['target_start_date'] ?? null,
            'target_completion_date' => $validated['target_completion_date'] ?? null,
            'descriptive_summary' => $validated['descriptive_summary'] ?? null,
            'prqa_byProgram' => $validated['prqa_byProgram'] ?? null,
            'user_department' => $validated['user_department'] ?? null,
            'user_role_responsibility' => $validated['user_role_responsibility'] ?? null,
            'cooperating_agency_id' => $validated['cooperating_agency_id'] ?? null,
            'program_id' => $validated['program_id'] ?? null,
            'program_type' => $validated['program_type'] ?? null,
            'type_of_project' => isset($validated['type_of_project']) ? (int)$validated['type_of_project'] : 0,
            'overall_summary' => $validated['overall_summary'] ?? null,
            'current_status' => 1,
            'date_submitted' => now(),
            'created_at' => now(),
        ]);

        $component->proposal_code = $this->generateProposalCode(
            $component->call_proposal_id,
            $component->proposal_type,
            $component->concept_id
        );

        $component->save();

        return $component;
    }

    public function updateComponentProject(array $validated)
    {

        $component = ConceptProposal::where('concept_id', $validated['concept_id'])->first();

        if (!$component) {
            throw new \Exception('Component project not found.');
        }

        // Only update details if present (at least one known field)
        $updatableFields = [
            'submission_id', 'user_id', 'call_proposal_id', 'proposal_type', 'proposal_classification',
            'public_title', 'pillars_id', 'pareas_id', 'target_start_date', 'target_completion_date',
            'descriptive_summary', 'prqa_byProgram', 'user_department', 'user_role_responsibility',
            'cooperating_agency_id', 'program_id', 'program_type', 'type_of_project','overall_summary', 'current_status'
        ];

        $fieldsToUpdate = [];
        foreach ($updatableFields as $field) {
            if (array_key_exists($field, $validated)) {
                $fieldsToUpdate[$field] = $validated[$field];
            }
        }

        if (!empty($fieldsToUpdate)) {
            $component->update($fieldsToUpdate);
        }

        // Conditionally update site_of_implementations
        if (!empty($validated['site_of_implementations'])) {
            DB::table('utxvj_pm_submission_implementation_sites')
                ->where('concept_id', $component->concept_id)
                ->delete();

            foreach ($validated['site_of_implementations'] as $site) {
                DB::table('utxvj_pm_submission_implementation_sites')->insert([
                    'concept_id' => $component->concept_id,
                    'submission_id' => $component->submission_id,
                    'site' => $site['site'] ?? null,
                    'country_id' => $site['country_id'] ?? null,
                    'region_id' => $site['country_id'] == 177 ? $site['region_id'] ?? null : null,
                    'province_id' => $site['country_id'] == 177 ? $site['province_id'] ?? null : null,
                    'municipality_id' => $site['country_id'] == 177 ? $site['municipality_id'] ?? null : null,
                    'barangay_id' => $site['country_id'] == 177 ? $site['barangay_id'] ?? null : null,
                    'foreign_region' => $site['country_id'] != 177 ? $site['foreign_region'] ?? null : null,
                    'foreign_province' => $site['country_id'] != 177 ? $site['foreign_province'] ?? null : null,
                    'foreign_municipality' => $site['country_id'] != 177 ? $site['foreign_municipality'] ?? null : null,
                    'foreign_barangay' => $site['country_id'] != 177 ? $site['foreign_barangay'] ?? null : null,
                ]);
            }
        }

        // Conditionally update LIB entries
        if (!empty($validated['estimated_budgetary'])) {
            DB::table('utxvj_pm_submissions_estimatedbudgetary')
                ->where('concept_id', $component->concept_id)
                ->delete();

            foreach ($validated['estimated_budgetary'] as $row) {
                DB::table('utxvj_pm_submissions_estimatedbudgetary')->insert([
                    'concept_id' => $component->concept_id,
                    'submission_id' => $component->submission_id,
                    'lib_id' => $row['lib_id'] ?? null,
                    'eb_amount' => $row['eb_amount'],
                ]);
            }
        }
        $component->date_submitted = now();
        $component->save();
        return $component;
    }

    public function statusCounts()
    {
        $userId  = auth()->id();
        $roleIds = UserRoles::where('user_id', $userId)->pluck('role_id')->toArray();
        $isAdmin = collect($roleIds)->intersect([1, 3, 5, 8])->isNotEmpty();

        $statuses = Statuses::withCount([
            'submissionStatuses as count' => function ($query) use ($userId, $isAdmin) {
                $query->whereHas('conceptProposal', function ($q) use ($userId, $isAdmin) {
                    if (!$isAdmin) {
                        $q->where(function ($inner) use ($userId) {
                            $inner->where('utxvj_pm_submissions_conceptproposal.user_id', $userId)
                                ->orWhereIn('utxvj_pm_submissions_conceptproposal.reference_id', function ($sub) use ($userId) {
                                    $sub->select('concept_id')
                                        ->from('utxvj_pm_submissions_conceptproposal')
                                        ->where('user_id', $userId);
                                });
                        });
                    }
                });
            }
        ])->get();

        return response()->json($statuses);
    }



    public function status($statusSlug): Response
    {
        
        $userId = auth()->id();
        $roleIds = UserRoles::where('user_id', $userId)->pluck('role_id')->toArray();
        $isAdmin = collect($roleIds)->intersect([1, 3, 5, 8])->isNotEmpty();
        $isRegularUser = collect($roleIds)->contains(2);

        // Special case: Under Evaluation
       if ($statusSlug === 'under-evaluation') {

            $underEvalStatusIds = [4,36,37,38,40,43,45,47,49];

            $proposals = ConceptProposal::with([
                    'program.user.userData',  
                    'cooperatingAgency',
                    'callProposal',
                    'status',
                    'user.userData.institution',
                ])
                ->whereIn('utxvj_pm_submissions_conceptproposal.current_status', $underEvalStatusIds)
                ->when(!$isAdmin, function ($query) use ($userId) {
                    $query->where(function ($q) use ($userId) {

                        // 1. User's own programs + projects
                        $q->where('utxvj_pm_submissions_conceptproposal.user_id', $userId)

                        // 2. OR components belonging to the user's programs
                        ->orWhereIn('utxvj_pm_submissions_conceptproposal.reference_id', function ($sub) use ($userId) {
                            $sub->select('concept_id')
                                ->from('utxvj_pm_submissions_conceptproposal')
                                ->where('user_id', $userId);
                        });
                    });
                })

                // ORDER: programs first → components sorted under them
                ->orderByRaw('CASE WHEN reference_id IS NULL THEN 0 ELSE 1 END')
                ->orderBy('reference_id', 'asc')
                ->orderBy('concept_id', 'desc')
                ->get();

            return Inertia::render('Submissions/ConceptStatusList', [
                'statusLabel' => 'Under Evaluation',
                'proposals'   => $proposals,
                'roleId'      => $roleIds,
                'statusId'    => -1,
            ]);
        }


        $slugMap = [
            'not-endorsed'  => 'Not Endorsed',  // REQUIRED
        ];

        // use mapping or fallback to slug itself
        $lookupTitle = $slugMap[$statusSlug] ?? str_replace('-', ' ', ucfirst($statusSlug));

        // ------------------------------
        // FIND STATUS
        // ------------------------------
        $status = Statuses::whereRaw('LOWER(title) = ?', [strtolower($lookupTitle)])->first();

        if (!$status) {
            abort(404, 'Status not found in database');
        }

        $proposals = ConceptProposal::with([
        'program.user.userData',
        'cooperatingAgency',
        'callProposal',
        'status',
        'user.userData.institution',
        ])
        ->where('current_status', $status->status_id)
        ->when(!$isAdmin, function ($query) use ($userId) {
            $query->where(function ($q) use ($userId) {
                $q->where('user_id', $userId)
                ->orWhereIn('reference_id', function ($sub) use ($userId) {
                    $sub->select('concept_id')
                        ->from('utxvj_pm_submissions_conceptproposal')
                        ->where('user_id', $userId);
                });
            });
        })
        ->orderByRaw('CASE WHEN reference_id IS NULL THEN 0 ELSE 1 END')
        ->orderBy('date_submitted', 'desc')
        ->orderBy('concept_id', 'desc')
        ->get();



        return Inertia::render('Submissions/ConceptStatusList', [
            'statusLabel' => $status->title,
            'proposals'   => $proposals,
            'roleId'      => $roleIds,
            'statusId'    => $status->status_id,
        ]);
    }




    public function view($id): Response
    { 
        $userId = auth()->id();
        $roleIds = UserRoles::where('user_id', $userId)->pluck('role_id')->toArray();
        $isAdmin = collect($roleIds)->intersect([1, 3, 5, 8])->isNotEmpty();

        $concept = ConceptProposal::with([
            'program.user.userData',
            'cooperatingAgency',
            'callProposal',
            'status',
            'user.userData.institution',
            'siteOfImplementations',
        ])->findOrFail($id);

        if (!$isAdmin && $concept->user_id !== $userId) {
            // Check if it's a component project and current user is the program leader
            if ($concept->reference_id) {
                $parentConcept = ConceptProposal::find($concept->reference_id);
                if (!$parentConcept || $parentConcept->user_id !== $userId) {
                    abort(403, 'Unauthorized access to proposal.');
                }
            } else {
                abort(403, 'Unauthorized access to proposal.');
            }
        }

        $user = User::with([
            'userData.institution',
            'userProjects.fundingAgency',
            'userProjects.proponentRole'
        ])->find($concept->user_id);

        $userInfo = [
            'id' => $user->id,
            'name' => $user->userData?->first_name . ' ' . $user->userData?->last_name,
            'position' => $user->userData?->designation,
            'institution' => $user->userData?->institution?->title,
            'department' => $user->userData?->department,
            'email' => $user->email,
            'phone' => $user->userData?->mobile,
            'userProjects' => $user->userProjects->map(function ($p) {
                return [
                    'title' => $p->title,
                    'funding_agency' => ['title' => optional($p->fundingAgency)->title],
                    'proponent_role' => ['title' => optional($p->proponentRole)->title],
                ];
            }),
        ];

        $componentProjects = ConceptProposal::with(['user.userData.institution'])
            ->where('reference_id', $concept->concept_id)
            ->get()
            ->map(function ($proj) {
                return [
                    'proposal_type' => $proj->proposal_type,
                    'concept_id' => $proj->concept_id,
                    'title' => $proj->public_title,
                    'leader' => $proj->user?->userData ? implode(' ', array_filter([
                        optional($proj->user->userData->title)->title,
                        $proj->user->userData->first_name,
                        $proj->user->userData->middle_name,
                        $proj->user->userData->last_name,
                        $proj->user->userData->suffix_name,
                    ])) : $proj->user->name,
                    'designation' => optional($proj->user->userData)->designation,
                    'institution' => optional($proj->user->userData->institution)->title,
                     'amount' => EstimatedBudgetary::where('concept_id', $proj->concept_id)->sum('eb_amount'),
                ];
            });

        $estimatedBudgetary = EstimatedBudgetary::where('concept_id', $concept->concept_id)
            ->orderBy('concept_id')
            ->get();

        $totalProgramBudget = null;
        if (in_array($concept->proposal_type, [1, 3, 5])) {
            // If it's a program, sum the budgets of component projects
            $totalProgramBudget = EstimatedBudgetary::whereIn(
                'concept_id',
                ConceptProposal::where('reference_id', $concept->concept_id)->pluck('concept_id')
            )->sum('eb_amount');
        } else {
            // If it's a project, just use its own budget
            $totalProgramBudget = EstimatedBudgetary::where('concept_id', $concept->concept_id)->sum('eb_amount');
        }

        return Inertia::render('Submissions/ConceptView', [
            'concept' => $concept,
            'userInfo' => $userInfo,
            'componentProjects' => $componentProjects,
            'estimatedBudgetary' => $estimatedBudgetary,
            'totalProgramBudget' => $totalProgramBudget, 
            'countries' => Country::select('country_id', 'title')->get(),
            'regions' => Region::select('region_id', 'title')->get(),
            'provinces' => Province::select('province_id', 'title')->get(),
            'municipalities' => Municipality::select('municipality_id', 'title')->get(),
            'barangays' => Barangay::select('barangay_id', 'title')->get(),
        ]);
    }


    public function getEstimatedBudgetary($concept_id)
    {
        $budget = EstimatedBudgetary::where('concept_id', $concept_id)
            ->orderBy('concept_id')
            ->get();

        return response()->json($budget);
    }

    public function getUserInfo($concept_id)
    {
        $concept = ConceptProposal::with('user.userData')->find($concept_id);

        if (!$concept || !$concept->user) {
            return response()->json(['error' => 'User not found'], 404);
        }

        $user = $concept->user;
        $data = $user->userData;

         // Lookup agency title
        $agencyTitle = null;
        if ($data && $data->institution_id) {
            $agency = Agencies::find($data->institution_id); // or Institution::find()
            $agencyTitle = $agency ? $agency->title : $data->institution_id;
        }

        return response()->json([
            'user_id' => $user->id, 
            'name' => trim("{$data->first_name} {$data->middle_name} {$data->last_name} {$data->suffix_name}"),
            'sex' => $data->gender == 1 ? 'Male' : 'Female',
            'organization' => $agencyTitle ??  ($data->institution_id ?: 'N/A'),
        ]);
    }

    public function saveComponentLIB(Request $request)
    {
        $request->validate([
            'concept_id' => 'required|integer',
            'submission_id' => 'nullable|integer',
            'estimated_budgetary_years' => 'required|array',
            'estimated_budgetary_years.*.year' => 'required|integer|min:1',
        ]);

        $concept_id = (int) $request->input('concept_id');
        $submission_id = $request->input('submission_id');

        // Clear existing rows for this child component
        DB::table('utxvj_pm_submissions_estimatedbudgetary')
            ->where('concept_id', $concept_id)
            ->delete();

        $now = Carbon::now(); 
        // Build inserts
        $rows = [];
        foreach ($request->input('estimated_budgetary_years', []) as $budget) {
            $rows[] = [
                'concept_id'   => $concept_id,
                'lib_id'       => null,
                'submission_id'=> $submission_id,
                'year_no'       => (int) $budget['year'], 
                'eb_amount'    => $budget['eb_amount'] ?? 0,
                'created_at'     => $now,  
            ];
        }

        if (!empty($rows)) {
            DB::table('utxvj_pm_submissions_estimatedbudgetary')->insert($rows);
        }

        // 👇 compute fresh total in SQL (no type issues)
        $total = (float) DB::table('utxvj_pm_submissions_estimatedbudgetary')
            ->where('concept_id', $concept_id)
            ->sum('eb_amount');

        return response()->json([
            'success' => true,
            'concept_id' => $concept_id,
            'computedAmount' => $total,
            'saved_rows' => count($rows),
        ]);
    }


    public function indexSupplementaryFiles($concept)
    {
        $rows = DB::table('utxvj_pm_submissions_concept_files')
            ->where('concept_id', (int) $concept)
            ->orderByDesc('date_uploaded')
            ->get();

        $files = $rows->map(function ($f) {
            $dir  = "concept_files/concept_{$f->concept_id}";
            $path = "{$dir}/{$f->title}";

            $publicUrl = null;
            if (Storage::disk('public')->exists($path)) {
                $base = rtrim(config('filesystems.disks.public.url', asset('storage')), '/');
                $publicUrl = $base . '/' . ltrim($path, '/');
            }

            return [
                'concept_file_id' => $f->concept_file_id,
                'concept_id'      => $f->concept_id,
                'title'           => $f->title,
                'title_orig'      => $f->title_orig,
                'type'            => $f->type,
                'size'            => (int) $f->size,
                'date_uploaded'   => $f->date_uploaded,
                'public_url'      => $publicUrl,
            ];
        })->values(); 

        return response()->json(['files' => $files]);
    }


    public function downloadSupplementaryFile($conceptFileId)
    {
        $row = DB::table('utxvj_pm_submissions_concept_files')
            ->where('concept_file_id', (int) $conceptFileId)
            ->first();

        if (!$row) {
            return response()->json(['message' => 'Not found'], 404);
        }

        // TODO: add your authorization check here (the current user must be allowed)

        $absPath = storage_path("submissions/{$row->concept_id}/supplementary/{$row->title}");
        if (!File::exists($absPath)) {
            return response()->json(['message' => 'File not found on server'], 404);
        }

        // Use original filename if present; fallback to stored filename
        $downloadName = $row->title_orig ?: $row->title;

        return response()->download($absPath, $downloadName, [
            // force a download; set content-type if you want (PDF)
            'Content-Type' => 'application/pdf',
            'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
            'Pragma' => 'no-cache',
        ]);
    }

    public function getComponentProjectsByConcept($conceptId)
    {
        $rows = DB::table('utxvj_pm_submissions_conceptproposal as c')
            ->leftJoin('users as u', 'u.id', '=', 'c.user_id') // or adjust if full_name is in user_data
            ->where('c.reference_id', (int) $conceptId)
            ->orderBy('c.concept_id', 'asc')
            ->get([
                'c.concept_id',
                'c.reference_id',
                'c.public_title',
                'c.target_start_date',
                'c.target_completion_date',
                'c.cooperating_agency_id',
                'c.pillars_id',
                'c.pareas_id',
                'c.user_department',
                'c.user_role_responsibility',
                'c.program_id',
                'c.program_type',
                'c.overall_summary',
                'c.user_id',
                 'c.type_of_project', 
                 'c.descriptive_summary',
                'u.name as full_name', // or 'u.full_name' or from user_data table
            ]);

        $projects = [];

        foreach ($rows as $r) {
            $sites = DB::table('utxvj_pm_submission_implementation_sites')
                ->where('concept_id', $r->concept_id)
                ->get([
                    'site',
                    'country_id','region_id','province_id','municipality_id','barangay_id',
                    'foreign_region','foreign_province','foreign_municipality','foreign_barangay',
                ]);

            $estimatedBudgetary = DB::table('utxvj_pm_submissions_estimatedbudgetary')
                ->where('concept_id', $r->concept_id)
                ->get(['concept_id','submission_id','eb_amount','lib_id']);

            $totalAmount = (float) DB::table('utxvj_pm_submissions_estimatedbudgetary')
                ->where('concept_id', $r->concept_id)
                ->sum('eb_amount');

            $projects[] = [
                'concept_id'         => $r->concept_id,
                'reference_id'       => $r->reference_id,
                'title'              => $r->public_title,
                'startDate'          => $r->target_start_date,
                'endDate'            => $r->target_completion_date,
                'computedAmount'     => $totalAmount,
                'estimatedBudgetary' => $estimatedBudgetary,
                'institution_id'     => $r->cooperating_agency_id,
                'selectedPillar'     => $r->pillars_id,
                'selectedThemes'     => $r->pareas_id,
                'department'         => $r->user_department,
                'agency_role_responsibility' => $r->user_role_responsibility,
                'program_id'         => $r->program_id,
                'program_type'       => $r->program_type,
                'proposalSummary'    => $r->overall_summary,
                'site_of_implementations' => $sites,
                'user_id' => $r->user_id,
                'full_name' => $r->full_name,
                'type_of_project' => (int) $r->type_of_project,
                'descriptive_summary' => $r->descriptive_summary,

            ];
        }

        return response()->json(['projects' => $projects]);
    }

    // GET /api/concept/{concept}/component-projects/{project}
    public function getSingleComponentProject($conceptId, $projectId)
    {
        $r = DB::table('utxvj_pm_submissions_conceptproposal')
            ->where('concept_id', (int) $conceptId)
            ->where('concept_id', (int) $projectId)
            ->first([
                'concept_id',
                'title',
                'start_date',
                'end_date',
                'amount',
                // add any other fields you need to prefill the edit form
            ]);

        if (!$r) {
            return response()->json(['message' => 'Not found'], 404);
        }

        $project = [
            'title'       => $r->title,
            'startDate'   => $r->start_date,
            'endDate'     => $r->end_date,
            'amount'      => (float) $r->amount,
        ];

        return response()->json(['project' => $project]);
    }

    // DELETE /api/concept/{concept}/component-projects/{project}
    public function deleteComponentProject($conceptId, $projectId)
    {
        $deleted = DB::table('utxvj_pm_submissions_conceptproposal')
            ->where('concept_id', (int) $projectId) 
            ->where('reference_id', (int) $conceptId) 
            ->delete();

        if (!$deleted) {
            return response()->json(['deleted' => false, 'message' => 'Not found or already deleted'], 404);
        }

        return response()->json(['deleted' => true]);
    }


    // ConceptSubmissionsController.php
    public function getComponentLIB($conceptId)
    {
        $rows = DB::table('utxvj_pm_submissions_estimatedbudgetary')
            ->where('concept_id', (int) $conceptId)
            ->orderBy('concept_lib', 'asc') // or by created_at if you prefer
            ->get(['concept_lib', 'lib_id', 'submission_id', 'concept_id', 'eb_amount', 'created_at']);

        $total = (float) DB::table('utxvj_pm_submissions_estimatedbudgetary')
            ->where('concept_id', (int) $conceptId)
            ->sum('eb_amount');

        return response()->json([
            'estimatedBudgetary' => $rows,
            'computedAmount' => $total,
        ]);
    }

    public function edit($id): Response
    {
        return $this->add($id);
    }

    public function getConceptDetails($conceptId)
    {
        $concept = ConceptProposal::where('concept_id', $conceptId)->first();

        if (!$concept) {
            return response()->json(['message' => 'Concept not found'], 404);
        }

        $sites = DB::table('utxvj_pm_submission_implementation_sites')
            ->where('concept_id', $conceptId)
            ->get();

        $budget = DB::table('utxvj_pm_submissions_estimatedbudgetary')
            ->where('concept_id', $conceptId)
            ->sum('eb_amount');

        return response()->json([
            'concept_id' => $concept->concept_id,
            'call_proposal_id' => $concept->call_proposal_id,
            'proposal_type' => $concept->proposal_type,
            'proposal_classification' => $concept->proposal_classification,
            'public_title' => $concept->public_title,
            'target_start_date' => $concept->target_start_date,
            'target_completion_date' => $concept->target_completion_date,
            'descriptive_summary' => $concept->descriptive_summary,
            'prqa_byProgram' => $concept->prqa_byProgram,
            'pillars_id' => $concept->pillars_id,
            'pareas_id' => $concept->pareas_id,
            'user_department' => $concept->user_department,
            'user_role_responsibility' => $concept->user_role_responsibility,
            'cooperating_agency_id' => $concept->cooperating_agency_id,
            'country_id' => $concept->country_id,
            'site_of_implementations' => $sites,
            'estimated_budgetary' => $budget,
            'project_type' => $concept->project_type
        ]);
    }

    public function endorsedConceptsFull(Request $request)
    {
        $userId = auth()->id();
        if (!$userId) {
            return response()->json(['message' => 'Unauthenticated'], 401);
        }

        $currentSubmission = null;
        $allowedConceptId = null;

        if ($request->has('submission_id')) {
            $currentSubmission = Submissions::select('concept_id')->find($request->input('submission_id'));
            $allowedConceptId = $currentSubmission?->concept_id;
        }

        // Get all concept_ids that already have a submission entry
        $existingSubmissionConceptIds = DB::table('utxvj_pm_submissions')
            ->whereNotNull('concept_id')
            ->pluck('concept_id')
            ->filter(function ($id) use ($allowedConceptId) {
                // Keep allowedConceptId (if editing), exclude others
                return $id != $allowedConceptId;
            });

        // Get all endorsed concepts for the current user (status_id = 53)
        $concepts = ConceptProposal::with([
            'program.user.userData',
            'cooperatingAgency',
            'callProposal',
            'status',
            'user.userData.institution',
            'siteOfImplementations',
        ])
        ->where('current_status', 53)
        ->where('user_id', $userId)
        ->whereNull('reference_id') // exclude component projects
        ->where(function ($query) use ($existingSubmissionConceptIds, $allowedConceptId) {
            if ($allowedConceptId) {
                // 🔥 Editing existing submission — include its linked concept
                $query->where(function ($sub) use ($existingSubmissionConceptIds, $allowedConceptId) {
                    $sub->whereNotIn('concept_id', $existingSubmissionConceptIds)
                        ->orWhere('concept_id', $allowedConceptId);
                });
            } else {
                // 🆕 Creating new submission — only unlinked ones
                $query->whereNull('submission_id')
                    ->whereNotIn('concept_id', $existingSubmissionConceptIds);
            }
        })


        ->get();

        if ($concepts->isEmpty()) {
            return response()->json([]);
        }

        $conceptIds = $concepts->pluck('concept_id');

        // Prefetch all component projects for these parents
        $componentProjects = ConceptProposal::with(['user.userData.institution'])
            ->whereIn('reference_id', $conceptIds)
            ->get();

        $childConceptIds = $componentProjects->pluck('concept_id');

        // Prefetch budget totals per concept (parents + children)
        $budgetTotals = EstimatedBudgetary::selectRaw('concept_id, SUM(eb_amount) as total')
            ->whereIn('concept_id', $conceptIds->merge($childConceptIds))
            ->groupBy('concept_id')
            ->pluck('total', 'concept_id');

        // Prefetch detailed estimated budget rows per parent concept (if you need them)
        $estimatedRows = EstimatedBudgetary::whereIn('concept_id', $conceptIds)
            ->orderBy('concept_id')
            ->get()
            ->groupBy('concept_id');

        // Group component projects by parent
        $componentsByParent = $componentProjects->groupBy('reference_id')->map(function ($list) use ($budgetTotals) {
            return $list->map(function ($proj) use ($budgetTotals) {
                return [
                    'proposal_type' => $proj->proposal_type,
                    'concept_id'  => $proj->concept_id,
                    'title'       => $proj->public_title,
                    'leader'      => $proj->user?->userData ? implode(' ', array_filter([
                        optional($proj->user->userData->title)->title,
                        $proj->user->userData->first_name,
                        $proj->user->userData->middle_name,
                        $proj->user->userData->last_name,
                        $proj->user->userData->suffix_name,
                    ])) : $proj->user->name,
                    'designation' => optional($proj->user->userData)->designation,
                    'institution' => optional($proj->user->userData->institution)->title,
                    'amount'      => (float) ($budgetTotals[$proj->concept_id] ?? 0),
                ];
            });
        });

        // Build payload per concept (matches fields you use in view())
        $payload = $concepts->map(function ($concept) use ($componentsByParent, $estimatedRows, $budgetTotals) {
            // user info (same format as your view())
            $user = $concept->user; // already eager-loaded
            $userInfo = [
                'id'          => $user->id,
                'name'        => $user->userData?->first_name . ' ' . $user->userData?->last_name,
                'position'    => $user->userData?->designation,
                'institution' => $user->userData?->institution?->title,
                'department'  => $user->userData?->department,
                'email'       => $user->email,
                'phone'       => $user->userData?->mobile,
                'userProjects'=> $user->userProjects?->map(function ($p) {
                    return [
                        'title'          => $p->title,
                        'funding_agency' => ['title' => optional($p->fundingAgency)->title],
                        'proponent_role' => ['title' => optional($p->proponentRole)->title],
                    ];
                }) ?? collect(),
            ];

            // total program/project budget
            if (in_array($concept->proposal_type, [1, 3, 5])) {
                // Sum of all components for programs
                $childTotals = ($componentsByParent[$concept->concept_id] ?? collect())
                    ->sum(fn ($p) => (float) $p['amount']);
                $totalProgramBudget = (float) $childTotals;
            } else {
                // Project: just its own budget
                $totalProgramBudget = (float) ($budgetTotals[$concept->concept_id] ?? 0);
            }

            return [
                'concept'             => $concept, // full model with eager relations
                'userInfo'            => $userInfo,
                'componentProjects'   => $componentsByParent[$concept->concept_id] ?? collect(),
                'estimatedBudgetary'  => $estimatedRows[$concept->concept_id] ?? collect(),
                'totalProgramBudget'  => $totalProgramBudget,
                // 'countries'     => Country::select('country_id','title')->get(),
                // 'regions'       => Region::select('region_id','title')->get(),
                // 'provinces'     => Province::select('province_id','title')->get(),
                // 'municipalities'=> Municipality::select('municipality_id','title')->get(),
                // 'barangays'     => Barangay::select('barangay_id','title')->get(),
            ];
        })->values();

        return response()->json($payload);
    }

    public function checkSubmission($id) {
        $submission = Submissions::where('concept_id', $id)->first();
        return response()->json([
            'submission_id' => $submission?->submission_id,
        ]);
    }

    private function getConceptStatuses($conceptId)
    {
        return SubmissionStatuses::with(['user', 'status', 'transition'])
            ->where('concept_id', $conceptId) // 👈 switched from submission_id
            ->orderBy('date_created', 'asc')
            ->get()
            ->map(function ($status) {
                return [
                    'submission_status_id' => $status->submission_status_id,
                    'transition_id'        => $status->transition_id,
                    'transition_title'     => optional($status->transition)->title_past,
                    'user_id'              => $status->user_id,
                    'updated_by'           => optional($status->user)->name ?? 'System-Updated',
                    'date_created'         => $status->date_created,
                    'date_actual'          => $status->date_actual,
                    'evaluation_level'     => $status->evaluation_level,
                    'remarks'              => $status->remarks,
                    'status'               => optional($status->status)->title,
                    'legend'               => optional($status->status)->legend,
                ];
            });
    }

    public function getConceptStatusesApi($conceptId)
    {
        try {
            $statuses = $this->getConceptStatuses($conceptId);
            return response()->json($statuses);
        } catch (\Throwable $e) {
            \Log::error('Failed to get concept statuses', ['concept_id' => $conceptId, 'error' => $e->getMessage()]);
            return response()->json(['error' => 'Unable to fetch statuses.'], 500);
        }
    }


    public function export(Request $request)
    {
        $conceptId = (int) $request->query('id');
        abort_if(!$conceptId, 404, 'Missing concept id');

        $concept = ConceptProposal::with([
            'user.userData.institution',
            'program.user.userData.institution',
            'callProposal',
            'cooperatingAgency',
            'siteOfImplementations.country',
            'siteOfImplementations.region',
            'siteOfImplementations.province',
            'siteOfImplementations.municipality',
            'siteOfImplementations.barangay',
        ])->findOrFail($conceptId);

        $allowed = [40, 53, 45];
        $statusId = (int) ($concept->status_id ?? $concept->current_status ?? 0);

        abort_if(!in_array($statusId, $allowed, true),403,'Export is only allowed when the proposal is Forwarded to Council, In-progress, or Endorsed.');


        // Masterlists (for mapping / fallback)
        $countries = Country::select('country_id', 'title')->get();
        $regions = Region::select('region_id', 'title')->get();
        $provinces = Province::select('province_id', 'title')->get();
        $municipalities = Municipality::select('municipality_id', 'title')->get();
        $barangays = Barangay::select('barangay_id', 'title')->get();

        // Same as Concept view()
        $estimatedBudgetary = EstimatedBudgetary::where('concept_id', $concept->concept_id)->get();
        $totalEstimatedBudget = (float) $estimatedBudgetary->sum('eb_amount');

        // COMPONENT PROJECTS for PROGRAM (reference_id = parent concept_id)
        $componentProjects = ConceptProposal::with(['user.userData.institution', 'user.userData.title'])
            ->where('reference_id', $concept->concept_id)
            ->get()
            ->map(function ($proj) {
                return [
                    'proposal_type' => $proj->proposal_type,
                    'concept_id'    => $proj->concept_id,
                    'title'         => $proj->public_title,
                    'leader'        => $proj->user?->userData ? implode(' ', array_filter([
                        optional($proj->user->userData->title)->title,
                        $proj->user->userData->first_name,
                        $proj->user->userData->middle_name,
                        $proj->user->userData->last_name,
                        $proj->user->userData->suffix_name,
                    ])) : ($proj->user?->name ?? '—'),
                    'designation'   => optional($proj->user?->userData)->designation,
                    'institution'   => optional($proj->user?->userData?->institution)->title,
                    'amount'        => (float) EstimatedBudgetary::where('concept_id', $proj->concept_id)->sum('eb_amount'),
                ];
            });

        // PROGRAM TOTAL = sum of component budgets
        $totalProgramBudget = 0.0;
        if (in_array((int) $concept->proposal_type, [1, 3, 5])) {
            $componentIds = ConceptProposal::where('reference_id', $concept->concept_id)->pluck('concept_id');
            $totalProgramBudget = (float) EstimatedBudgetary::whereIn('concept_id', $componentIds)->sum('eb_amount');
        } else {
            $totalProgramBudget = (float) EstimatedBudgetary::where('concept_id', $concept->concept_id)->sum('eb_amount');
        }

        $user = User::with([
            'userData.institution',
            'userProjects.fundingAgency',
            'userProjects.proponentRole',
        ])->find($concept->user_id);

        $userInfo = [
            'id' => $user->id,
            'name' => $user->userData?->first_name . ' ' . $user->userData?->last_name,
            'position' => $user->userData?->designation,
            'institution' => $user->userData?->institution?->title,
            'department' => $user->userData?->department,
            'email' => $user->email,
            'phone' => $user->userData?->mobile,
            'userProjects' => $user->userProjects->map(function ($p) {
                return [
                    'title' => $p->title,
                    'funding_agency' => ['title' => optional($p->fundingAgency)->title],
                    'proponent_role' => ['title' => optional($p->proponentRole)->title],
                ];
            })->values()->all(),
        ];


        $filename = 'ConceptProposal-' . ($concept->proposal_code ?? $concept->concept_id) . '.pdf';

        $pdf = Pdf::loadView('pdf.concept-proposal', [
            'concept'              => $concept,
            'userInfo'             => $userInfo, // if you really have this accessor
            'componentProjects'    => $componentProjects,
            'estimatedBudgetary'   => $estimatedBudgetary,
            'totalEstimatedBudget' => $totalEstimatedBudget,
            'totalProgramBudget'   => $totalProgramBudget,
            'countries'            => $countries,
            'regions'              => $regions,
            'provinces'            => $provinces,
            'municipalities'       => $municipalities,
            'barangays'            => $barangays,
        ])->setPaper('a4', 'portrait');

        return $pdf->stream($filename);
    }

   public function disapprove(Request $request)
    {
        $userId = auth()->id();

        // 🔐 role check (same as canDisapprove: 1, 3, 8)
        $roleIds = UserRoles::where('user_id', $userId)->pluck('role_id')->toArray();
        if (!array_intersect($roleIds, [1, 3, 8])) {
            return response()->json(['ok' => false, 'message' => 'Unauthorized'], 403);
        }

        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['numeric'],
        ]);

        $conceptIds = $validated['ids'];

        DB::beginTransaction();
        try {
            // 1) update conceptproposal status
            DB::table('utxvj_pm_submissions_conceptproposal')
                ->whereIn('concept_id', $conceptIds)
                ->update([
                    'current_status' => 15,
                    'updated_at' => now(),
                ]);

            // 2) status history (bulk insert)
            $now = now();
            $rows = [];

            foreach ($conceptIds as $conceptId) {
                $rows[] = [
                    'submission_id' => null,
                    'concept_id' => $conceptId,
                    'status_id' => 15,
                    'date_modified' => $now,
                    'date_actual' => $now,
                    'user_id' => $userId,
                    'round' => 1,
                    'transition_id' => null,
                    'date_created' => $now,
                    'remarks' => 'Disapproved',
                    'agency_status_id' => 3,
                    'agency_status_name' => 'Disapproved',
                    'agency_status_type' => 3,
                    'agency_created_by' => 'SPD Staff',
                    'evaluation_level' => 0,
                    'is_closed' => 0,
                    'is_council_notified' => 0,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            DB::table('utxvj_pm_submission_statuses')->insert($rows);

            DB::commit();

            return response()->json([
                'ok' => true,
                'message' => 'Proposal(s) successfully disapproved.',
            ]);

        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json([
                'ok' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }




    











}
