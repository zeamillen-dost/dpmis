<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Models\Submissions;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use App\Models\SubmissionLibItems;
use Illuminate\Container\Attributes\Log;
use Illuminate\Support\Facades\Log as FacadesLog;

class CouncilAPIController extends Controller
{
  
    // public function getProjectDetails(Request $request)
    //   {
    //     // Inputs (JSON or query string both work)
    //     $search      = trim((string) $request->input('search', ''));
    //     $searchParam = $search !== '' ? "%{$search}%" : null;

    //     $page    = max(1, (int) $request->input('page', 1));
    //     $perPage = max(1, min(100, (int) $request->input('per_page', 10)));
    //     $offset  = ($page - 1) * $perPage;

    //     $allowedSort = ['proposal_code', 'submission_id'];
    //     $sortByInput = $request->input('sort_by');
    //     $sortBy      = in_array($sortByInput, $allowedSort, true) ? $sortByInput : 'proposal_code';
    //     $sortDir     = strtolower($request->input('sort')) === 'desc' ? 'desc' : 'asc';

    //     $statusFilter = [16, 22, 38, 46, 50];

    //     // ---------- Count total distinct submissions ----------
    //     $totalRecords = (int) Submissions::query()
    //         ->from('utxvj_pm_submissions as s')
    //         ->join('utxvj_pm_submission_data as sd', 'sd.submission_id', '=', 's.submission_id')
    //         ->when($searchParam, fn($q) =>
    //             $q->whereRaw('TRIM(LOWER(sd.public_title)) LIKE TRIM(LOWER(?))', [$searchParam])
    //         )
    //         ->whereIn('s.current_status', $statusFilter)
    //         ->distinct('sd.submission_id')
    //         ->count('sd.submission_id');

    //     // ---------- Main aggregated query (Eloquent builder) ----------
    //     $rows = Submissions::query()
    //         ->from('utxvj_pm_submissions as s')
    //         ->join('utxvj_pm_submission_data as sd', 'sd.submission_id', '=', 's.submission_id')
    //         ->leftJoin('utxvj_pm_submission_data as sd_program', 'sd_program.submission_id', '=', 's.program_id')
    //         ->leftJoin('utxvj_pm_submission_lib as lib', function ($j) {
    //             $j->on('sd.submission_id', '=', 'lib.submission_id')
    //               ->whereNotNull('lib.submission_id');
    //         })
    //         ->leftJoin('utxvj_pm_submission_lib_items as libitem', function ($j) {
    //             $j->on('lib.lib_id', '=', 'libitem.lib_id')
    //               ->whereNotNull('lib.lib_id');
    //         })
    //         ->leftJoin('utxvj_pm_agencies as agencies', 'agencies.agency_id', '=', 'sd.implementing_agency_id')
    //         ->leftJoin('utxvj_pm_statuses as statuses', 'statuses.status_id', '=', 's.current_status')
    //         ->leftJoin('utxvj_pm_personal_service_items as psi', 'libitem.ps_item_id', '=', 'psi.ps_item_id')
    //         ->leftJoin('utxvj_pm_personal_services as ps', 'psi.ps_id', '=', 'ps.ps_id')
    //         ->leftJoin('utxvj_pm_ftm_progress as prog', 'lib.lib_id', '=', 'prog.lib_id')
    //         ->leftJoin('utxvj_users as user', 'user.id', '=', 's.user_id')
    //         ->leftJoin('utxvj_pm_call_proposals as callproposals', 'callproposals.call_proposal_id', '=', 's.call_proposal_id')
    //         ->leftJoin('utxvj_pm_agencies as monitor_agency', 'monitor_agency.agency_id', '=', 'callproposals.agency_id')
    //         ->leftJoin('utxvj_pm_agencies as ps_agency_title', function ($j) {
    //             $j->on('ps_agency_title.agency_id', '=', 'libitem.agency_id')
    //               ->where('libitem.item', 1)->where('libitem.cost_type', 1);
    //         })
    //         ->leftJoin('utxvj_pm_agencies as mooe_agency_title', function ($j) {
    //             $j->on('mooe_agency_title.agency_id', '=', 'libitem.agency_id')
    //               ->where('libitem.item', 2)->where('libitem.cost_type', 1);
    //         })
    //         ->leftJoin('utxvj_pm_agencies as co_agency_title', function ($j) {
    //             $j->on('co_agency_title.agency_id', '=', 'libitem.agency_id')
    //               ->where('libitem.item', 3)->where('libitem.cost_type', 1);
    //         })
    //         ->when($searchParam, fn($q) =>
    //             $q->whereRaw('TRIM(LOWER(sd.public_title)) LIKE TRIM(LOWER(?))', [$searchParam])
    //         )
    //         ->whereIn('s.current_status', $statusFilter)
    //         ->selectRaw("
    //             CAST(sd.submission_id AS CHAR) AS submission_id_sd,
    //             CAST(s.submission_id  AS CHAR) AS submission_id_s,
    //             sd.submission_id                       AS submission_id,
    //             user.name                              AS project_leader,

