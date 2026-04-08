<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Models\UserRoles;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Inertia\Inertia;
use Inertia\Response;
use App\Models\Submissions;
use App\Models\ConceptProposal;
use Illuminate\Support\Facades\DB;


class DashboardController extends Controller
{

public function index(Request $request): Response
{
    $user = Auth::user()->load('roles');
    $roleNames = $user->roles->pluck('title')->toArray();
    $roleIds = $user->roles->pluck('role_id')->map(fn ($v) => (int) $v)->toArray();

    // \Log::info(' DashboardController@index HIT', ['roles' => $roleNames]);

    //  Always compute counts (admin + proponent both if applicable)
    $adminCounts = null;
    $proponentCounts = null;

    $adminConceptBase = DB::table('utxvj_pm_submissions_conceptproposal')
        ->where(function ($q) {
            $q->whereNull('reference_id')
            ->orWhere('reference_id', 0)
            ->orWhere('reference_id', '');
        });

    $adminFullblownBase = DB::table('utxvj_pm_submissions')
        ->where(function ($q) {
            $q->whereNull('reference_id')
            ->orWhere('reference_id', 0)
            ->orWhere('reference_id', '');
        });


    // 🧮 If user has Proponent role → include Proponent counts
    if (in_array('Proponent', $roleNames)) {
        $userId = $user->id;

        $conceptBase = ConceptProposal::query()
            // ✅ exclude component projects
            ->where(function ($q) {
                $q->whereNull('utxvj_pm_submissions_conceptproposal.reference_id')
                ->orWhere('utxvj_pm_submissions_conceptproposal.reference_id', 0)
                ->orWhere('utxvj_pm_submissions_conceptproposal.reference_id', '');
            })
            ->where(function ($inner) use ($userId) {
                $inner->where('utxvj_pm_submissions_conceptproposal.user_id', $userId)
                    ->orWhereIn('utxvj_pm_submissions_conceptproposal.reference_id', function ($sub) use ($userId) {
                        $sub->select('concept_id')
                            ->from('utxvj_pm_submissions_conceptproposal')
                            ->where('user_id', $userId);
                    });
            });

        $fullblownBase = Submissions::query()
            // ✅ exclude component submissions
            ->where(function ($q) {
                $q->whereNull('reference_id')
                ->orWhere('reference_id', 0)
                ->orWhere('reference_id', '');
            })
            ->where('user_id', $userId);

        $proponentCounts = [
            'concept' => [
                'drafts'           => (clone $conceptBase)->where('current_status', 1)->count(),
                'received'         => (clone $conceptBase)->where('current_status', 3)->count(),
                'under_evaluation' => (clone $conceptBase)->whereIn('current_status', [
                    4, 6, 9, 10, 14, 17, 20, 24, 27, 29, 30, 32,
                    36, 37, 38, 39, 40, 41, 42, 43, 45, 46, 50, 51
                ])->count(),
                'endorsed'         => (clone $conceptBase)->where('current_status', 53)->count(),
                'not_endorsed'     => (clone $conceptBase)->whereIn('current_status', [54,8,15,44])->count(),
            ],
            'fullblown' => [
                'drafts'           => (clone $fullblownBase)->where('current_status', 1)->count(),
                'received'         => (clone $fullblownBase)->whereIn('current_status', [2, 3])->count(),
                'under_evaluation' => (clone $fullblownBase)->whereIn('current_status', [
                    4, 6, 9, 10, 14, 17, 20, 24, 27, 29, 30, 32,
                    36, 37, 38, 39, 40, 41, 42, 43, 45, 46, 50, 51
                ])->count(),
                'for_revisions'    => (clone $fullblownBase)->whereIn('current_status', [11, 52])->count(),
                'approved'         => (clone $fullblownBase)->whereIn('current_status', [16, 22])->count(),
                'deferred'         => (clone $fullblownBase)->where('current_status', 19)->count(),
                'disapproved'      => (clone $fullblownBase)->whereIn('current_status', [8, 15, 44])->count(),
                'all_submissions'  => (clone $fullblownBase)->where('current_status', '>', 1)->count(),
            ]
        ];

       /// \Log::info('🧮 Proponent Dashboard Counts', $proponentCounts);
    }

    // 🧮 If user has any admin/staff role → include Admin counts
    if (
        in_array('Administrator', $roleNames) ||
        in_array('SPD Records Staff', $roleNames) ||
        in_array('Division Chief', $roleNames) ||
        in_array('Project Monitoring Staff', $roleNames) ||
        in_array('Project Proposal Staff', $roleNames)
    ) {
    $adminCounts = [
        // 🟢 NEW & RECEIVED PROPOSALS
        'new_fullblown_received' => (clone $adminFullblownBase)
            ->where('current_status', 3)
            ->whereNull('program_id')
            ->where('agency_id', 0)
            ->count(),
        'new_concept_received' => (clone $adminConceptBase)
            ->where('current_status', 3)
            ->count(),
        'forwarded_concept'=> (clone $adminConceptBase)
             ->whereIn('current_status', [40, 45])
            ->count(),
        'council_cfp' => (clone $adminFullblownBase)
            ->where('current_status', 3)
            ->whereNull('program_id')
            ->where('agency_id', '<>', 0)
            ->count(),
        'all_concept_submissions'=> (clone $adminConceptBase)
          ->where('current_status', '>=', 3)
            ->count(),
        'technicom' => (clone $adminFullblownBase)
            ->where('current_status', 3)
            ->whereNull('program_id')
            ->where('agency_id', 4471)
            ->count(),
        'forwarded' => (clone $adminFullblownBase)
            ->whereIn('current_status', [4, 30])
            ->whereNull('program_id')
            ->count(),
        'endorsed_by_the_council' => (clone $adminConceptBase)
            ->where('current_status', 53)
            ->count(),
        'not_endorsed_by_the_council' => (clone $adminConceptBase)
            ->where('current_status', 54)
            ->count(),
        'disapprove_concept_proposals' => (clone $adminConceptBase)
            ->where('current_status', 15)
            ->where('proposal_code', 'like', 'CP-%')
            ->count(),


        // 📊 PROJECT STATUS FLOW
        'drafts' => (clone $adminFullblownBase)
            ->where('current_status', 1)
            ->count(),

        'concept_drafts' => (clone $adminConceptBase)
            ->where('current_status', 1)
            ->count(),

        'for_initial_review' => DB::table('utxvj_pm_submissions as a')
            ->where(function ($q) {
                $q->whereNull('a.reference_id')
                ->orWhere('a.reference_id', 0)
                ->orWhere('a.reference_id', '');
            })
            ->whereIn('a.current_status', [4,5,6,7,9,10,11,30,33])
            ->whereNull('a.program_id')
            ->count(),
        'for_referral_to_council' => DB::table('utxvj_pm_submissions as a')
             ->where(function ($q) {
                $q->whereNull('a.reference_id')
                ->orWhere('a.reference_id', 0)
                ->orWhere('a.reference_id', '');
            })
            ->where('a.current_status', 36)
            ->whereNull('a.program_id')
            ->count(),
        'referred_to_council' => DB::table('utxvj_pm_submissions as a')
            ->where(function ($q) {
                $q->whereNull('a.reference_id')
                ->orWhere('a.reference_id', 0)
                ->orWhere('a.reference_id', '');
            })
            ->leftJoin('utxvj_pm_call_proposals as cp', 'cp.call_proposal_id', '=', 'a.call_proposal_id')
            ->whereIn('a.current_status', [37,45])
            ->where('cp.agency_id', 0)
            ->whereIn('a.proposal_type', [2,4,6])
            ->count(),
        'returned_other_council' => DB::table('utxvj_pm_submissions as a')
            ->where(function ($q) {
                $q->whereNull('a.reference_id')
                ->orWhere('a.reference_id', 0)
                ->orWhere('a.reference_id', '');
            })
            ->where('a.current_status', 47)
            ->whereNull('a.program_id')
            ->count(),
        'in_progress_evaluation' => DB::table('utxvj_pm_submissions as a')
            ->where(function ($q) {
                $q->whereNull('a.reference_id')
                ->orWhere('a.reference_id', 0)
                ->orWhere('a.reference_id', '');
            })
            ->whereIn('a.current_status', [3,4,12,36,37,38,40,43,45,47,49])
            ->whereIn('a.proposal_type', [2,4,6])
            ->count(),
        'for_revision' => DB::table('utxvj_pm_submissions as a')
            ->where(function ($q) {
                $q->whereNull('a.reference_id')
                ->orWhere('a.reference_id', 0)
                ->orWhere('a.reference_id', '');
            })
            ->whereIn('a.current_status', [11,52])
            ->whereNull('a.program_id')
            ->count(),

        // ✅ ENDORSEMENTS
        'endorsed_cfp' => DB::table('utxvj_pm_submissions as a')
            ->where(function ($q) {
                $q->whereNull('a.reference_id')
                ->orWhere('a.reference_id', 0)
                ->orWhere('a.reference_id', '');
            })
            ->leftJoin('utxvj_pm_call_proposals as cp', 'cp.call_proposal_id', '=', 'a.call_proposal_id')
            ->where('a.current_status', 38)
            ->where('cp.agency_id', '<>', 0)
            ->whereIn('a.proposal_type', [2,4,6])
            ->count(),
        'endorsed_s4cp' => DB::table('utxvj_pm_submissions as a')
            ->where(function ($q) {
                $q->whereNull('a.reference_id')
                ->orWhere('a.reference_id', 0)
                ->orWhere('a.reference_id', '');
            })
            ->leftJoin('utxvj_pm_call_proposals as cp', 'cp.call_proposal_id', '=', 'a.call_proposal_id')
            ->where('a.current_status', 38)
            ->whereIn('a.proposal_type', [2,4,6])
            ->where('cp.agency_id', 0)
            ->count(),
        'endorsed_spdph' => DB::table('utxvj_pm_submissions as a')
            ->where(function ($q) {
                $q->whereNull('a.reference_id')
                ->orWhere('a.reference_id', 0)
                ->orWhere('a.reference_id', '');
            })
            ->leftJoin('utxvj_pm_call_proposals as cp', 'cp.call_proposal_id', '=', 'a.call_proposal_id')
            ->where('a.current_status', 38)
            ->whereIn('a.proposal_type', [2,4,6])
            ->where('cp.agency_id', '<>', 0)
            ->count(),

        // 🏛️ COUNCIL-YEAR CATEGORIES
        'nrcp_2027' => (clone $adminFullblownBase)
            ->where('call_proposal_id', 362)
            ->where('proposal_type', '!=', 1)
            ->count(),
        'pcaard_2027' => (clone $adminFullblownBase)
            ->where('call_proposal_id', 363)
            ->where('proposal_type', '!=', 1)
            ->count(),
        'pchrd_2027' => (clone $adminFullblownBase)
            ->where('call_proposal_id', 364)
            ->where('proposal_type', '!=', 1)
            ->count(),
        'pcieerd_2027' => (clone $adminFullblownBase)
            ->where('call_proposal_id', 365)
            ->where('proposal_type', '!=', 1)
            ->count(),

        // 📂 SUMMARY & AGGREGATES
        'submissions_by_proponent' => DB::table('utxvj_pm_submissions as a')
            ->where(function ($q) {
                $q->whereNull('a.reference_id')
                ->orWhere('a.reference_id', 0)
                ->orWhere('a.reference_id', '');
            })
            ->where('a.current_status', '>', 1)
            ->whereNull('a.program_id')
            ->count(),
        'submissions_by_project' => DB::table('utxvj_pm_submissions as a')
            ->where(function ($q) {
                $q->whereNull('a.reference_id')
                ->orWhere('a.reference_id', 0)
                ->orWhere('a.reference_id', '');
            })
            ->where('a.current_status', '>', 1)
            ->whereIn('a.proposal_type', [2,4,6,7])
            ->count(),
        'advanced_search' => DB::table('utxvj_pm_submissions as a')
         ->where(function ($q) {
                $q->whereNull('a.reference_id')
                ->orWhere('a.reference_id', 0)
                ->orWhere('a.reference_id', '');
            })
            ->where('a.current_status', '>', 1)
            ->count(),

        // 📦 Catch-all (legacy)
        'all' => (clone $adminFullblownBase)
            ->where('current_status', '>', 1)
            ->count(),

        // 🏛️ DOST Pillars
        'pillars' => DB::table('utxvj_pm_submissions as a')
         ->where(function ($q) {
                $q->whereNull('a.reference_id')
                ->orWhere('a.reference_id', 0)
                ->orWhere('a.reference_id', '');
            })
            ->join('utxvj_pm_submission_data as sdata', 'sdata.submission_id', '=', 'a.submission_id')
            ->where(function ($q) {
                $q->whereIn('sdata.pillars_id', ['1', '2', '3', '4'])
                ->orWhereIn('sdata.pillars_id', [
                    'Human Wellbeing Promoted',
                    'Wealth Creation Fostered',
                    'Wealth Protection Reinforced',
                    'Sustainability Institutionalized',
                ]);
            })
            ->where('a.current_status', '>', 1)
            ->count(),

        // 📊 Socioeconomic Agenda
        'socioeconomic' => DB::table('utxvj_pm_submissions as a')
         ->where(function ($q) {
                $q->whereNull('a.reference_id')
                ->orWhere('a.reference_id', 0)
                ->orWhere('a.reference_id', '');
            })
            ->join('utxvj_pm_submission_data as sdata', 'sdata.submission_id', '=', 'a.submission_id')
            ->where(function ($q) {
                $q->where('sdata.socioE_ids', 'like', '%"1"%')
                ->orWhere('sdata.socioE_ids', 'like', '%"2"%')
                ->orWhere('sdata.socioE_ids', 'like', '%"3"%')
                ->orWhere('sdata.socioE_ids', 'like', '%"4"%')
                ->orWhere('sdata.socioE_ids', 'like', '%"5"%')
                ->orWhere('sdata.socioE_ids', 'like', '%"6"%')
                ->orWhere('sdata.socioE_ids', 'like', '%"7"%')
                ->orWhere('sdata.socioE_ids', 'like', '%"8"%');
            })
            ->where('a.current_status', '>', 1)
            ->count(),

    ];


       // \Log::info('🧮 Admin Dashboard Counts', $adminCounts);
    }

//  Choose which dashboard to render:
        // 🏛️ COUNCIL USERS (11–15) → Council Dashboard
        if (collect($roleIds)->intersect([11,12,13,14,15])->isNotEmpty()) {

            $councilMap = [
                11 => 'nrcp',
                12 => 'pcieerd',
                13 => 'pchrd',
                14 => 'pcaarrd',
                15 => 'tapi',
            ];

            $councilKey = collect($roleIds)
                ->map(fn ($role) => $councilMap[$role] ?? null)
                ->first(fn ($val) => $val !== null);

            return Inertia::render('Dashboards/CouncilDashboard', [
                'user'       => $user,
                'councilKey' => $councilKey,
                'counts'     => [],
            ]);
        }

    // 🧩 ADMIN + PROPONENT (combined)
    if ($adminCounts && $proponentCounts) {
        return Inertia::render('Dashboards/AdminDashboard', [
            'user'             => $user,
            'counts'           => $adminCounts,
            'proponent_counts' => $proponentCounts,
        ]);
    }

    // 👤 PROPONENT ONLY
    elseif ($proponentCounts) {
        return Inertia::render('Dashboards/ProponentDashboard', [
            'user'   => $user,
            'counts' => $proponentCounts,
        ]);
    }

    // 🛠️ ADMIN / STAFF ONLY
    elseif ($adminCounts) {
        return Inertia::render('Dashboards/AdminDashboard', [
            'user'   => $user,
            'counts' => $adminCounts,
        ]);
    }

    // ❌ FALLBACK
    return Inertia::render('Errors/Unauthorized', ['user' => $user]);

}



public function getCounts()
{
    $user   = Auth::user();
    $userId = $user?->id;

    $roleIds = UserRoles::where('user_id', $userId)->pluck('role_id')->toArray();
    $isAdmin = collect($roleIds)->intersect([1, 3, 5, 8])->isNotEmpty();


        $conceptBase = ConceptProposal::query()
            // ✅ exclude component projects
            ->where(function ($q) {
                $q->whereNull('utxvj_pm_submissions_conceptproposal.reference_id')
                ->orWhere('utxvj_pm_submissions_conceptproposal.reference_id', 0)
                ->orWhere('utxvj_pm_submissions_conceptproposal.reference_id', '');
            })
            ->where(function ($inner) use ($userId) {
                $inner->where('utxvj_pm_submissions_conceptproposal.user_id', $userId)
                    ->orWhereIn('utxvj_pm_submissions_conceptproposal.reference_id', function ($sub) use ($userId) {
                        $sub->select('concept_id')
                            ->from('utxvj_pm_submissions_conceptproposal')
                            ->where('user_id', $userId);
                    });
            });

        $fullblownBase = Submissions::query()
            // ✅ exclude component submissions
            ->where(function ($q) {
                $q->whereNull('reference_id')
                ->orWhere('reference_id', 0)
                ->orWhere('reference_id', '');
            })
            ->where('user_id', $userId);

    return response()->json([
        'concept' => [
            'drafts'           => (clone $conceptBase)->where('current_status', 1)->count(),
            'received'         => (clone $conceptBase)->where('current_status', 3)->count(),
            'under_evaluation' => (clone $conceptBase)->whereIn('current_status', [
                4, 6, 9, 10, 14, 17, 20, 24, 27, 29, 30, 32,
                36, 37, 38, 39, 40, 41, 42, 43, 45, 46, 50, 51
            ])->count(),
            'endorsed'         => (clone $conceptBase)->where('current_status', 53)->count(),
            'not_endorsed'     => (clone $conceptBase)->whereIn('current_status', [54, 8, 15, 44])->count(),
            
            'concept'          => (clone $conceptBase)->count(),
        ],
        'fullblown' => [
            'drafts'           => (clone $fullblownBase)->where('current_status', 1)->count(),
            'received'         => (clone $fullblownBase)->whereIn('current_status', [2, 3])->count(),
            'under_evaluation' => (clone $fullblownBase)->whereIn('current_status', [
                4, 6, 9, 10, 14, 17, 20, 24, 27, 29, 30, 32,
                36, 37, 38, 39, 40, 41, 42, 43, 45, 46, 50, 51
            ])->count(),
            'for_revisions'    => (clone $fullblownBase)->whereIn('current_status', [11, 52])->count(),
            'approved'         => (clone $fullblownBase)->whereIn('current_status', [16, 22])->count(),
            'deferred'         => (clone $fullblownBase)->where('current_status', 19)->count(),
            'disapproved'      => (clone $fullblownBase)->whereIn('current_status', [8, 15, 44])->count(),
            'all_submissions'  => (clone $fullblownBase)->where('current_status', '>', 1)->count(),
        ]
    ]);
}



}
