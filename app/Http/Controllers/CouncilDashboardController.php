<?php

namespace App\Http\Controllers;

use App\Models\Submissions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class CouncilDashboardController extends Controller
{
    private function councilAgencyMap(): array
    {
        return [
            'pchrd'   => 4387,
            'pcieerd' => 4388,
            'pcaarrd' => 4389,
            'nrcp'    => 4390,
            'tapi'    => 4471,
        ];
    }
    private function getRoleIds($user): array
    {
        return $user->roles->pluck('role_id')->map(fn ($v) => (int) $v)->toArray();
    }

    private function resolveRoleBasedCouncilKey(array $roleIds): ?string
    {
        if (in_array(11, $roleIds, true)) return 'nrcp';
        if (in_array(12, $roleIds, true)) return 'pcieerd';
        if (in_array(13, $roleIds, true)) return 'pchrd';
        if (in_array(14, $roleIds, true)) return 'pcaarrd';
        if (in_array(15, $roleIds, true)) return 'tapi';
        if (in_array(1,  $roleIds, true)) return 'all';

        return null;
    }

    private function codeTokenMap(): array
    {
        return [
            'nrcp'    => 'NRCP',
            'pcieerd' => 'PCIEERD',
            'pchrd'   => 'PCHRD',
            'pcaarrd' => 'PCAARRD',
            'tapi'    => 'TAPI',
            'all'     => null,
        ];
    }

    private function baseCouncilConceptQuery()
    {
        return DB::table('utxvj_pm_submissions_conceptproposal as c')
            ->leftJoin('utxvj_pm_call_proposals as cp', 'cp.call_proposal_id', '=', 'c.call_proposal_id')
            ->leftJoin('users as u', 'u.id', '=', 'c.user_id')
            ->leftJoin('utxvj_pm_statuses as stat', 'stat.status_id', '=', 'c.current_status')
            ->where(function ($q) {
                $q->whereNull('c.reference_id')
                ->orWhere('c.reference_id', 0);
            })
            // ✅ ensure this is a Concept Proposal
            ->where('c.proposal_code', 'like', 'CP-%');
    }

    private function baseCouncilFullblownQuery()
    {
        return DB::table('utxvj_pm_submissions as s')
            ->leftJoin('utxvj_pm_submission_data as sd', 'sd.submission_id', '=', 's.submission_id')
            ->leftJoin('utxvj_pm_call_proposals as cp', 'cp.call_proposal_id', '=', 's.call_proposal_id')
            ->leftJoin('users as u', 'u.id', '=', 's.user_id')
            ->leftJoin('utxvj_pm_statuses as stat', 'stat.status_id', '=', 's.current_status')
            ->where(function ($q) {
                $q->whereNull('s.reference_id')
                ->orWhere('s.reference_id', 0);
            });
    }

    private function applyCouncilFilter($query, array $roleIds, ?string $councilKeyFromQuery)
    {
        $allowedRoles = [1, 11, 12, 13, 14, 15];

        if (!array_intersect($roleIds, $allowedRoles)) {
            abort(403);
        }

        $roleCouncil = $this->resolveRoleBasedCouncilKey($roleIds);
        $agencyMap   = $this->councilAgencyMap();
        $codeMap     = $this->codeTokenMap();

        // Admin can see all
        if ($roleCouncil === 'all') {
            return [$roleCouncil];
        }

        $agencyId  = $agencyMap[$roleCouncil] ?? null;
        $codeToken = $codeMap[$roleCouncil] ?? null;

        $query->where(function ($q) use ($agencyId, $codeToken) {
            // Normal case: properly tagged by agency_id
            if (!is_null($agencyId)) {
                $q->where('cp.agency_id', $agencyId);
            }

            // Fallback case: agency_id is 0/null, so use cp.code
            if (!empty($codeToken)) {
                $q->orWhere(function ($sub) use ($codeToken) {
                    $sub->where(function ($x) {
                        $x->whereNull('cp.agency_id')
                        ->orWhere('cp.agency_id', 0);
                    })
                    ->whereRaw('UPPER(TRIM(cp.code)) = ?', [strtoupper($codeToken)]);
                });
            }
        });

        return [$roleCouncil];
    }
    /**
     * Dashboard
     */
    public function dashboard(Request $request)
    {
        $user = Auth::user()->load('roles');
        $roleIds = $this->getRoleIds($user);

        $conceptBase = $this->baseCouncilConceptQuery();
        $fullblownBase = $this->baseCouncilFullblownQuery();

        [$councilKey] = $this->applyCouncilFilter($conceptBase, $roleIds, null);
        [$councilKey] = $this->applyCouncilFilter($fullblownBase, $roleIds, null);

        $counts = [

            // Concept
            'new_concept_received' => (clone $conceptBase)->where('c.current_status',3)->count(),
            'forwarded_concept' => (clone $conceptBase)->where('c.current_status',40)->count(),
            'under_evaluation' => (clone $conceptBase)->where('c.current_status',45)->count(),
            'endorsed' => (clone $conceptBase)->where('c.current_status',53)->count(),
            'not_endorsed' => (clone $conceptBase)->whereIn('c.current_status',[54,8,15,44])->count(),

            // Fullblown
            'received' => (clone $fullblownBase)->whereIn('s.current_status',[2,3])->count(),
            'under_evaluation_fullblown' => (clone $fullblownBase)->whereIn('s.current_status',[4,6,9,10,14,17,20,24,27,29,30,32,36,37,38,39,40,41,42,43,45,46,50,51])->count(),
            'for_revisions' => (clone $fullblownBase)->whereIn('s.current_status',[11,52])->count(),
            'approved' => (clone $fullblownBase)->whereIn('s.current_status',[16,22])->count(),
            'deferred' => (clone $fullblownBase)->where('s.current_status',19)->count(),
            'disapproved' => (clone $fullblownBase)->whereIn('s.current_status',[8,15,44])->count(),
        ];

        return Inertia::render('User/CouncilDashboard',[
            'council'=>$councilKey,
            'counts'=>$counts
        ]);
    }

    /**
     * List view
     */
    public function view(Request $request)
    {
        $type = $request->query('type');
        $section = $request->query('section', 'concept');
        $search = $request->query('search');
        $sortBy = $request->query('sortBy', 'date_submitted');
        $sortDir = $request->query('sortDir', 'desc');
        $perPage = (int) $request->query('perPage', 10);

        $user = Auth::user()->load('roles');
        $roleIds = $this->getRoleIds($user);

        if ($section === 'fullblown') {
            $query = $this->baseCouncilFullblownQuery()
                ->select(
                    's.submission_id',
                    'sd.proposal_code',
                    'sd.public_title',
                    'sd.date_submitted',
                    'stat.title as current_status_title',
                    'stat.legend as current_status_legend',
                    'u.name as submitter_name'
                );
        } else {
            $query = $this->baseCouncilConceptQuery()
                ->select(
                    'c.concept_id',
                    'c.proposal_code',
                    'c.public_title',
                    'c.date_submitted',
                    'stat.title as current_status_title',
                     'stat.legend as current_status_legend',
                    'u.name as submitter_name'
                );
        }

        [$councilKey] = $this->applyCouncilFilter($query, $roleIds, null);

        if ($section === 'fullblown') {
            switch ($type) {
                case 'received':
                    $query->whereIn('s.current_status', [3]);
                    break;

                case 'under-evaluation':
                    $query->whereIn('s.current_status', [4,6,9,10,14,17,20,24,27,29,30,32,36,37,38,39,40,41,42,43,45,46,50,51]);
                    break;

                case 'for-revisions':
                    $query->whereIn('s.current_status', [11,52]);
                    break;

                case 'approved':
                    $query->whereIn('s.current_status', [16,22]);
                    break;

                case 'deferred':
                    $query->where('s.current_status', 19);
                    break;

                case 'disapproved':
                    $query->whereIn('s.current_status', [8,15,44]);
                    break;
            }
        } else {
            switch ($type) {
                case 'new-concept-received':
                    $query->where('c.current_status', 3);
                    break;

                case 'forwarded-concept':
                    $query->where('c.current_status', 40);
                    break;

                case 'under-evaluation':
                    $query->where('c.current_status', 45);
                    break;

                case 'endorsed':
                    $query->where('c.current_status', 53);
                    break;

                case 'not-endorsed':
                    $query->whereIn('c.current_status', [54,8,15,44]);
                    break;
            }
        }

        if (!empty($search)) {
            if ($section === 'fullblown') {
                $query->where(function ($q) use ($search) {
                    $q->where('sd.public_title', 'like', '%' . $search . '%')
                    ->orWhere('sd.proposal_code', 'like', '%' . $search . '%');
                });
            } else {
                $query->where(function ($q) use ($search) {
                    $q->where('c.public_title', 'like', '%' . $search . '%')
                    ->orWhere('c.proposal_code', 'like', '%' . $search . '%');
                });
            }
        }

        $allowedSorts = [
            'proposal_code',
            'public_title',
            'date_submitted',
            'current_status',
        ];

        if (!in_array($sortBy, $allowedSorts)) {
            $sortBy = 'date_submitted';
        }

        if (!in_array(strtolower($sortDir), ['asc', 'desc'])) {
            $sortDir = 'desc';
        }

        if ($section === 'fullblown') {
            $sortColumnMap = [
                'proposal_code'   => 'sd.proposal_code',
                'public_title'    => 'sd.public_title',
                'date_submitted'  => 'sd.date_submitted',
                'current_status'  => 's.current_status',
            ];
        } else {
            $sortColumnMap = [
                'proposal_code'   => 'c.proposal_code',
                'public_title'    => 'c.public_title',
                'date_submitted'  => 'c.date_submitted',
                'current_status'  => 'c.current_status',
            ];
        }

        $submissions = $query
            ->orderBy($sortColumnMap[$sortBy], $sortDir)
            ->paginate($perPage)
            ->withQueryString();

        return Inertia::render('User/CouncilView', [
            'type' => $type,
            'section' => $section,
            'council' => $councilKey,
            'submissions' => $submissions,
        ]);
    }

    public function getCounts(Request $request)
    {
        $user = Auth::user()->load('roles');
        $roleIds = $this->getRoleIds($user);

        $conceptBase = $this->baseCouncilConceptQuery();
        $fullblownBase = $this->baseCouncilFullblownQuery();

        [$councilKey] = $this->applyCouncilFilter($conceptBase, $roleIds, null);
        [$councilKey] = $this->applyCouncilFilter($fullblownBase, $roleIds, null);

        return response()->json([
            'council' => $councilKey,
            'counts' => [

                // CONCEPT
                'new_concept_received' => (clone $conceptBase)->where('c.current_status',3)->count(),
                'forwarded_concept' => (clone $conceptBase)->where('c.current_status',40)->count(),
                'under_evaluation' => (clone $conceptBase)->where('c.current_status',45)->count(),
                'endorsed' => (clone $conceptBase)->where('c.current_status',53)->count(),
                'not_endorsed' => (clone $conceptBase)->whereIn('c.current_status',[54,8,15,44])->count(),

                // FULLBLOWN
                'received' => (clone $fullblownBase)->whereIn('s.current_status',[2,3])->count(),

                'under_evaluation_fullblown' => (clone $fullblownBase)
                    ->whereIn('s.current_status',[
                        4,6,9,10,14,17,20,24,27,29,30,32,
                        36,37,38,39,40,41,42,43,45,46,50,51
                    ])->count(),

                'for_revisions' => (clone $fullblownBase)
                    ->whereIn('s.current_status',[11,52])->count(),

                'approved' => (clone $fullblownBase)
                    ->whereIn('s.current_status',[16,22])->count(),

                'deferred' => (clone $fullblownBase)
                    ->where('s.current_status',19)->count(),

                'disapproved' => (clone $fullblownBase)
                    ->whereIn('s.current_status',[8,15,44])->count(),
            ]
        ]);
    }


}