    //             -- wrap non-grouped columns to satisfy ONLY_FULL_GROUP_BY
    //             MAX(sd.proposal_code)                  AS proposal_code,
    //             MAX(sd_program.public_title)           AS program_title,
    //             MAX(sd.public_title)                   AS project_title,
    //             MAX(sd.objectives)                     AS objectives,
    //             MAX(sd.description)                    AS description,
    //             MAX(sd.economic_impact)                AS economic_impact,
    //             MAX(sd.target_start_date)              AS target_start_date,
    //             MAX(sd.target_completion_date)         AS target_completion_date,
    //             MAX(statuses.title)                    AS current_status,
    //             MAX(agencies.title)                    AS implementing_agency,
    //             MAX(CASE WHEN callproposals.agency_id = 0 THEN 'DOST' ELSE monitor_agency.title END) AS monitoring_agency,

    //             lib.submission_id                      AS lib_submission_id,
    //             lib.lib_id                              AS lib_id,
    //             MAX(prog.projectYear)                  AS projectYear,
    //             libitem.counterpart_agency_id          AS counterpart_agency_id,

    //             -- PS
    //             SUM(CASE WHEN libitem.item = 1 AND libitem.cost_type = 0
    //                 THEN COALESCE(libitem.ps_quantity,0)*COALESCE(libitem.ps_num_duration,0)*COALESCE(psi.salary,0) ELSE 0 END) AS ps_direct_cost,
    //             SUM(CASE WHEN libitem.item = 1 AND libitem.cost_type = 1
    //                 THEN COALESCE(libitem.ps_quantity,0)*COALESCE(libitem.ps_num_duration,0)*COALESCE(psi.salary,0) ELSE 0 END) AS ps_indirect_cost,

    //             -- MOOE
    //             SUM(CASE WHEN libitem.item = 2 AND libitem.cost_type = 0 THEN COALESCE(libitem.amount,0)  ELSE 0 END) AS mooe_direct_cost,
    //             SUM(CASE WHEN libitem.item = 2 AND libitem.cost_type = 1 THEN COALESCE(libitem.amount,0)  ELSE 0 END) AS mooe_indirect_cost,

    //             -- CO
    //             SUM(CASE WHEN libitem.item = 3 AND libitem.cost_type = 0 THEN COALESCE(libitem.co_amount,0) ELSE 0 END) AS co_direct_cost,
    //             SUM(CASE WHEN libitem.item = 3 AND libitem.cost_type = 1 THEN COALESCE(libitem.co_amount,0) ELSE 0 END) AS co_indirect_cost,

    //             MAX(ps_agency_title.title)             AS ps_indirect_agency,
    //             MAX(mooe_agency_title.title)           AS mooe_indirect_agency,
    //             MAX(co_agency_title.title)             AS co_indirect_agency
    //         ")
    //         ->groupBy([
    //             'sd.submission_id',
    //             'lib.lib_id',
    //             'libitem.counterpart_agency_id',
    //             'user.name',
    //         ])
    //         // allow sorting by proposal_code (alias) or submission_id
    //         ->when($sortBy === 'submission_id',
    //             fn($q) => $q->orderBy('sd.submission_id', $sortDir),
    //             fn($q) => $q->orderBy('proposal_code', $sortDir)
    //         )
    //         ->skip($offset)
    //         ->take($perPage)
    //         ->get();

