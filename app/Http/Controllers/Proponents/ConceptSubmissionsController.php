<?php

namespace App\Http\Controllers\Proponents;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use App\Models\User;
use App\Models\ConceptProposal;
use App\Models\CallProposals;
use App\Models\ImplementationSite;
use App\Models\UserRoles;

use Illuminate\Support\Facades\DB;

class ConceptSubmissionsController extends Controller
{
    public function index(): Response
    {
        $userId = auth()->id();
        $roleIds = UserRoles::where('user_id', $userId)->pluck('role_id')->toArray();
        $isAdmin = collect($roleIds)->intersect([1, 3, 5, 8])->isNotEmpty();

        // Base raw status counts
        $rawCounts = ConceptProposal::when(!$isAdmin, function ($query) use ($userId) {
            $query->where('user_id', $userId);
        })
        ->selectRaw('current_status, COUNT(*) as total')
        ->groupBy('current_status')
        ->pluck('total', 'current_status')
        ->toArray();

        $statuses = \App\Models\Statuses::all();

        $keepTitlesLower = collect([
            'New proposal',
            'Received',
            'Returned for revision',
            'Disapproved',
            'Approved',
            'Deferred',
            'Disapproved (review stage)',
            'Referred to other council',
            'Passed for initial review',
            'Referred to council for review',
            'Endorsed for DOST-GIA Funding',
            'Forwarded to council',
            'Approved for COUNCIL-GIA Funding',
            'Approved for DOST-GIA Funding',
            'Draft',
        ])->map(fn($title) => strtolower($title));

        $statusCounts = $statuses->filter(function ($status) use ($keepTitlesLower) {
            return $keepTitlesLower->contains(strtolower($status->title));
        })->map(function ($status) use ($rawCounts) {
            return [
                'id' => $status->status_id,
                'title' => $status->title,
                'count' => $rawCounts[$status->status_id] ?? 0,
            ];
        })->sortBy('title')->values();

        // Special logic for virtual "IN-PROGRESS EVALUATION"
        $inProgressStatusIds = [4, 36, 37, 38, 40, 43, 45, 47, 49];
        $allowedProposalTypes = [2, 4, 6];

        $inProgressCount = ConceptProposal::when(!$isAdmin, function ($query) use ($userId) {
                $query->where('user_id', $userId);
            })
            ->whereIn('current_status', $inProgressStatusIds)
            ->whereIn('proposal_type', $allowedProposalTypes)
            ->count();

        $statusCounts->push([
            'id' => -1,
            'title' => 'IN-PROGRESS EVALUATION',
            'count' => $inProgressCount,
        ]);

        // Return all proposals for the table view (can be filtered per tile click)
        $proposals = ConceptProposal::with(['status', 'program', 'cooperatingAgency', 'callProposal'])
            ->when(!$isAdmin, function ($query) use ($userId) {
                $query->where('user_id', $userId);
            })
            ->get();

        return Inertia::render('Submissions/ConceptList', [
            'statusCounts' => $statusCounts,
            'isAdmin' => $isAdmin,
            'roleIds' => $roleIds,
            'proposals' => $proposals,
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
                'organization' => optional($user->userData->institution)->title,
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

        $componentProjects = $concept
            ? ConceptProposal::where('reference_id', $concept->concept_id)->get()
            : collect();

        

        return Inertia::render('Submissions/Concept', [
            'userInfo' => $userData,
            'allUsers' => $allUsers,
            'concept' => $concept,
            'componentProjects' => $componentProjects->map(function ($proj) {
                $user = User::with('userData')->find($proj->user_id);
            

                return [
                    'concept_id' => $proj->concept_id,
                    'title' => $proj->public_title,
                    'startDate' => $proj->target_start_date,
                    'endDate' => $proj->target_completion_date,
                    'amount' => $proj->estimated_budgetary,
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
                    'site' => [
                        'country' => $proj->country_id,
                        'region' => $proj->region_id,
                        'province' => $proj->province_id,
                        'municipality' => $proj->municipality_id,
                        'barangay' => $proj->barangay_id,
                    ]
                    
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
            'estimated_budgetary' => 'required|numeric',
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
            'pillars_id' => 'nullable|integer',
            'pareas_id' => 'nullable|integer',
            'current_status' => 'nullable|integer'
        ]);

        $proposal = ConceptProposal::create([
            'user_id' => $user->id,
            'public_title' => $data['public_title'],
            'target_start_date' => $data['target_start_date'],
            'target_completion_date' => $data['target_completion_date'],
            'estimated_budgetary' => $data['estimated_budgetary'],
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

    public function save(Request $request)
    {
        $data = $request->validate([
            'concept_id' => 'nullable|integer',
            'submission_id' => 'nullable|integer',
            'user_id' => 'required|integer',
            'call_proposal_id' => 'nullable|integer',
            'proposal_type' => 'nullable|integer',
            'proposal_classification' => 'nullable|integer',
            'public_title' => 'nullable|string',
            'pillars_id' => 'nullable|string',
            'pareas_id' => 'nullable|string',
            'target_start_date' => 'nullable|date',
            'target_completion_date' => 'nullable|date',
            'estimated_budgetary' => 'nullable|numeric',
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
            'current_status' => 'nullable|integer'
        ]);

        $conceptId = $data['concept_id'] ?? null;
        unset($data['concept_id']);
        $data['current_status'] = $data['current_status'] ?? 1;

        $concept = ConceptProposal::updateOrCreate(
            ['concept_id' => $conceptId],
            $data
        );

         $concept->proposal_code = $this->generateProposalCode(
            $concept->call_proposal_id,
            $concept->proposal_type,
            $concept->concept_id
        );
        $concept->save();
        if ($concept->proposal_type != 1 && $concept->proposal_type != 3 && $concept->proposal_type != 5) {
            // Save Site of Implementation
                if (!empty($request->site_of_implementations)) {
                    foreach ($request->site_of_implementations as $site) {
                        $isPH = $site['country_id'] == 177; // 177 = Philippines

                        $siteData = [
                            'concept_id' => $concept->concept_id,
                            'submission_id' => $concept->submission_id ?? null,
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
                            'foreign_district' => !$isPH ? ($site['foreign_district'] ?? null) : null,
                        ];

                        $siteId = DB::table('utxvj_pm_submission_implementation_sites')->insertGetId($siteData);

                        $concept->site_of_implementation_id = $siteId;
                        $concept->save();
                    }

                } else {
                    // Fallback for top-level site values
                    $siteId = DB::table('utxvj_pm_submission_implementation_sites')->insertGetId([
                        'concept_id' => $concept->concept_id,
                        'submission_id' => $concept->submission_id ?? null,
                        'site' => null,
                        'country_id' => $request->country_id,
                        'region_id' => $request->region_id, 
                        'province_id' => $request->province_id,
                        'municipality_id' => $request->municipality_id,
                        'barangay_id' => $request->barangay_id,
                        'foreign_barangay' => null,
                        'foreign_municipality' => null,
                        'foreign_district' => null,
                        'foreign_province' => null,
                        'foreign_region' => null,

                    ]);

                    $concept->site_of_implementation_id = $siteId;
                    $concept->save();
                }
            }



        return response()->json(['success' => true, 'concept_id' => $concept->concept_id]);
    }

    public function saveComponentProject(Request $request)
    {
        $validated = $request->validate([
            'concept_id' => 'nullable|integer',
            'submission_id' => 'nullable|integer',
            'user_id' => 'required|integer',
            'call_proposal_id' => 'nullable|integer',
            'proposal_type' => 'nullable|integer',
            'proposal_classification' => 'nullable|integer',
            'public_title' => 'nullable|string',
            'pillars_id' => 'nullable|string',
            'pareas_id' => 'nullable|string',
            'target_start_date' => 'nullable|date',
            'target_completion_date' => 'nullable|date',
            'estimated_budgetary' => 'nullable|numeric',
            'descriptive_summary' => 'nullable|string',
            'prqa_byProgram' => 'nullable|string',
            'user_department' => 'nullable|string',
            'user_role_responsibility' => 'nullable|string',
            'cooperating_agency_id' => 'nullable|integer',
            'site_of_implementation_id' => 'nullable|integer',
            'program_id' => 'nullable|integer',
            'program_type' => 'nullable|integer',
            'overall_summary' => 'nullable|string',
            'current_status' => 'nullable|integer',
        ]);

        $component = ConceptProposal::create([
            'reference_id' => $validated['concept_id'] ?? null,
            'submission_id' => $validated['submission_id'] ?? null,
            'user_id' => $validated['user_id'],
            'call_proposal_id' => $validated['call_proposal_id'] ?? null,
            'proposal_type' => 2,
            'proposal_classification' => $validated['proposal_classification'] ?? null,
            'public_title' => $validated['public_title'] ?? null,
            'pillars_id' => $validated['pillars_id'] ?? null,
            'pareas_id' => $validated['pareas_id'] ?? null,
            'target_start_date' => $validated['target_start_date'] ?? null,
            'target_completion_date' => $validated['target_completion_date'] ?? null,
            'estimated_budgetary' => $validated['estimated_budgetary'] ?? null,
            'descriptive_summary' => $validated['descriptive_summary'] ?? null,
            'prqa_byProgram' => $validated['prqa_byProgram'] ?? null,
            'user_department' => $validated['user_department'] ?? null,
            'user_role_responsibility' => $validated['user_role_responsibility'] ?? null,
            'cooperating_agency_id' => $validated['cooperating_agency_id'] ?? null,
            'program_id' => $validated['program_id'] ?? null,
            'program_type' => $validated['program_type'] ?? null,
            'overall_summary' => $validated['overall_summary'] ?? null,
            'current_status' => 3,
        ]);

        $component->proposal_code = $this->generateProposalCode(
                    $component->call_proposal_id,
                    $component->proposal_type,
                    $component->concept_id
                );
        $component->save();

       $user = User::with([
            'userData.institution',
            'userProjects.fundingAgency',
            'userProjects.proponentRole',
        ])->find($validated['user_id']);


        if (!empty($request->site_of_implementations)) {
            foreach ($request->site_of_implementations as $site) {
                $isPhilippines = $site['country_id'] == 177;

                $siteData = [
                    'concept_id' => $component->concept_id,
                    'submission_id' => $component->submission_id ?? null,
                    'site' => $site['site'] ?? null,
                    'country_id' => $site['country_id'],

                    // Ensure these are always set (required for DB NOT NULL)
                    'region_id' => null,
                    'province_id' => null,
                    'municipality_id' => null,
                    'barangay_id' => null,
                ];


                if ($isPhilippines) {
                    $siteData['region_id'] = $site['region_id'] ?? null;
                    $siteData['province_id'] = $site['province_id'] ?? null;
                    $siteData['municipality_id'] = $site['municipality_id'] ?? null;
                    $siteData['barangay_id'] = $site['barangay_id'] ?? null;
                } else {
                    $siteData['foreign_region'] = $site['foreign_region'] ?? null;
                    $siteData['foreign_province'] = $site['foreign_province'] ?? null;
                    $siteData['foreign_municipality'] = $site['foreign_municipality'] ?? null;
                    $siteData['foreign_barangay'] = $site['foreign_barangay'] ?? null;
                    $siteData['foreign_district'] = $site['foreign_district'] ?? null;
                }

                $siteId = DB::table('utxvj_pm_submission_implementation_sites')->insertGetId($siteData);

                $component->site_of_implementation_id = $siteId;
                $component->save();
            }

        }



        return response()->json([
            'success' => true,
            'component_id' => $component->concept_id,
            'data' => [
                'concept_id' => $component->concept_id,
                'title' => $component->public_title,
                'startDate' => $component->target_start_date,
                'endDate' => $component->target_completion_date,
                'amount' => $component->estimated_budgetary,
                'proposalSummary' => $component->overall_summary,
                'institution_id' => $component->cooperating_agency_id,
                'agency_role_responsibility' => $component->user_role_responsibility,
                'selectedPillar' => $component->pillars_id,
                'selectedThemes' => $component->pareas_id,

                // User info
                'user_id' => $user->id,
                'selectedUserId' => $user->id,
                'full_name' => $user->userData ? implode(' ', array_filter([
                    optional($user->userData->title)->title,
                    $user->userData->first_name,
                    $user->userData->middle_name,
                    $user->userData->last_name,
                    $user->userData->suffix_name,
                ])) : $user->name,
                'position' => optional($user->userData)->designation,
                'organization' => optional($user->userData->institution)->title,
                'department' => $component->user_department,
                'phone' => optional($user->userData)->mobile,
                'email' => $user->email,

                // R&D Program
                'program_id' => $component->program_id,
                'program_type' => $component->program_type,

                'ongoingProjects' => $user->userProjects->map(function ($p) {
                    return [
                        'title' => $p->title,
                        'agency' => optional($p->fundingAgency)->title,
                        'involvement' => optional($p->proponentRole)->title,
                    ];
                })->toArray(),

                // Site(s) of Implementation
                'sitesOfImplementation' => DB::table('utxvj_pm_submission_implementation_sites')
                    ->where('concept_id', $component->concept_id)
                    ->get()
                    ->map(function ($site) {
                        return [
                            'country' => $site->country_id,
                            'region' => $site->foreign_region ?? null,
                            'province' => $site->foreign_province ?? null,
                            'municipality' => $site->municipality_id,
                            'barangay' => $site->barangay_id,
                        ];
                    }),
            ]
        ]);
    }

    private function generateProposalCode($callProposalId, $proposalType, $conceptId)
    {
        $call = CallProposals::find($callProposalId);
        if (!$call) return null;

        $month = date('m', strtotime($call->start_date));
        $year = date('Y', strtotime($call->start_date));
        $prefix = match ((int)$proposalType) {
            1 => 'A1', 2 => 'A2', 3 => 'B1', 4 => 'B2', 5 => 'C1', 6 => 'C2', 7 => 'D2',
            default => 'XX',
        };
        return "$year-$month-$prefix-{$call->code}-$conceptId";
    }

    public function statusCounts()
    {
        $userId = auth()->id();

        $statuses = \App\Models\Statuses::withCount([
            'submissionStatuses as count' => function ($query) use ($userId) {
                $query->whereHas('conceptProposal', function ($q) use ($userId) {
                    $q->where('user_id', $userId);
                });
            }
        ])->get();

        return response()->json($statuses);
    }

    public function status($status): Response
    {
        $userId = auth()->id();
        $roleIds = UserRoles::where('user_id', $userId)->pluck('role_id')->toArray();
        $isAdmin = collect($roleIds)->intersect([1, 3, 5, 8])->isNotEmpty();

        if ($status == -1) {
            $inProgressStatusIds = [4, 36, 37, 38, 40, 43, 45, 47, 49];
            $allowedProposalTypes = [2, 4, 6];

            $proposals = ConceptProposal::with([
                    'program',
                    'cooperatingAgency',
                    'callProposal',
                    'status',
                    'user.userData'
                ])
                ->when(!$isAdmin, function ($query) use ($userId) {
                    $query->where('user_id', $userId);
                })
                ->whereIn('current_status', $inProgressStatusIds)
                ->whereIn('proposal_type', $allowedProposalTypes)
                ->get();

            $label = 'IN-PROGRESS EVALUATION';
        } else {
            $statusInfo = \App\Models\Statuses::find($status);
            $label = $statusInfo ? $statusInfo->title : 'Unknown';

            $proposals = ConceptProposal::with([
                    'program',
                    'cooperatingAgency',
                    'callProposal',
                    'status',
                    'user.userData'
                ])
                ->when(!$isAdmin, function ($query) use ($userId) {
                    $query->where('user_id', $userId);
                })
                ->where('current_status', $status)
                ->get();
        }

        return Inertia::render('Submissions/ConceptStatusList', [
            'statusLabel' => $status == 3 ? 'Under Evaluation' : $label,
            'proposals' => $proposals,
            'roleId' => $roleIds,
        ]);
    }



   public function view($id): Response
    {
        $userId = auth()->id();
        $roleIds = UserRoles::where('user_id', $userId)->pluck('role_id')->toArray();
        $isAdmin = collect($roleIds)->intersect([1, 3, 5, 8])->isNotEmpty();

        $concept = ConceptProposal::with([
            'program',
            'cooperatingAgency',
            'callProposal',
            'status',
            'user.userData.institution',
        ])->findOrFail($id);

        if (!$isAdmin && $concept->user_id !== $userId) {
            abort(403, 'Unauthorized access to proposal.');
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
                    'concept_id' => $proj->concept_id, 
                    'title' => $proj->public_title,
                    'amount' => $proj->estimated_budgetary,
                    'leader' => $proj->user?->userData ? implode(' ', array_filter([
                        optional($proj->user->userData->title)->title,
                        $proj->user->userData->first_name,
                        $proj->user->userData->middle_name,
                        $proj->user->userData->last_name,
                        $proj->user->userData->suffix_name,
                    ])) : $proj->user->name,
                    'designation' => optional($proj->user->userData)->designation,
                    'institution' => optional($proj->user->userData->institution)->title,
                ];
            });


        return Inertia::render('Submissions/ConceptView', [
            'concept' => $concept,
            'userInfo' => $userInfo,
            'componentProjects' => $componentProjects,
        ]);
    }









}
