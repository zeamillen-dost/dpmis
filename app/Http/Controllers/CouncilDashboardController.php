<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class CouncilDashboardController extends Controller
{
    private function getRoleIds($user): array
    {
        return $user->roles->pluck('role_id')->map(fn ($v) => (int) $v)->toArray();
    }

    private function resolveRoleBasedCouncilKey(array $roleIds): ?string
    {
        return
            in_array(11, $roleIds, true) ? 'nrcp' :
            (in_array(12, $roleIds, true) ? 'pcieerd' :
            (in_array(13, $roleIds, true) ? 'pchrd' :
            (in_array(14, $roleIds, true) ? 'pcaarrd' :
            (in_array(1,  $roleIds, true) ? 'all' : null))));
    }

    private function codeTokenMap(): array
    {
        return [
            'nrcp'    => 'NRCP',
            'pcieerd' => 'PCIEERD',
            'pchrd'   => 'PCHRD',
            'pcaarrd' => 'PCAARRD',
            'all'     => null,
        ];
    }

    /**
     * ✅ Base query used by BOTH:
     * - dashboard counts
     * - list view
     */
    private function baseCouncilConceptQuery(): \Illuminate\Database\Query\Builder
    {
        return DB::table('utxvj_pm_submissions_conceptproposal as c')
            ->leftJoin('users as u', 'u.id', '=', 'c.user_id')
            ->leftJoin('utxvj_pm_statuses as stat', 'stat.status_id', '=', 'c.current_status')
            // ✅ exclude component projects
            ->where(function ($q) {
                $q->whereNull('c.reference_id')
                  ->orWhere('c.reference_id', 0)
                  ->orWhere('c.reference_id', '');
            })
            // ✅ ALWAYS concept proposals only
            ->where('c.proposal_code', 'like', 'CP-%');
    }

    /**
     * ✅ Apply council restriction (role_id 11-14 must always be forced)
     */
    private function applyCouncilFilter(
        \Illuminate\Database\Query\Builder $query,
        array $roleIds,
        ?string $councilKeyFromQuery
    ): array {
        $allowedRoles = [1, 11, 12, 13, 14];
        if (count(array_intersect($roleIds, $allowedRoles)) === 0) {
            abort(403, 'Unauthorized');
        }

        $roleBasedCouncilKey = $this->resolveRoleBasedCouncilKey($roleIds);
        $isAdmin = in_array(1, $roleIds, true);
        $isCouncilUser = count(array_intersect($roleIds, [11, 12, 13, 14])) > 0;

        $map = $this->codeTokenMap();

        // ✅ council users: IGNORE query param and FORCE council by role
        if ($isCouncilUser) {
            $forcedToken = $map[$roleBasedCouncilKey] ?? null;
            if ($forcedToken) {
                // ✅ SAME as your working SQL:
                // proposal_code LIKE '%-NRCP-%'
                $query->where('c.proposal_code', 'like', "%-{$forcedToken}-%");
            }
            return [$roleBasedCouncilKey, $forcedToken];
        }

        // ✅ admin: can use council query param, or "all"
        $resolvedCouncilKey = $councilKeyFromQuery ?: ($roleBasedCouncilKey ?: 'all');

        if ($isAdmin && $resolvedCouncilKey === 'all') {
            return [$resolvedCouncilKey, null];
        }

        $token = $map[$resolvedCouncilKey] ?? null;
        if ($token) {
            $query->where('c.proposal_code', 'like', "%-{$token}-%");
        }

        return [$resolvedCouncilKey, $token];
    }

    /**
     * ✅ Council Dashboard page (tiles + counts)
     * Route this to something like: /council/dashboard
     */
    public function dashboard(Request $request)
    {
        
        $user = Auth::user()->load('roles');
        $roleIds = $this->getRoleIds($user);

        $councilParam = $request->query('council'); // optional
        $base = $this->baseCouncilConceptQuery();

        [$councilKey] = $this->applyCouncilFilter($base, $roleIds, $councilParam);

        // ✅ compute counts using SAME filters
        $counts = [
            'new_concept_received' => (clone $base)->where('c.current_status', 3)->count(),
            'forwarded_concept'    => (clone $base)->where('c.current_status', 40)->count(),
            'under_evaluation'     => (clone $base)->where('c.current_status', 45)->count(),
            'endorsed'             => (clone $base)->where('c.current_status', 53)->count(),
            'not_endorsed'         => (clone $base)->where('c.current_status', 54)->count(),
        ];

        return Inertia::render('User/CouncilDashboard', [
            'council' => $councilKey,
            'counts'  => $counts,
        ]);
    }

    /**
     * ✅ Council list page (table)
     * Your existing endpoint: /council/proposals/view
     */
    public function view(Request $request)
    {
        $type = $request->query('type', 'new-concept-received');
        $council = $request->query('council'); // optional

        $user = Auth::user()->load('roles');
        $roleIds = $this->getRoleIds($user);

        $query = $this->baseCouncilConceptQuery()
            ->select(
                'c.concept_id',
                'c.reference_id',
                'c.proposal_type',
                'c.proposal_code',
                'c.public_title',
                'c.date_submitted',
                'stat.title as current_status_title',
                'stat.legend as current_status_legend',
                'stat.status_id as current_status_id',
                'u.name as submitter_name'
            );

        [$councilKey] = $this->applyCouncilFilter($query, $roleIds, $council);

        // ✅ status filter by tile type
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
                $query->where('c.current_status', 54);
                break;
            default:
                $query->where('c.current_status', 3);
                break;
        }

        // ✅ sorting
        $sortBy = $request->input('sortBy', 'date_submitted');
        $sortDir = $request->input('sortDir', 'desc');

        $sortable = [
            'proposal_code'  => 'c.proposal_code',
            'project_title'  => 'c.public_title',
            'date_submitted' => 'c.date_submitted',
        ];

        $column = $sortable[$sortBy] ?? 'c.date_submitted';

        $query->orderByRaw("CASE WHEN {$column} IS NULL THEN 1 ELSE 0 END")
              ->orderBy($column, $sortDir)
              ->orderByDesc('c.concept_id');

        $submissions = $query->paginate($request->input('perPage', 10));

        if ($request->wantsJson()) {
            return response()->json($submissions);
        }

        return Inertia::render('User/CouncilView', [
            'type'        => $type,
            'council'     => $councilKey,
            'submissions' => $submissions,
        ]);
    }

    public function getCounts(Request $request)
    {
        $user = Auth::user()->load('roles');
        $roleIds = $this->getRoleIds($user);

        $councilParam = $request->query('council'); // optional: admin can pass council=all etc.

        $base = $this->baseCouncilConceptQuery();

        // ✅ apply council restriction (role-based council users forced)
        [$councilKey] = $this->applyCouncilFilter($base, $roleIds, $councilParam);

        // ✅ IMPORTANT: use SAME filters as list view, but counts per tile status
        return response()->json([
            'council' => $councilKey,
            'counts' => [
                'new_concept_received' => (clone $base)->where('c.current_status', 3)->count(),
                'forwarded_concept'    => (clone $base)->where('c.current_status', 40)->count(),
                'under_evaluation'     => (clone $base)->where('c.current_status', 45)->count(),
                'endorsed'             => (clone $base)->where('c.current_status', 53)->count(),
                'not_endorsed'         => (clone $base)->where('c.current_status', 54)->count(),
            ],
        ]);
    }

}