    //     // ---------- Reshape into nested structure ----------
    //     $projects = [];
    //     foreach ($rows as $row) {
    //         $submissionId = $row->submission_id_sd ?? $row->submission_id_s ?? null;
    //         $libId        = $row->lib_id;
    //         $key          = "{$submissionId}_{$libId}";

    //         if (!isset($projects[$key])) {
    //             $projects[$key] = [
    //                 'submission_id' => $submissionId,
    //                 'details' => [
    //                     'project_leader'         => $row->project_leader,
    //                     'proposal_code'          => $row->proposal_code,
    //                     'program_title'          => $row->program_title,
    //                     'project_title'          => $row->project_title,
    //                     'target_start_date'      => $row->target_start_date,
    //                     'target_completion_date' => $row->target_completion_date,
    //                     'objectives'             => $row->objectives,
    //                     'description'            => $row->description,
    //                     'economic_impact'        => $row->economic_impact,
    //                     'current_status'         => $row->current_status,
    //                     'implementing_agency'    => $row->implementing_agency,
    //                     'monitoring_agency'      => $row->monitoring_agency,
    //                 ],
    //                 'lib' => [
    //                     'lib_id'        => $row->lib_id,
    //                     'submission_id' => $row->submission_id,
    //                     'projectYear'   => $row->projectYear,
    //                 ],
    //                 'amount_summary' => [
    //                     'dost'        => null,
    //                     'counterpart' => [],
    //                 ],
    //             ];
    //         }

    //         $amountSummary = [
    //             'counterpart_agency_id'  => $row->counterpart_agency_id,
    //             'ps_direct_cost'         => (float) $row->ps_direct_cost,
    //             'ps_indirect_cost'       => (float) $row->ps_indirect_cost,
    //             'ps_monitoring_agency'   => $row->ps_indirect_agency,
    //             'total_ps'               => (float) $row->ps_direct_cost + (float) $row->ps_indirect_cost,

    //             'mooe_direct_cost'       => (float) $row->mooe_direct_cost,
    //             'mooe_indirect_cost'     => (float) $row->mooe_indirect_cost,
    //             'mooe_monitoring_agency' => $row->mooe_indirect_agency,
    //             'total_mooe'             => (float) $row->mooe_direct_cost + (float) $row->mooe_indirect_cost,

    //             'co_direct_cost'         => (float) $row->co_direct_cost,
    //             'co_indirect_cost'       => (float) $row->co_indirect_cost,
    //             'co_monitoring_agency'   => $row->co_indirect_agency,
    //             'total_co'               => (float) $row->co_direct_cost + (float) $row->co_indirect_cost,
    //         ];

    //         $counterpart = [
    //             'counterpart_agency_id' => $row->counterpart_agency_id,
    //             'total_ps'              => (float) $row->ps_direct_cost + (float) $row->ps_indirect_cost,
    //             'total_mooe'            => (float) $row->mooe_direct_cost + (float) $row->mooe_indirect_cost,
    //             'total_co'              => (float) $row->co_direct_cost + (float) $row->co_indirect_cost,
    //         ];

    //         if ((int) ($row->counterpart_agency_id ?? 0) === 0) {
    //             $projects[$key]['amount_summary']['dost'] = $amountSummary;
    //         } else {
    //             $projects[$key]['amount_summary']['counterpart'][] = $counterpart;
    //         }
    //     }

    //     $projects   = array_values($projects);
    //     $totalPages = (int) ceil($totalRecords / $perPage);

