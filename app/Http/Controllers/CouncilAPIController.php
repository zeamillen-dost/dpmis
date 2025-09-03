<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Models\Submissions;
use App\Models\User;
use Illuminate\Support\Facades\DB;


class CouncilAPIController extends Controller
{
    /**
     * GET/POST /api/v1/dpmis/projects
     * Accepts JSON body or query params:
     *  - search: string
     *  - page: int (default 1)
     *  - per_page: int (default 10)
     *  - sort_by: only 'sd.proposal_code' is allowed (default)
     *  - sort: 'asc' | 'desc' (default 'asc')
     *
     * Returns:
     * {
     *   data: [{ submission_id, program_title, project_title, project_leader, current_status }, ...],
     *   pagination: { current_page, per_page, total_records, total_pages, has_next_page, has_previous_page }
     * }
     */
    public function getProjectDetails(Request $request)
    {
        // Inputs (accept body or query)
        $search  = trim((string) ($request->input('search', $request->query('search', ''))));
        $page    = max((int) ($request->input('page', $request->query('page', 1))), 1);
        $perPage = min(max((int) ($request->input('per_page', $request->query('per_page', 10))), 1), 100);

        // Sorting (restrict to safe columns)
        $allowedSortColumns = ['sd.proposal_code'];
        $sortBy = (string) ($request->input('sort_by', $request->query('sort_by', 'sd.proposal_code')));
        $sortBy = in_array($sortBy, $allowedSortColumns, true) ? $sortBy : 'sd.proposal_code';
        $sortDir = strtolower((string) ($request->input('sort', $request->query('sort', 'asc')))) === 'desc' ? 'desc' : 'asc';

        // Derive actual users table from your User model
        $userTable = (new User)->getTable(); // e.g., 'users' or 'utxvj_users'

        // ---- Base Eloquent query using relationships (no raw SQL text) ----
        $base = Submissions::query()
            // Eager-load relations used in the response
            ->with([
                // project title
                'submissionData:submission_id,public_title,proposal_code',
                // program -> program title
                'program.submissionData:submission_id,public_title',
                // current status
                'currentStatus:status_id,title',
            ])
            // Filter by search via relation (submission_data.public_title)
            ->when($search !== '', function ($q) use ($search) {
                $q->whereHas('submissionData', function ($sq) use ($search) {
                    $sq->where('public_title', 'like', '%' . $search . '%');
                });
            })
            // Status filter
            ->whereIn('utxvj_pm_submissions.current_status', [16, 22, 38, 46, 50]);

        // Count without any join that could duplicate rows
        $totalRecords = (clone $base)->count();
        $totalPages   = (int) ceil($totalRecords / $perPage);
        $hasNext      = $page < $totalPages;
        $hasPrev      = $page > 1;

        // For sorting by related column (sd.proposal_code), add a LEFT JOIN only for ordering
        $pageQuery = (clone $base)
            ->select('utxvj_pm_submissions.*') // keep model hydration intact
            ->leftJoin('utxvj_pm_submission_data as sd', 'sd.submission_id', '=', 'utxvj_pm_submissions.submission_id')
            ->leftJoin($userTable . ' as u', 'u.id', '=', 'utxvj_pm_submissions.user_id') // to expose project_leader
            ->addSelect(DB::raw('u.name as project_leader'))
            ->orderBy('sd.proposal_code', $sortDir);

        // Paginate (manual numbers so we can return your exact shape)
        $items = $pageQuery->paginate($perPage, ['*'], 'page', $page);

        // Map to your required shape using loaded relations
        $data = $items->getCollection()->map(function (Submissions $s) {
            return [
                'submission_id'  => (int) $s->submission_id,
                'program_title'  => optional(optional($s->program)->submissionData)->public_title,
                'project_title'  => optional($s->submissionData)->public_title,
                // from joined alias; falls back to null if join didn't find a user
                'project_leader' => $s->getAttribute('project_leader'),
                'current_status' => optional($s->currentStatus)->title,
            ];
        })->all();

        return response()->json([
            'data' => $data,
            'pagination' => [
                'current_page'     => $items->currentPage(),
                'per_page'         => $items->perPage(),
                'total_records'    => $totalRecords,
                'total_pages'      => $totalPages,
                'has_next_page'    => $hasNext,
                'has_previous_page'=> $hasPrev,
            ],
        ]);
    }
}
