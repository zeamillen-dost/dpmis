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
            'evaluation_level'      => 'nullable|integer',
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
                'updated_at'     => now(),
                'last_modified'  => now(),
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
        $step = (int) $request->input('step');
        $proposal_type = $request->input('proposal_type');
        $callId = $request->input('call_proposal_id');
        $now = now(); 
        if ($callId) {
            $this->assertCallIsOpen((int) $callId);
        }

        // Step 1: Initial Basic Setup (for both Project and Program)
        if ($step === 1) {
            $data = $request->validate([
                'concept_id'       => 'nullable|integer',
                'user_id'          => 'required|integer',
                'call_proposal_id' => 'nullable|integer',
                'proposal_type'    => 'required|integer'
            ]);

            // ✅ LOCK call_proposal_id + proposal_type on edit (prevents PCIEERD -> TAPI flip)
            if (!empty($data['concept_id'])) {
                $existing = ConceptProposal::find($data['concept_id']);
                if ($existing) {
                    $data['call_proposal_id'] = $existing->call_proposal_id;
                    $data['proposal_type']    = $existing->proposal_type;
                }
            }

            $concept = ConceptProposal::updateOrCreate(
                ['concept_id' => $data['concept_id'] ?? null],
                [
                    'user_id'                  => $data['user_id'],
                    'call_proposal_id'         => $data['call_proposal_id'],
                    'proposal_type'            => $data['proposal_type'],
                    'proposal_classification'  => 1,
                    'current_status'           => 1,
                    'last_step'                => 1, // ✅ stamp last_step here
                    'last_modified'            => $now, 
                ]
            );

            return response()->json(['success' => true, 'concept_id' => $concept->concept_id]);
        }

        // Step 2: Details + Site(s) of Implementation (differs for Project vs Program)
        if ($step === 2) {

            if (in_array((int)$proposal_type, [1, 3, 5])) { // PROGRAM
                $data = $request->validate([
                    'concept_id'               => 'required|integer',
                    'public_title'             => 'required|string',
                    'target_start_date'        => 'required|date',
                    'target_completion_date'   => 'required|date',
                    'prqa_byProgram'           => 'nullable|string',
                    'user_department'          => 'nullable|string',
                    'user_role_responsibility' => 'nullable|string',
                    'overall_summary'          => 'nullable|string',
                    'type_of_project'          => 'nullable|integer|min:1|max:4',
                ]);

                if ((int)$proposal_type === 3) {
                    $data['program_id']   = null;
                    $data['program_type'] = null;
                }

            } else { // PROJECT
                $data = $request->validate([
                    'concept_id'               => 'required|integer',
                    'public_title'             => 'required|string',
                    'target_start_date'        => 'required|date',
                    'target_completion_date'   => 'required|date',
                    'pillars_id'               => 'nullable|string',
                    'pareas_id'                => 'nullable|string',
                    'descriptive_summary'      => 'nullable|string',
                    'prqa_byProgram'           => 'nullable|string',
                    'user_department'          => 'nullable|string',
                    'user_role_responsibility' => 'nullable|string',
                    'cooperating_agency_id'    => 'nullable|integer',
                    'country_id'               => 'nullable|integer',
                    'site_of_implementation_id'=> 'nullable|integer',
                    'program_id'               => 'nullable|integer|in:1,2',
                    'program_type'             => 'nullable|integer|in:1,2,3,4',
                    'overall_summary'          => 'nullable|string',
                    'current_status'           => 'nullable|integer',
                    'type_of_project'          => 'nullable|integer|min:1|max:4',
                ]);

                if ((int)$proposal_type === 4) {
                    $data['program_id']   = null;
                    $data['program_type'] = null;
                }
            }

            // ✅ Update concept + stamp last_step
            ConceptProposal::where('concept_id', $data['concept_id'])->update(array_merge($data, [
                'last_step' => 2,
                 'last_modified' => $now,
            ]));

            // Save Site(s) of Implementation (shared for project and program)
            $concept_id   = $request->input('concept_id');
            $submission_id = $request->input('submission_id');

            DB::table('utxvj_pm_submission_implementation_sites')
                ->where('concept_id', $concept_id)
                ->delete();

            foreach ($request->input('site_of_implementations', []) as $site) {
                $isPH = ($site['country_id'] ?? null) == 177;

                DB::table('utxvj_pm_submission_implementation_sites')->insert([
                    'concept_id'       => $concept_id,
                    'submission_id'    => $submission_id,
                    'site'             => $site['site'] ?? null,
                    'country_id'       => $site['country_id'] ?? null,
                    'region_id'        => $isPH ? ($site['region_id'] ?? null) : null,
                    'province_id'      => $isPH ? ($site['province_id'] ?? null) : null,
                    'municipality_id'  => $isPH ? ($site['municipality_id'] ?? null) : null,
                    'barangay_id'      => $isPH ? ($site['barangay_id'] ?? null) : null,
                    'foreign_region'        => !$isPH ? ($site['foreign_region'] ?? null) : null,
                    'foreign_province'      => !$isPH ? ($site['foreign_province'] ?? null) : null,
                    'foreign_municipality'  => !$isPH ? ($site['foreign_municipality'] ?? null) : null,
                    'foreign_barangay'      => !$isPH ? ($site['foreign_barangay'] ?? null) : null,
                ]);
            }

            return response()->json(['success' => true]);
        }

        if ($step === 3) {
            $concept_id    = $request->input('concept_id');
            $submission_id = $request->input('submission_id');

            // ✅ Always stamp last_step = 3 even for PROGRAM
            ConceptProposal::where('concept_id', $concept_id)->update([
                'last_step' => 3,
                 'last_modified' => $now,
            ]);

            // PROJECT types: Save Estimated Budget
            if (!in_array((int)$proposal_type, [1, 3, 5])) {

                EstimatedBudgetary::where('concept_id', $concept_id)->delete();

                foreach ($request->input('estimated_budgetary_years', []) as $budget) {
                    EstimatedBudgetary::create([
                        'concept_id'    => $concept_id,
                        'lib_id'        => null,
                        'submission_id' => $submission_id,
                        'year_no'       => (int) ($budget['year'] ?? 0),
                        'eb_amount'     => (float) ($budget['eb_amount'] ?? 0),
                    ]);
                }

                return response()->json(['success' => true]);
            }

            return response()->json(['success' => true]);
        }

        if ($step === 4) {
            DB::beginTransaction();

            $callId = $request->input('call_proposal_id')
                ?? ConceptProposal::where('concept_id', $request->concept_id)
                    ->value('call_proposal_id');

            $this->assertCallIsOpen((int) $callId);

            try {
                $concept_id = $request->input('concept_id');

                // ✅ lock the row so concurrent requests cannot duplicate processing
                $concept = ConceptProposal::with('user')
                    ->where('concept_id', $concept_id)
                    ->lockForUpdate()
                    ->firstOrFail();

                // ✅ if already finally submitted, do nothing
                if ((int) $concept->current_status === 3 && !empty($concept->date_submitted)) {
                    DB::commit();

                    return response()->json([
                        'success' => true,
                        'message' => 'Proposal already submitted.',
                        'already_submitted' => true,
                    ]);
                }

                // ✅ stamp last_step=4 on final
                $concept->last_step = 4;
                $concept->last_modified = $now;

                // 1️⃣ mark as received
                $concept->current_status = 3;
                $concept->date_submitted = now();
                $concept->last_modified = $now;
                $concept->save();

                // ✅ Generate proposal_code ONLY on final submit (status=3)
                if (empty($concept->proposal_code)) {
                    $concept->proposal_code = $this->generateProposalCode(
                        $concept->call_proposal_id,
                        $concept->proposal_type,
                        $concept->concept_id
                    );
                    $concept->last_modified = $now;
                    $concept->save();
                }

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

                    // ✅ Force inherit parent's call_proposal_id ALWAYS
                    $c->call_proposal_id = $concept->call_proposal_id;

                    // ✅ Stamp proposal_code only now (final submit)
                    if (empty($c->proposal_code)) {
                        $c->proposal_code = $this->generateProposalCode(
                            $c->call_proposal_id,
                            $c->proposal_type,
                            $c->concept_id
                        );
                    }

                    // ✅ Tag as submitted
                    $c->current_status = 3;
                    $c->date_submitted = now();

                    // ✅ Also stamp last_step for child so Edit goes to last step
                    $c->last_step = 4;
                    $c->last_modified = $now; // ✅ FIXED: this should be $c, not $concept

                    $c->save();

                    $childCall     = CallProposals::find($c->call_proposal_id);
                    $childAgencyId = $childCall->agency_id ?? $agencyId;

                    if ($childAgencyId) {
                        $this->addToApiTmpQueue($c->concept_id, $childAgencyId);
                    }
                }

                $proposal_code  = $concept->proposal_code ?? 'Concept-' . $concept->concept_id;
                $user = $concept->user;

                $salutation = $user?->salutation ?? $user?->title ?? 'Mr./Ms.';

                $proponentName = trim(implode(' ', array_filter([
                    $user?->first_name ?? null,
                    $user?->middle_name ?? null,
                    $user?->last_name ?? null,
                ])));

                if ($proponentName === '') {
                    $proponentName = trim(($user?->name ?? '') . ' ' . ($user?->surname ?? ''));
                }

                $proponentEmail = $user?->email ?? null;

                $params = [
                    '{$salutation}'    => $salutation,
                    '{$name}'          => $proponentName ?: 'Proponent',
                    '{$proposal_code}' => $proposal_code,
                    '{$title}'         => $concept->public_title,
                    '{$proponent}'     => $proponentName ?: 'N/A',
                    '{$tracking_id}'   => $proposal_code,
                ];

                // ✅ insert "submitted" status only once
                if (!$this->statusAlreadyExists(
                    $concept->concept_id,
                    2,
                    'New Proposal Submitted',
                    'New submitted proposal',
                    1
                )) {
                    $this->saveSubmissionStatus(new Request([
                        'concept_id'         => $concept->concept_id,
                        'status_id'          => 2,
                        'remarks'            => 'New Proposal Submitted',
                        'agency_status_name' => 'New submitted proposal',
                        'agency_status_type' => 1,
                        'user_id'            => $concept->user_id,
                        'round'              => 1,
                    ]), 'concept');
                }

                // ✅ insert "received" status only once
                if (!$this->statusAlreadyExists(
                    $concept->concept_id,
                    3,
                    'Received Concept Proposal',
                    'Received proposal',
                    1
                )) {
                    $this->saveSubmissionStatus(new Request([
                        'concept_id'         => $concept->concept_id,
                        'status_id'          => 3,
                        'remarks'            => 'Received Concept Proposal',
                        'agency_status_name' => 'Received proposal',
                        'agency_status_type' => 1,
                        'user_id'            => 0,
                        'round'              => 1,
                    ]), 'concept');
                }

                DB::commit();

                // ---------- Submission_New (to staff) ----------
                $newTemplate = DB::table('utxvj_pm_emails')->where('email_key', 'Submission_New')->first();
                if ($newTemplate) {
                    $alreadySentToStaff = DB::table('utxvj_pm_submission_messages')
                        ->where('email_id', $newTemplate->email_id)
                        ->where('concept_id', $concept->concept_id)
                        ->where('receiver_role_id', $newTemplate->to_role ?? 3)
                        ->exists();

                    if (!$alreadySentToStaff) {
                        $toStaff = 'pmis@dost.gov.ph';
                        $subject = str_replace(array_keys($params), array_values($params), $newTemplate->subject);
                        $body    = str_replace(array_keys($params), array_values($params), $newTemplate->body);

                        Mail::send('mail.app', [
                            'subject' => $subject,
                            'body' => $body,
                        ], function ($message) use ($toStaff, $subject) {
                            $message->to($toStaff)->subject($subject);
                        });

                        DB::table('utxvj_pm_messages')->insert([
                            'sender_id'     => $concept->user_id,
                            'from'          => $proponentEmail,
                            'to'            => $toStaff,
                            'subject'       => $subject,
                            'body'          => $body,
                            'date_created'  => now(),
                            'date_modefied' => now(),
                            'status'        => 0,
                        ]);

                        DB::table('utxvj_pm_submission_messages')->insert([
                            'email_id'         => $newTemplate->email_id,
                            'concept_id'       => $concept->concept_id,
                            'submission_id'    => null,
                            'sender_role_id'   => 0,
                            'receiver_role_id' => $newTemplate->to_role ?? 3,
                            'status'           => 0,
                        ]);
                    }
                }

                // ---------- Submission_Received (to proponent) ----------
                $receivedTemplate = DB::table('utxvj_pm_emails')->where('email_key', 'Submission_Received')->first();
                if ($receivedTemplate && $proponentEmail) {
                    $alreadySentToProponent = DB::table('utxvj_pm_submission_messages')
                        ->where('email_id', $receivedTemplate->email_id)
                        ->where('concept_id', $concept->concept_id)
                        ->where('receiver_role_id', $receivedTemplate->to_role ?? 2)
                        ->exists();

                    if (!$alreadySentToProponent) {
                        $subject = str_replace(array_keys($params), array_values($params), $receivedTemplate->subject);
                        $body    = str_replace(array_keys($params), array_values($params), $receivedTemplate->body);

                        Mail::send('mail.app', [
                            'subject' => $subject,
                            'body' => $body,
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

                        DB::table('utxvj_pm_submission_messages')->insert([
                            'email_id'         => $receivedTemplate->email_id,
                            'concept_id'       => $concept->concept_id,
                            'submission_id'    => null,
                            'sender_role_id'   => 0,
                            'receiver_role_id' => $receivedTemplate->to_role ?? 2,
                            'status'           => 0,
                        ]);
                    }
                }

                return response()->json(['success' => true]);
            } catch (\Throwable $e) {
                DB::rollBack();
                \Log::error('Proposal submission failed: '.$e->getMessage(), [
                    'file' => $e->getFile(),
                    'line' => $e->getLine()
                ]);

                return response()->json([
                    'success' => false,
                    'message' => 'Something went wrong while submitting proposal.'
                ], 500);
            }
        }
        return response()->json(['error' => 'Invalid step or proposal type'], 400);
    }

    protected function statusAlreadyExists($conceptId, $statusId, $remarks, $agencyStatusName = null, $round = 1)
    {
        $query = SubmissionStatuses::where('concept_id', $conceptId)
            ->where('status_id', $statusId)
            ->where('remarks', $remarks)
            ->where('round', $round);

        if (!is_null($agencyStatusName)) {
            $query->where('agency_status_name', $agencyStatusName);
        }

        return $query->exists();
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

    public function queueConceptToApiTmp(Request $request) //for dost agency call 
    {
        $data = $request->validate([
            'concept_id' => 'required|integer',
            'agency_id'  => 'required|integer',
        ]);

        $concept = DB::table('utxvj_pm_submissions_conceptproposal')
            ->where('concept_id', $data['concept_id'])
            ->first();

        if (!$concept) {
            return response()->json([
                'ok' => false,
                'message' => 'Concept not found.',
            ], 404);
        }

        $this->addToApiTmpQueue($data['concept_id'], $data['agency_id']);

        return response()->json([
            'ok' => true,
            'message' => 'Concept queued successfully.',
            'concept_id' => (int) $data['concept_id'],
            'agency_id' => (int) $data['agency_id'],
            'sending' => 0,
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

        // ✅ normalize step (component screen is usually Step 3)
        $step = isset($data['step']) ? (int) $data['step'] : 3;
        if ($step <= 0) $step = 3;

        // ✅ force last_step so DB will not crash
        $data['last_step'] = $step;

        // ✅ normalize status (default Draft=1 if not provided)
        $data['current_status'] = isset($data['current_status']) ? (int) $data['current_status'] : 1;

        // ✅ your Vue uses estimated_budgetary_years, but updateComponentProject expects estimated_budgetary
        // Map it so update logic will work without changing Vue.
        if (!empty($data['estimated_budgetary_years']) && empty($data['estimated_budgetary'])) {
            $data['estimated_budgetary'] = $data['estimated_budgetary_years'];
        }

        $componentId = $data['concept_id'] ?? null;

        try {
            if ($componentId) {
                $component = $this->updateComponentProject($data);
            } else {
                $component = $this->createComponentProject($data);
            }

            // ✅ sites: keep your relationship version
            $component->siteOfImplementations()->delete();

            foreach ($data['site_of_implementations'] ?? [] as $site) {
                $component->siteOfImplementations()->create([
                    'country_id' => $site['country_id'] ?? null,
                    'region_id' => $site['region_id'] ?? null,
                    'province_id' => $site['province_id'] ?? null,
                    'municipality_id' => $site['municipality_id'] ?? null,
                    'barangay_id' => $site['barangay_id'] ?? null,
                    'foreign_region' => $site['foreign_region'] ?? null,
                    'foreign_province' => $site['foreign_province'] ?? null,
                    'foreign_municipality' => $site['foreign_municipality'] ?? null,
                    'foreign_barangay' => $site['foreign_barangay'] ?? null,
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
        // ✅ Get parent program using reference_id
        $parentId = $validated['reference_id'] ?? null;

        $parentType = null;
        if ($parentId) {
            $parentType = (int) ConceptProposal::where('concept_id', $parentId)->value('proposal_type');
        }

        // ✅ Derive component proposal_type based on PARENT program proposal_type
        $derivedType = match ($parentType) {
            1 => 2,   // R&D Program → R&D Project
            3 => 4,   // Non-R&D Program → Non-R&D Project
            5 => 6,   // Startup Program → Startup Project
            default => 2,
        };

        // ✅ Force the correct component type
        $validated['proposal_type'] = $derivedType;

        // ✅ Step tracking (required by DB)
        $step = isset($validated['step']) ? (int) $validated['step'] : 3;
        if ($step <= 0) $step = 3;

        $component = ConceptProposal::create([
            'reference_id' => $validated['reference_id'] ?? null,
            'submission_id' => $validated['submission_id'] ?? null,
            'user_id' => $validated['user_id'] ?? null,
            'call_proposal_id' => $validated['call_proposal_id'] ?? null,

            'proposal_type' => $validated['proposal_type'],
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

            'type_of_project' => isset($validated['type_of_project']) ? (int) $validated['type_of_project'] : 0,
            'overall_summary' => $validated['overall_summary'] ?? null,

            // ✅ IMPORTANT
            'current_status' => isset($validated['current_status']) ? (int) $validated['current_status'] : 1,
            'last_step' => isset($validated['last_step']) ? (int) $validated['last_step'] : $step,

            'date_submitted' => now(),
            'last_modified' => now(),
            'created_at' => now(),
            
        ]);

        return $component;
    }


    public function updateComponentProject(array $validated)
    {
        $component = ConceptProposal::where('concept_id', $validated['concept_id'])->first();

        if (!$component) {
            throw new \Exception('Component project not found.');
        }

        // ✅ Always derive proposal_type from parent program (reference_id)
        $parentId = $validated['reference_id'] ?? $component->reference_id ?? null;

        $parentType = null;
        if ($parentId) {
            $parentType = (int) ConceptProposal::where('concept_id', $parentId)->value('proposal_type');
        }

        $derivedType = match ($parentType) {
            1 => 2,
            3 => 4,
            5 => 6,
            default => 2,
        };

        $validated['proposal_type'] = $derivedType;

        // ✅ Step tracking
        $step = isset($validated['step']) ? (int) $validated['step'] : 3;
        if ($step <= 0) $step = 3;

        $updatableFields = [
            'submission_id', 'user_id', 'call_proposal_id', 'proposal_classification',
            'public_title', 'pillars_id', 'pareas_id', 'target_start_date', 'target_completion_date',
            'descriptive_summary', 'prqa_byProgram', 'user_department', 'user_role_responsibility',
            'cooperating_agency_id', 'program_id', 'program_type', 'type_of_project', 'overall_summary',
            'current_status',
            'reference_id',
            'last_step', // ✅ allow update
        ];

        $fieldsToUpdate = [];
        foreach ($updatableFields as $field) {
            if (array_key_exists($field, $validated)) {
                $fieldsToUpdate[$field] = $validated[$field];
            }
        }

        // ✅ force proposal_type always
        $fieldsToUpdate['proposal_type'] = $derivedType;
        $fieldsToUpdate['last_modified'] = now(); // ✅ STAMP always

        // ✅ force last_step always
        $fieldsToUpdate['last_step'] = isset($validated['last_step']) ? (int) $validated['last_step'] : $step;

        if (!empty($fieldsToUpdate)) {
            $component->update($fieldsToUpdate);
        }

        // Conditionally update site_of_implementations (your existing DB-table logic)
        if (!empty($validated['site_of_implementations'])) {
            DB::table('utxvj_pm_submission_implementation_sites')
                ->where('concept_id', $component->concept_id)
                ->delete();

            foreach ($validated['site_of_implementations'] as $site) {
                $countryId = $site['country_id'] ?? null;
                $isPH = ((int) $countryId === 177);

                DB::table('utxvj_pm_submission_implementation_sites')->insert([
                    'concept_id' => $component->concept_id,
                    'submission_id' => $component->submission_id,
                    'site' => $site['site'] ?? null,
                    'country_id' => $countryId,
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
                    'eb_amount' => $row['eb_amount'] ?? 0,
                ]);
            }
        }

        $component->last_modified = now();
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
    $userId  = auth()->id();
    $roleIds = UserRoles::where('user_id', $userId)->pluck('role_id')->toArray();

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
            ->where(function ($q) {
                $q->whereNull('utxvj_pm_submissions_conceptproposal.reference_id')
                  ->orWhere('utxvj_pm_submissions_conceptproposal.reference_id', 0)
                  ->orWhere('utxvj_pm_submissions_conceptproposal.reference_id', '');
            })
            ->where('utxvj_pm_submissions_conceptproposal.user_id', $userId)
            ->orderBy('date_submitted', 'desc')
            ->orderBy('concept_id', 'desc')
            ->get();

        return Inertia::render('Submissions/ConceptStatusList', [
            'statusLabel' => 'Under Evaluation',
            'proposals'   => $proposals,
            'roleId'      => $roleIds,
            'statusId'    => -1,
        ]);
    }

    // Special case: Not Endorsed
    if ($statusSlug === 'not-endorsed') {

        $notEndorsedStatusIds = [54, 8, 15, 44];

        $proposals = ConceptProposal::with([
                'program.user.userData',
                'cooperatingAgency',
                'callProposal',
                'status',
                'user.userData.institution',
            ])
            ->whereIn('utxvj_pm_submissions_conceptproposal.current_status', $notEndorsedStatusIds)
            ->where(function ($q) {
                $q->whereNull('utxvj_pm_submissions_conceptproposal.reference_id')
                  ->orWhere('utxvj_pm_submissions_conceptproposal.reference_id', 0)
                  ->orWhere('utxvj_pm_submissions_conceptproposal.reference_id', '');
            })
            ->where('utxvj_pm_submissions_conceptproposal.user_id', $userId)
            ->orderBy('date_submitted', 'desc')
            ->orderBy('concept_id', 'desc')
            ->get();

        return Inertia::render('Submissions/ConceptStatusList', [
            'statusLabel' => 'Not Endorsed',
            'proposals'   => $proposals,
            'roleId'      => $roleIds,
            'statusId'    => -2,
        ]);
    }

    $slugMap = [
        'not-endorsed' => 'Not Endorsed',
    ];

    $lookupTitle = $slugMap[$statusSlug] ?? str_replace('-', ' ', ucfirst($statusSlug));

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
        ->where('utxvj_pm_submissions_conceptproposal.current_status', $status->status_id)
        ->where(function ($q) {
            $q->whereNull('utxvj_pm_submissions_conceptproposal.reference_id')
              ->orWhere('utxvj_pm_submissions_conceptproposal.reference_id', 0)
              ->orWhere('utxvj_pm_submissions_conceptproposal.reference_id', '');
        })
        ->where('utxvj_pm_submissions_conceptproposal.user_id', $userId)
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
        $userId  = auth()->id();
        $roleIds = UserRoles::where('user_id', $userId)->pluck('role_id')->map(fn($v) => (int)$v)->toArray();

        $isAdmin   = collect($roleIds)->intersect([1, 3, 5, 8])->isNotEmpty();
        $isCouncil = collect($roleIds)->intersect([11, 12, 13, 14, 15])->isNotEmpty();

        $concept = ConceptProposal::with([
            'program.user.userData',
            'cooperatingAgency',
            'callProposal',
            'status',
            'user.userData.institution',
            'siteOfImplementations',
        ])->findOrFail($id);

        /**
         * ✅ ACCESS RULES
         * 1) Admin roles [1,3,5,8] can view anything
         * 2) Council roles [11-14] can view ONLY concepts that match their council token in proposal_code
         * 3) Normal users can view ONLY if:
         *    - they own it, OR
         *    - it's a component project and they own the parent program
         */

        // ---- COUNCIL RESTRICTION ----
        if (!$isAdmin && $isCouncil) {
            // role -> council token
            $councilToken =
                in_array(11, $roleIds, true) ? 'NRCP' :
                (in_array(12, $roleIds, true) ? 'PCIEERD' :
                (in_array(13, $roleIds, true) ? 'PCHRD' :
                (in_array(14, $roleIds, true) ? 'PCAARRD' : 
                  (in_array(15, $roleIds, true) ? 'TAPI' : null))));

            // must be a concept + must match token: CP-%-%-%-NRCP-%
            $code = (string) ($concept->proposal_code ?? '');

            $allowed = $councilToken
                && str_starts_with($code, 'CP-')
                && stripos($code, "-{$councilToken}-") !== false;

            if (!$allowed) {
                abort(403, 'Unauthorized access to proposal.');
            }
        }

        // ---- NORMAL USER RESTRICTION ----
        if (!$isAdmin && !$isCouncil && (int)$concept->user_id !== (int)$userId) {
            // Check if it's a component project and current user is the program leader
            if ($concept->reference_id) {
                $parentConcept = ConceptProposal::find($concept->reference_id);
                if (!$parentConcept || (int)$parentConcept->user_id !== (int)$userId) {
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
            'id' => $user?->id,
            'name' => trim(($user?->userData?->first_name ?? '') . ' ' . ($user?->userData?->last_name ?? '')),
            'position' => $user?->userData?->designation,
            'institution' => $user?->userData?->institution?->title,
            'department' => $user?->userData?->department,
            'email' => $user?->email,
            'phone' => $user?->userData?->mobile,
            'userProjects' => $user
                ? $user->userProjects->map(function ($p) {
                    return [
                        'title' => $p->title,
                        'funding_agency' => [
                            'title' => optional($p->fundingAgency)->title,
                        ],
                        'proponent_role' => [
                            'title' => optional($p->proponentRole)->title,
                        ],
                        'project_status' => $p->project_status,
                        'project_status_id' => (int) ($p->project_status ?? 0),
                    ];
                })->values()
                : collect(),
        ];

        $componentProjects = ConceptProposal::with(['user.userData.institution'])
            ->where('reference_id', $concept->concept_id)
            ->get()
            ->map(function ($proj) {
                $projectUser = $proj->user;
                $userData = $projectUser?->userData;

                $leader = '—';

                if ($userData) {
                    $leader = trim(implode(' ', array_filter([
                        optional($userData->title)->title ?? null,
                        $userData->first_name ?? null,
                        $userData->middle_name ?? null,
                        $userData->last_name ?? null,
                        $userData->suffix_name ?? null,
                    ])));
                } elseif ($projectUser) {
                    $leader = $projectUser->name ?? '—';
                }

                return [
                    'proposal_type' => $proj->proposal_type,
                    'concept_id' => $proj->concept_id,
                    'title' => $proj->public_title,
                    'leader' => $leader ?: '—',
                    'designation' => $userData?->designation ?? '—',
                    'institution' => $userData?->institution?->title ?? '—',
                    'amount' => EstimatedBudgetary::where('concept_id', $proj->concept_id)->sum('eb_amount'),
                ];
            })->values();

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

        $ENDORSED_STATUS = 53;
        $NOT_ENDORSED_STATUS = 54;
        $PROGRAM_TYPES = [1, 3, 5];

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
                return $id != $allowedConceptId;
            });

        $concepts = ConceptProposal::with([
            'program.user.userData',
            'cooperatingAgency',
            'callProposal',
            'status',
            'user.userData.institution',
            'siteOfImplementations',
        ])
        ->where('user_id', $userId)
        ->whereNull('reference_id') // top-level only, exclude components
        ->where(function ($query) use ($ENDORSED_STATUS, $NOT_ENDORSED_STATUS, $PROGRAM_TYPES) {
            $query
                // ✅ normal endorsed concepts/projects/programs
                ->where('current_status', $ENDORSED_STATUS)

                // ✅ also include NOT ENDORSED parent PROGRAMS
                //    BUT only if they have at least one ENDORSED child component
                ->orWhere(function ($sub) use ($NOT_ENDORSED_STATUS, $ENDORSED_STATUS, $PROGRAM_TYPES) {
                    $sub->where('current_status', $NOT_ENDORSED_STATUS)
                        ->whereIn('proposal_type', $PROGRAM_TYPES)
                        ->whereExists(function ($exists) use ($ENDORSED_STATUS) {
                            $exists->select(DB::raw(1))
                                ->from('utxvj_pm_submissions_conceptproposal as child')
                                ->whereColumn(
                                    'child.reference_id',
                                    'utxvj_pm_submissions_conceptproposal.concept_id'
                                )
                                ->where('child.current_status', $ENDORSED_STATUS);
                        });
                });
        })
        ->where(function ($query) use ($existingSubmissionConceptIds, $allowedConceptId) {
            if ($allowedConceptId) {
                $query->where(function ($sub) use ($existingSubmissionConceptIds, $allowedConceptId) {
                    $sub->whereNotIn('concept_id', $existingSubmissionConceptIds)
                        ->orWhere('concept_id', $allowedConceptId);
                });
            } else {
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
        $componentProjects = ConceptProposal::with([
            'user.userData.institution',
            'status',
        ])
        ->whereIn('reference_id', $conceptIds)
        ->get();

        $childConceptIds = $componentProjects->pluck('concept_id');

        // Prefetch budget totals per concept (parents + children)
        $budgetTotals = EstimatedBudgetary::selectRaw('concept_id, SUM(eb_amount) as total')
            ->whereIn('concept_id', $conceptIds->merge($childConceptIds))
            ->groupBy('concept_id')
            ->pluck('total', 'concept_id');

        // Prefetch detailed estimated budget rows per parent concept
        $estimatedRows = EstimatedBudgetary::whereIn('concept_id', $conceptIds)
            ->orderBy('concept_id')
            ->get()
            ->groupBy('concept_id');

        // Group component projects by parent
        $componentsByParent = $componentProjects->groupBy('reference_id')->map(function ($list) use ($budgetTotals) {
            return $list->map(function ($proj) use ($budgetTotals) {
                return [
                    'proposal_type'  => $proj->proposal_type,
                    'concept_id'     => $proj->concept_id,
                    'submission_id'  => $proj->submission_id,
                    'current_status' => $proj->current_status,
                    'status_title'   => optional($proj->status)->title,
                    'title'          => $proj->public_title,
                    'leader'         => $proj->user?->userData ? implode(' ', array_filter([
                        optional($proj->user->userData->title)->title,
                        $proj->user->userData->first_name,
                        $proj->user->userData->middle_name,
                        $proj->user->userData->last_name,
                        $proj->user->userData->suffix_name,
                    ])) : $proj->user->name,
                    'designation'    => optional($proj->user->userData)->designation,
                    'institution'    => optional($proj->user->userData->institution)->title,
                    'amount'         => (float) ($budgetTotals[$proj->concept_id] ?? 0),
                ];
            });
        });

        $payload = $concepts->map(function ($concept) use (
            $componentsByParent,
            $estimatedRows,
            $budgetTotals,
            $ENDORSED_STATUS,
            $NOT_ENDORSED_STATUS
        ) {
            $user = $concept->user;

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

            $componentList = $componentsByParent[$concept->concept_id] ?? collect();

            if (in_array($concept->proposal_type, [1, 3, 5])) {
                $childTotals = $componentList->sum(fn ($p) => (float) $p['amount']);
                $totalProgramBudget = (float) $childTotals;
            } else {
                $totalProgramBudget = (float) ($budgetTotals[$concept->concept_id] ?? 0);
            }

            $endorsedComponentCount = $componentList
                ->where('current_status', $ENDORSED_STATUS)
                ->count();

            $eligibleForConversion = in_array((int) $concept->current_status, [$ENDORSED_STATUS, $NOT_ENDORSED_STATUS], true)
                && in_array((int) $concept->proposal_type, [1, 3, 5], true)
                && $endorsedComponentCount === 1;

            return [
                'concept'                  => $concept,
                'userInfo'                 => $userInfo,
                'componentProjects'        => $componentList,
                'estimatedBudgetary'       => $estimatedRows[$concept->concept_id] ?? collect(),
                'totalProgramBudget'       => $totalProgramBudget,
                'endorsedComponentCount'   => $endorsedComponentCount,
                'eligibleForConversion'    => $eligibleForConversion,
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

        $allowed = [40, 53, 45,54];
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
            'userProjects.proponentRole'
        ])->find($concept->user_id);

        $mappedUserProjects = $user->userProjects->map(function ($p) {
            return [
                'title' => $p->title,
                'funding_agency' => ['title' => optional($p->fundingAgency)->title],
                'proponent_role' => ['title' => optional($p->proponentRole)->title],

                // status fields
                'project_status' => $p->project_status,
                'project_status_id' => (int) ($p->project_status ?? 0),
                'project_status_title' => $p->project_status_title ?? null,
                'status_id' => (int) ($p->status_id ?? 0),
                'status_title' => $p->status_title ?? null,

                // possible date fields
                'start_date' => $p->start_date ?? null,
                'end_date' => $p->end_date ?? null,
                'project_start_date' => $p->project_start_date ?? null,
                'project_end_date' => $p->project_end_date ?? null,
                'target_start_date' => $p->target_start_date ?? null,
                'target_completion_date' => $p->target_completion_date ?? null,
                'implementation_start_date' => $p->implementation_start_date ?? null,
                'implementation_end_date' => $p->implementation_end_date ?? null,
            ];
        });

        $ongoingUserProjects = $mappedUserProjects->filter(function ($p) {
            $raw =
                $p['project_status'] ??
                $p['project_status_id'] ??
                $p['status_id'] ??
                $p['project_status_title'] ??
                $p['status_title'] ??
                null;

            $isOngoing = false;

            if ($raw !== null && $raw !== '') {
                if (is_numeric($raw)) {
                    $isOngoing = (int) $raw === 17;
                } else {
                    $isOngoing = strtolower(trim((string) $raw)) === 'ongoing';
                }
            }

            if (!$isOngoing) {
                return false;
            }

            $endDate =
                $p['project_end_date'] ??
                $p['end_date'] ??
                $p['target_completion_date'] ??
                $p['implementation_end_date'] ??
                null;

            if (!$endDate) {
                return true;
            }

            try {
                return Carbon::parse($endDate)->endOfDay()->gte(Carbon::today());
            } catch (\Throwable $e) {
                return true;
            }
        })->values();

        $userInfo = [
            'id' => $user->id,
            'name' => $user->userData?->first_name . ' ' . $user->userData?->last_name,
            'position' => $user->userData?->designation,
            'institution' => $user->userData?->institution?->title,
            'department' => $user->userData?->department,
            'email' => $user->email,
            'phone' => $user->userData?->mobile,
            'userProjects' => $ongoingUserProjects,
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
        return $this->applyConceptStatusAction(
            $request,
            15,   // status_id
            94,   // transition_id
            'Disapproved'
        );
    }

    public function withdraw(Request $request)
    {
        return $this->applyConceptStatusAction(
            $request,
            28,   // status_id
            89,   // transition_id
            'Withdrawn'
        );
    }

    private function assertCallIsOpen(int $callProposalId): void
    {
        $call = CallProposals::find($callProposalId);

        if (!$call) {
            abort(403, 'Call for Proposal not found.');
        }

        $now = now();

        if (
            !$call->enabled ||
            ($call->end_date && $now->greaterThan($call->end_date))
        ) {
            abort(403, 'The Call for Proposal is already closed.');
        }
    }

private function applyConceptStatusAction(
    Request $request,
    int $statusId,
    int $transitionId,
    string $defaultRemarks
) {
    $userId = auth()->id();

    // same role check style as your existing disapprove
    $roleIds = UserRoles::where('user_id', $userId)->pluck('role_id')->toArray();
    if (!array_intersect($roleIds, [1, 3, 8])) {
        return response()->json(['ok' => false, 'message' => 'Unauthorized'], 403);
    }

    $validated = $request->validate([
        'ids' => ['required', 'array', 'min:1'],
        'ids.*' => ['numeric'],
        'remarks' => ['nullable', 'string'],
    ]);

    $conceptIds = $validated['ids'];
    $remarks = trim($validated['remarks'] ?? '') ?: $defaultRemarks;

    DB::beginTransaction();

    try {
        foreach ($conceptIds as $conceptId) {
            $concept = ConceptProposal::find($conceptId);

            if (!$concept) {
                continue;
            }

            $this->saveSubmissionStatus(new Request([
                'concept_id'           => $conceptId,
                'submission_id'        => $concept->submission_id ?? null,
                'status_id'            => $statusId,
                'transition_id'        => $transitionId,
                'remarks'              => $remarks,
                'date_actual'          => now(),
                'user_id'              => $userId,
                'agency_status_id'     => $statusId,
                'agency_status_name'   => $defaultRemarks,
                'agency_status_type'   => 3,
                'evaluation_level'     => 0,
                'is_closed'            => 0,
                'is_council_notified'  => 0,
            ]), 'concept');
        }

        DB::commit();

        return response()->json([
            'ok' => true,
            'message' => $defaultRemarks . ' action applied successfully.',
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