    //     return response()->json([
    //         'data' => $projects,
    //         'pagination' => [
    //             'current_page'      => $page,
    //             'per_page'          => $perPage,
    //             'total_records'     => $totalRecords,
    //             'total_pages'       => $totalPages,
    //             'has_next_page'     => $page < $totalPages,
    //             'has_previous_page' => $page > 1,
    //         ],
    //     ]);
    // }




    public function listAllStatuses(Request $request)
    {
        // Pagination & sorting
        $perPage = $request->input('per_page', 25);
        $all     = is_string($perPage) && strtolower($perPage) === 'all';
        $perPage = $all ? null : max(1, min(200, (int) $perPage));
        $page    = max(1, (int) $request->input('page', 1));

        $allowedSort = [
            'submission_status_id', 'submission_id', 'status_id',
            'agency_status_id', 'agency_status_type',
            'date_created', 'date_modified', 'is_closed',
        ];
        $sortBy = $request->input('sort_by', 'submission_status_id');
        if (! in_array($sortBy, $allowedSort, true)) $sortBy = 'submission_status_id';
        $sortDir = strtolower($request->input('sort', 'desc')) === 'asc' ? 'asc' : 'desc';

        // Optional filters
        $submissionId    = $request->input('submission_id');
        $statusId        = $request->input('status_id');         // from utxvj_pm_statuses
        $agencyStatusId  = $request->input('agency_status_id');  // agency-provided id
        $isClosed        = $request->input('is_closed');         // 0/1
        $dateFrom        = $request->input('date_from');         // on ss.date_created
        $dateTo          = $request->input('date_to');

        // If these tables live on a separate connection, switch to ->connection('dpmis')
        $base = DB::table('utxvj_pm_submission_statuses as ss')
            ->leftJoin('utxvj_pm_statuses as st', 'st.status_id', '=', 'ss.status_id')
            ->select([
                'ss.submission_status_id',
                'ss.submission_id',
                'ss.status_id',
                'ss.date_modified',
                'ss.date_actual',
                'ss.user_id',
                'ss.round',
                'ss.transition_id',
                'ss.date_created',
                'ss.remarks',
                'ss.agency_status_id',
                'ss.agency_status_name',
                'ss.agency_status_type',
                'ss.agency_created_by',
                'ss.evaluation_level',
                'ss.is_closed',
                'ss.is_council_notified',

                // Lookup fields
                'st.title as status_title',
                'st.description as status_description',
                'st.legend as status_legend',
            ]);

        // Apply filters
        if ($submissionId !== null && $submissionId !== '') {
            $base->where('ss.submission_id', (int) $submissionId);
        }
        if ($statusId !== null && $statusId !== '') {
            $base->where('ss.status_id', (int) $statusId);
        }
        if ($agencyStatusId !== null && $agencyStatusId !== '') {
            $base->where('ss.agency_status_id', (int) $agencyStatusId);
        }
        if ($isClosed !== null && $isClosed !== '') {
            $base->where('ss.is_closed', (int) $isClosed);
        }
        if ($dateFrom) {
            $base->whereDate('ss.date_created', '>=', Carbon::parse($dateFrom)->toDateString());
        }
        if ($dateTo) {
            $base->whereDate('ss.date_created', '<=', Carbon::parse($dateTo)->toDateString());
        }

        // Count before pagination
        $totalRecords = (clone $base)->count();

        // Sorting
        $base->orderBy("ss.$sortBy", $sortDir);

        // Fetch
        if ($all) {
            $rows = $base->get();
            $pagination = [
                'current_page'      => 1,
                'per_page'          => 'all',
                'total_records'     => $totalRecords,
                'total_pages'       => 1,
                'has_next_page'     => false,
                'has_previous_page' => false,
            ];
        } else {
            $offset = ($page - 1) * $perPage;
            $rows   = $base->offset($offset)->limit($perPage)->get();
            $totalPages = (int) ceil($totalRecords / $perPage);
            $pagination = [
                'current_page'      => $page,
                'per_page'          => $perPage,
                'total_records'     => $totalRecords,
                'total_pages'       => $totalPages,
                'has_next_page'     => $page < $totalPages,
                'has_previous_page' => $page > 1,
            ];
        }

        return response()->json([
            'data'       => $rows,
            'pagination' => $pagination,
        ]);
    }





