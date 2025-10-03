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

            // If Admin/Staff → show AdminDashboard + counts
            if ($user->hasRole('Administrator') ||
                $user->hasRole('SPD Records Staff') ||
                $user->hasRole('Division Chief') ||
                $user->hasRole('Project Monitoring Staff')) {

                $counts = [
                    'nrcp_2027' => DB::table('utxvj_pm_submissions')
                        ->where('call_proposal_id', 362)->where('proposal_type', '!=', 1)->count(),
                    'pcaard_2027' => DB::table('utxvj_pm_submissions')
                        ->where('call_proposal_id', 363)->where('proposal_type', '!=', 1)->count(),
                    'pchrd_2027' => DB::table('utxvj_pm_submissions')
                        ->where('call_proposal_id', 364)->where('proposal_type', '!=', 1)->count(),
                    'pcieerd_2027' => DB::table('utxvj_pm_submissions')
                        ->where('call_proposal_id', 365)->where('proposal_type', '!=', 1)->count(),
                    'new_concept_received' => DB::table('utxvj_pm_submissions_conceptproposal')
                        ->where('current_status', 3)->count(),
                    'new_fullblown_received' => DB::table('utxvj_pm_submissions')
                        ->where('current_status', 3)->whereNull('program_id')->where('agency_id', 0)->count(),
                    'new_received_council' => DB::table('utxvj_pm_submissions')
                        ->where('current_status', 3)->whereNull('program_id')->where('agency_id', '!=', 0)->count(),
                    'council_cfp' => DB::table('utxvj_pm_submissions')
                        ->where('current_status', 3)->whereNull('program_id')->where('agency_id', '<>', 0)->count(),
                    'technicom' => DB::table('utxvj_pm_submissions')
                        ->where('current_status', 3)->whereNull('program_id')->where('agency_id', 4471)->count(),
                    'endorsed' => DB::table('utxvj_pm_submissions')
                        ->where('current_status', 38)->whereNotNull('agency_id')->count(),
                    'forwarded' => DB::table('utxvj_pm_submissions')
                        ->whereIn('current_status', [4, 30])->whereNull('program_id')->count(),
                    'endorsed_by_the_council' => DB::table('utxvj_pm_submissions_conceptproposal')
                        ->whereIn('current_status', [53])->where('program_id')->count(),
                    'not_endorsed_by_the_council' => DB::table('utxvj_pm_submissions_conceptproposal')
                        ->whereIn('current_status', [54])->where('program_id')->count(),
                    'all' => DB::table('utxvj_pm_submissions')
                        ->where('current_status', '>', 1)->count(),
                ];

                return Inertia::render('Dashboards/AdminDashboard', [
                    'user'   => $user,
                    'counts' => $counts,
                ]);
            }

            // If Proponent → show ProponentDashboard
            if ($user->hasRole('Proponent')) {
                return Inertia::render('Dashboards/ProponentDashboard', [
                    'user' => $user,
                ]);
            }

            // Fallback for unknown roles
            return Inertia::render('Errors/Unauthorized', [
                'user' => $user,
            ]);
        }




        public function getCounts()
        {
            $user   = Auth::user(); 
            $userId = $user?->id;

            $roleIds = UserRoles::where('user_id', $userId)->pluck('role_id')->toArray();
            $isAdmin = collect($roleIds)->intersect([1, 3, 5, 8])->isNotEmpty();

            // Concept Proposal base query (admin vs proponent)
            $conceptBase = ConceptProposal::query()
                ->when(!$isAdmin, function ($q) use ($userId) {
                    $q->where(function ($inner) use ($userId) {
                        $inner->where('utxvj_pm_submissions_conceptproposal.user_id', $userId)
                            ->orWhereIn('utxvj_pm_submissions_conceptproposal.reference_id', function ($sub) use ($userId) {
                                $sub->select('concept_id')
                                    ->from('utxvj_pm_submissions_conceptproposal')
                                    ->where('user_id', $userId);
                            });
                    });
                });

            // Fullblown base query
            $fullblownBase = Submissions::query()
                ->when(!$isAdmin, fn($q) => $q->where('user_id', $userId));

            return response()->json([
                'concept' => [
                    'drafts'           => (clone $conceptBase)->where('current_status', 1)->count(),
                    'received'         => (clone $conceptBase)->where('current_status', 3)->count(),
                    'under_evaluation' => (clone $conceptBase)->whereIn('current_status', [
                        4, 6, 9, 10, 14, 17, 20, 24, 27, 29, 30, 32,
                        36, 37, 38, 39, 40, 41, 42, 43, 45, 46, 50, 51
                    ])->count(),
                    'endorsed'         => (clone $conceptBase)->where('current_status', 53)->count(),
                    'not-endorsed'     => (clone $conceptBase)->where('current_status', 54)->count(),
                    'concept'          => (clone $conceptBase)->count(), // total for 'All Status'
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
