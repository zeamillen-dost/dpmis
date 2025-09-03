<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Models\Submissions;
use App\Models\User;
use Illuminate\Support\Facades\DB;


class CouncilAPIController extends Controller
{
  
    public function getProjectDetails(Request $request)
      {
        // Inputs (JSON or query string both work)
        $search      = trim((string) $request->input('search', ''));
        $searchParam = $search !== '' ? "%{$search}%" : null;

        $page    = max(1, (int) $request->input('page', 1));
        $perPage = max(1, min(100, (int) $request->input('per_page', 10)));
        $offset  = ($page - 1) * $perPage;

        $allowedSort = ['proposal_code', 'submission_id'];
        $sortByInput = $request->input('sort_by');
        $sortBy      = in_array($sortByInput, $allowedSort, true) ? $sortByInput : 'proposal_code';
        $sortDir     = strtolower($request->input('sort')) === 'desc' ? 'desc' : 'asc';

        $statusFilter = [16, 22, 38, 46, 50];

        // ---------- Count total distinct submissions ----------
        $totalRecords = (int) Submissions::query()
            ->from('utxvj_pm_submissions as s')
            ->join('utxvj_pm_submission_data as sd', 'sd.submission_id', '=', 's.submission_id')
            ->when($searchParam, fn($q) =>
                $q->whereRaw('TRIM(LOWER(sd.public_title)) LIKE TRIM(LOWER(?))', [$searchParam])
            )
            ->whereIn('s.current_status', $statusFilter)
            ->distinct('sd.submission_id')
            ->count('sd.submission_id');

        // ---------- Main aggregated query (Eloquent builder) ----------
        $rows = Submissions::query()
            ->from('utxvj_pm_submissions as s')
            ->join('utxvj_pm_submission_data as sd', 'sd.submission_id', '=', 's.submission_id')
            ->leftJoin('utxvj_pm_submission_data as sd_program', 'sd_program.submission_id', '=', 's.program_id')
            ->leftJoin('utxvj_pm_submission_lib as lib', function ($j) {
                $j->on('sd.submission_id', '=', 'lib.submission_id')
                  ->whereNotNull('lib.submission_id');
            })
            ->leftJoin('utxvj_pm_submission_lib_items as libitem', function ($j) {
                $j->on('lib.lib_id', '=', 'libitem.lib_id')
                  ->whereNotNull('lib.lib_id');
            })
            ->leftJoin('utxvj_pm_agencies as agencies', 'agencies.agency_id', '=', 'sd.implementing_agency_id')
            ->leftJoin('utxvj_pm_statuses as statuses', 'statuses.status_id', '=', 's.current_status')
            ->leftJoin('utxvj_pm_personal_service_items as psi', 'libitem.ps_item_id', '=', 'psi.ps_item_id')
            ->leftJoin('utxvj_pm_personal_services as ps', 'psi.ps_id', '=', 'ps.ps_id')
            ->leftJoin('utxvj_pm_ftm_progress as prog', 'lib.lib_id', '=', 'prog.lib_id')
            ->leftJoin('utxvj_users as user', 'user.id', '=', 's.user_id')
            ->leftJoin('utxvj_pm_call_proposals as callproposals', 'callproposals.call_proposal_id', '=', 's.call_proposal_id')
            ->leftJoin('utxvj_pm_agencies as monitor_agency', 'monitor_agency.agency_id', '=', 'callproposals.agency_id')
            ->leftJoin('utxvj_pm_agencies as ps_agency_title', function ($j) {
                $j->on('ps_agency_title.agency_id', '=', 'libitem.agency_id')
                  ->where('libitem.item', 1)->where('libitem.cost_type', 1);
            })
            ->leftJoin('utxvj_pm_agencies as mooe_agency_title', function ($j) {
                $j->on('mooe_agency_title.agency_id', '=', 'libitem.agency_id')
                  ->where('libitem.item', 2)->where('libitem.cost_type', 1);
            })
            ->leftJoin('utxvj_pm_agencies as co_agency_title', function ($j) {
                $j->on('co_agency_title.agency_id', '=', 'libitem.agency_id')
                  ->where('libitem.item', 3)->where('libitem.cost_type', 1);
            })
            ->when($searchParam, fn($q) =>
                $q->whereRaw('TRIM(LOWER(sd.public_title)) LIKE TRIM(LOWER(?))', [$searchParam])
            )
            ->whereIn('s.current_status', $statusFilter)
            ->selectRaw("
                CAST(sd.submission_id AS CHAR) AS submission_id_sd,
                CAST(s.submission_id  AS CHAR) AS submission_id_s,
                sd.submission_id                       AS submission_id,
                user.name                              AS project_leader,

                -- wrap non-grouped columns to satisfy ONLY_FULL_GROUP_BY
                MAX(sd.proposal_code)                  AS proposal_code,
                MAX(sd_program.public_title)           AS program_title,
                MAX(sd.public_title)                   AS project_title,
                MAX(sd.objectives)                     AS objectives,
                MAX(sd.description)                    AS description,
                MAX(sd.economic_impact)                AS economic_impact,
                MAX(sd.target_start_date)              AS target_start_date,
                MAX(sd.target_completion_date)         AS target_completion_date,
                MAX(statuses.title)                    AS current_status,
                MAX(agencies.title)                    AS implementing_agency,
                MAX(CASE WHEN callproposals.agency_id = 0 THEN 'DOST' ELSE monitor_agency.title END) AS monitoring_agency,

                lib.submission_id                      AS lib_submission_id,
                lib.lib_id                              AS lib_id,
                MAX(prog.projectYear)                  AS projectYear,
                libitem.counterpart_agency_id          AS counterpart_agency_id,

                -- PS
                SUM(CASE WHEN libitem.item = 1 AND libitem.cost_type = 0
                    THEN COALESCE(libitem.ps_quantity,0)*COALESCE(libitem.ps_num_duration,0)*COALESCE(psi.salary,0) ELSE 0 END) AS ps_direct_cost,
                SUM(CASE WHEN libitem.item = 1 AND libitem.cost_type = 1
                    THEN COALESCE(libitem.ps_quantity,0)*COALESCE(libitem.ps_num_duration,0)*COALESCE(psi.salary,0) ELSE 0 END) AS ps_indirect_cost,

                -- MOOE
                SUM(CASE WHEN libitem.item = 2 AND libitem.cost_type = 0 THEN COALESCE(libitem.amount,0)  ELSE 0 END) AS mooe_direct_cost,
                SUM(CASE WHEN libitem.item = 2 AND libitem.cost_type = 1 THEN COALESCE(libitem.amount,0)  ELSE 0 END) AS mooe_indirect_cost,

                -- CO
                SUM(CASE WHEN libitem.item = 3 AND libitem.cost_type = 0 THEN COALESCE(libitem.co_amount,0) ELSE 0 END) AS co_direct_cost,
                SUM(CASE WHEN libitem.item = 3 AND libitem.cost_type = 1 THEN COALESCE(libitem.co_amount,0) ELSE 0 END) AS co_indirect_cost,

                MAX(ps_agency_title.title)             AS ps_indirect_agency,
                MAX(mooe_agency_title.title)           AS mooe_indirect_agency,
                MAX(co_agency_title.title)             AS co_indirect_agency
            ")
            ->groupBy([
                'sd.submission_id',
                'lib.lib_id',
                'libitem.counterpart_agency_id',
                'user.name',
            ])
            // allow sorting by proposal_code (alias) or submission_id
            ->when($sortBy === 'submission_id',
                fn($q) => $q->orderBy('sd.submission_id', $sortDir),
                fn($q) => $q->orderBy('proposal_code', $sortDir)
            )
            ->skip($offset)
            ->take($perPage)
            ->get();

        // ---------- Reshape into nested structure ----------
        $projects = [];
        foreach ($rows as $row) {
            $submissionId = $row->submission_id_sd ?? $row->submission_id_s ?? null;
            $libId        = $row->lib_id;
            $key          = "{$submissionId}_{$libId}";

            if (!isset($projects[$key])) {
                $projects[$key] = [
                    'submission_id' => $submissionId,
                    'details' => [
                        'project_leader'         => $row->project_leader,
                        'proposal_code'          => $row->proposal_code,
                        'program_title'          => $row->program_title,
                        'project_title'          => $row->project_title,
                        'target_start_date'      => $row->target_start_date,
                        'target_completion_date' => $row->target_completion_date,
                        'objectives'             => $row->objectives,
                        'description'            => $row->description,
                        'economic_impact'        => $row->economic_impact,
                        'current_status'         => $row->current_status,
                        'implementing_agency'    => $row->implementing_agency,
                        'monitoring_agency'      => $row->monitoring_agency,
                    ],
                    'lib' => [
                        'lib_id'        => $row->lib_id,
                        'submission_id' => $row->submission_id,
                        'projectYear'   => $row->projectYear,
                    ],
                    'amount_summary' => [
                        'dost'        => null,
                        'counterpart' => [],
                    ],
                ];
            }

            $amountSummary = [
                'counterpart_agency_id'  => $row->counterpart_agency_id,
                'ps_direct_cost'         => (float) $row->ps_direct_cost,
                'ps_indirect_cost'       => (float) $row->ps_indirect_cost,
                'ps_monitoring_agency'   => $row->ps_indirect_agency,
                'total_ps'               => (float) $row->ps_direct_cost + (float) $row->ps_indirect_cost,

                'mooe_direct_cost'       => (float) $row->mooe_direct_cost,
                'mooe_indirect_cost'     => (float) $row->mooe_indirect_cost,
                'mooe_monitoring_agency' => $row->mooe_indirect_agency,
                'total_mooe'             => (float) $row->mooe_direct_cost + (float) $row->mooe_indirect_cost,

                'co_direct_cost'         => (float) $row->co_direct_cost,
                'co_indirect_cost'       => (float) $row->co_indirect_cost,
                'co_monitoring_agency'   => $row->co_indirect_agency,
                'total_co'               => (float) $row->co_direct_cost + (float) $row->co_indirect_cost,
            ];

            $counterpart = [
                'counterpart_agency_id' => $row->counterpart_agency_id,
                'total_ps'              => (float) $row->ps_direct_cost + (float) $row->ps_indirect_cost,
                'total_mooe'            => (float) $row->mooe_direct_cost + (float) $row->mooe_indirect_cost,
                'total_co'              => (float) $row->co_direct_cost + (float) $row->co_indirect_cost,
            ];

            if ((int) ($row->counterpart_agency_id ?? 0) === 0) {
                $projects[$key]['amount_summary']['dost'] = $amountSummary;
            } else {
                $projects[$key]['amount_summary']['counterpart'][] = $counterpart;
            }
        }

        $projects   = array_values($projects);
        $totalPages = (int) ceil($totalRecords / $perPage);

        return response()->json([
            'data' => $projects,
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