    public function searchProjects(Request $request)
    {
        // Optional: belt-and-suspenders check (middleware already enforces this)
        if (! $request->user()?->tokenCan('dpmis:read')) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        // Validate inputs
        $validated = $request->validate([
            'search'     => ['nullable','string'],
            'page'       => ['nullable','integer','min:1'],
            'per_page'   => ['nullable','integer','min:1','max:100'],
            'sort_by'    => ['nullable','in:proposal_code,submission_id'],
            'sort'       => ['nullable','in:asc,desc'],
        ]);

        $search  = trim((string)($validated['search'] ?? ''));
        $page    = (int)($validated['page'] ?? 1);
        $perPage = (int)($validated['per_page'] ?? 10);

        // Whitelisted sort fields -> map to real columns
        $map = [
            'proposal_code' => 'sd.proposal_code',
            'submission_id' => 's.submission_id',
        ];
        $sortBy = $validated['sort_by'] ?? 'proposal_code';
        $sortCol = $map[$sortBy] ?? 'sd.proposal_code';
        $sortDir = $validated['sort'] ?? 'asc';

        $statusFilter = [16, 22, 38, 46, 50];

        $base = \App\Models\Submissions::query()
            ->from('utxvj_pm_submissions as s')
            ->join('utxvj_pm_submission_data as sd', 'sd.submission_id', '=', 's.submission_id')
            ->leftJoin('utxvj_pm_submission_data as sd_program', 'sd_program.submission_id', '=', 's.program_id')
            ->leftJoin('utxvj_pm_statuses as statuses', 'statuses.status_id', '=', 's.current_status')
            ->leftJoin('users as u', 'u.id', '=', 's.user_id')
            ->whereIn('s.current_status', $statusFilter);

        if ($search !== '') {
            $base->whereRaw('LOWER(TRIM(sd.public_title)) LIKE LOWER(TRIM(?))', ['%'.$search.'%']);
        }

        $paginator = $base->select([
                's.submission_id',
                DB::raw('sd_program.public_title as program_title'),
                DB::raw('sd.public_title as project_title'),
                DB::raw('u.name as project_leader'),
                DB::raw('statuses.title as current_status'),
            ])
            ->orderBy($sortCol, $sortDir)          // use orderBy (safe via whitelist)
            ->paginate($perPage, ['*'], 'page', $page);

        return response()->json([
            'data' => $paginator->getCollection()->map(fn($r) => [
                'submission_id'  => $r->submission_id,
                'program_title'  => $r->program_title,
                'project_title'  => $r->project_title,
                'project_leader' => $r->project_leader,
                'current_status' => $r->current_status,
            ]),
            'pagination' => [
                'current_page'   => $paginator->currentPage(),
                'per_page'       => $paginator->perPage(),
                'total_records'  => $paginator->total(),
                'total_pages'    => $paginator->lastPage(),
                'has_next_page'  => $paginator->currentPage() < $paginator->lastPage(),
                'has_previous_page' => $paginator->currentPage() > 1,
            ],
        ]);
    }



