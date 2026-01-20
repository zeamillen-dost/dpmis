<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class CouncilDashboardController extends Controller
{
    public function view(Request $request)
    {
        $type = $request->query('type', 'new-concept-received');
        $council = $request->query('council'); // optional: nrcp|pcieerd|pchrd|pcaarrd|all

        $user = Auth::user()->load('roles');

        // ✅ role IDs
        $roleIds = $user->roles->pluck('role_id')->map(fn ($v) => (int) $v)->toArray();

        // ✅ allowed roles (admin + council)
        $allowedRoles = [1, 11, 12, 13, 14];
        if (count(array_intersect($roleIds, $allowedRoles)) === 0) {
            abort(403, 'Unauthorized');
        }

        // ✅ resolve council key based on role unless query param provided
        $roleBasedCouncilKey =
            in_array(11, $roleIds, true) ? 'nrcp' :
            (in_array(12, $roleIds, true) ? 'pcieerd' :
            (in_array(13, $roleIds, true) ? 'pchrd' :
            (in_array(14, $roleIds, true) ? 'pcaarrd' :
            (in_array(1,  $roleIds, true) ? 'all' : null))));

        $councilKey = $council ?: $roleBasedCouncilKey;

        // ✅ map council -> proposal code token
        $codeTokenMap = [
            'nrcp'    => 'NRCP',
            'pcieerd' => 'PCIEERD',
            'pchrd'   => 'PCHRD',
            'pcaarrd' => 'PCAARRD',
            'all'     => null,
        ];

        $token = $codeTokenMap[$councilKey] ?? null;

        // ✅ base query: concept proposals list
        $query = DB::table('utxvj_pm_submissions_conceptproposal as c')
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
            )
            ->leftJoin('users as u', 'u.id', '=', 'c.user_id')
            ->leftJoin('utxvj_pm_statuses as stat', 'stat.status_id', '=', 'c.current_status')
            // ✅ exclude component projects
            ->where(function ($q) {
                $q->whereNull('c.reference_id')
                  ->orWhere('c.reference_id', 0)
                  ->orWhere('c.reference_id', '');
            });

        // ✅ apply status filter by tile type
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

        // ✅ enforce proposal_code filter based on council
        $isAdmin = in_array(1, $roleIds, true);
        $isCouncilUser = count(array_intersect($roleIds, [11, 12, 13, 14])) > 0;

        // ✅ ALWAYS concept proposals only
        $query->where('c.proposal_code', 'like', 'CP-%');

        if ($isCouncilUser) {
            // ✅ council staff must only see their council based on THEIR ROLE (ignore query param)
            $forcedCouncilKey = $roleBasedCouncilKey; // nrcp|pcieerd|pchrd|pcaarrd
            $forcedToken = $codeTokenMap[$forcedCouncilKey] ?? null;

            if ($forcedToken) {
                // ✅ SAME as your working SQL:
                // proposal_code LIKE '%-NRCP-%'
                $query->where('c.proposal_code', 'like', "%-{$forcedToken}-%");
            }
        } else {
            // ✅ admin view depends on council param
            if (!($isAdmin && $councilKey === 'all')) {
                if ($token) {
                    $query->where('c.proposal_code', 'like', "%-{$token}-%");
                }
            }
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
}