    public function listEquipment(Request $request)
    {
        if (! $request->user()?->tokenCan('dpmis:read')) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        $validated = $request->validate([
            'page'     => ['nullable','integer','min:1'],
            'per_page' => ['nullable','integer','min:1','max:100'],
            'sort_by'  => ['nullable','in:co_description,proposal_code,date_modified'],
            'sort'     => ['nullable','in:asc,desc'],
            'debug'    => ['nullable','boolean'],
        ]);

        $page     = (int)($validated['page'] ?? 1);
        $perPage  = (int)($validated['per_page'] ?? 10);
        $offset   = ($page - 1) * $perPage;
        $sortBy   = $validated['sort_by'] ?? 'co_description';
        $sortDir  = $validated['sort'] ?? 'asc';
        $debug    = (bool)($validated['debug'] ?? false);

        $statusFilter = [50, 46];

        // Count (distinct submission_id + co_description)
        $totalRecords = (int) SubmissionLibItems::query()
            ->from('utxvj_pm_submission_lib_items as lb')
            ->join('utxvj_pm_submission_lib as lib', 'lib.lib_id', '=', 'lb.lib_id')
            ->join('utxvj_pm_submissions as sub', 'sub.submission_id', '=', 'lib.submission_id')
            ->where('lb.item', 3)
            ->whereIn('sub.current_status', $statusFilter)
            ->selectRaw('COUNT(DISTINCT CONCAT(lib.submission_id, ":", COALESCE(lb.co_description,""))) as total')
            ->value('total');

        $totalPages = max(1, (int)ceil($totalRecords / max(1, $perPage)));

        // Main page
        $selects = [
            'lb.co_description',
            'lb.co_quantity',
            DB::raw('COALESCE(age.title, counterpart_age.title, lb.counterpart_dost) as implementing_agency'),
            'lib.submission_id',
            'data.proposal_code',
            DB::raw('sub.date_status_modified as date_modified'),
        ];

        $sortMap = [
            'co_description' => 'lb.co_description',
            'proposal_code'  => 'data.proposal_code',
            'date_modified'  => 'sub.date_status_modified',
        ];

        $rows = SubmissionLibItems::query()
            ->from('utxvj_pm_submission_lib_items as lb')
            ->with([
                // keep 'agency' here only if you added the relation method
                // 'agency:agency_id,title',
                'counterpartAgency:agency_id,title',
                'counterpartDost:agency_id,title',
                'lib.submission:submission_id,current_status,date_status_modified,program_id,user_id',
                'lib.submissionData:submission_id,proposal_code',
            ])
            ->leftJoin('utxvj_pm_agencies as age', 'age.agency_id', '=', 'lb.agency_id')
            ->leftJoin('utxvj_pm_agencies as counterpart_age', 'counterpart_age.agency_id', '=', 'lb.counterpart_dost')
            ->leftJoin('utxvj_pm_submission_lib as lib', 'lib.lib_id', '=', 'lb.lib_id')
            ->leftJoin('utxvj_pm_submission_data as data', 'data.submission_id', '=', 'lib.submission_id')
            ->leftJoin('utxvj_pm_submissions as sub', 'sub.submission_id', '=', 'lib.submission_id')
            ->where('lb.item', 3)
            ->whereIn('sub.current_status', $statusFilter)
            ->distinct()
            ->select($selects)
            ->orderBy($sortMap[$sortBy] ?? 'lb.co_description', $sortDir)
            ->offset($offset)
            ->limit($perPage)
            ->get();

        $data = $rows->map(function ($r) use ($debug) {
            $item = [
                'co_description'      => $r->co_description,
                'co_quantity'         => isset($r->co_quantity) ? (int)$r->co_quantity : null,
                'implementing_agency' => $r->implementing_agency
                    // if you kept 'agency' in with(), uncomment next line:
                    // ?? optional($r->agency)->title
                    ?? optional($r->counterpartAgency)->title
                    ?? optional($r->counterpartDost)->title
                    ?? null,
                'submission_id'       => isset($r->submission_id) ? (int)$r->submission_id : null,
                'proposal_code'       => $r->proposal_code
                    ?? optional(optional($r->lib)->submissionData)->proposal_code
                    ?? null,
                'date_modified'       => $r->date_modified
                    ?? optional(optional($r->lib)->submission)->date_status_modified
                    ?? null,
            ];
            if ($debug) {
                $item['has_data_row'] = $r->proposal_code !== null ? 1 : 0;
            }
            return $item;
        });

        return response()->json([
            'data' => $data,
            'pagination' => [
                'current_page'      => $page,
                'per_page'          => $perPage,
                'total_records'     => $totalRecords,
                'total_pages'       => $totalPages,
                'has_next_page'     => $page < $totalPages,
                'has_previous_page' => $page > 1,
            ],
        ]);
    }

}
