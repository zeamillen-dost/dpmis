<?php

namespace App\Http\Controllers;

use App\Models\Libraries\Agencies;
use App\Models\Libraries\DostPillars;
use App\Models\Libraries\PriorityAreas;
use App\Models\Libraries\SDG;
use App\Models\Libraries\SixPs;
use App\Models\Libraries\Socioeconomic;
use App\Models\SiteOfImplementation;
use App\Models\SubmissionImplementationSitesBudget;
use App\Models\SubmissionProgramEquipments;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Models\Submissions;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use App\Models\SubmissionLibItems;
// use Illuminate\Container\Attributes\Log;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log as FacadesLog;
use App\Models\APISubmissionTmpLogs;
use App\Models\API as ApiConfig;
use App\Models\SubmissionFiles;
use Illuminate\Support\Str;


use App\Models\SubmissionData;
use App\Models\API;
use App\Models\APILibTmpLogs;
use App\Models\APILogs;
use App\Models\SubmissionLib;
use Illuminate\Support\Facades\Mail;

class SPHEREController extends Controller
{
    public function projectList(Request $request)
{
    $search = $request->filled('search')
        ? trim($request->input('search'))
        : null;

    $searchParam = $search ? '%' . $search . '%' : null;

    $page = (int) $request->input('page', 1);
    $perPage = (int) $request->input('per_page', 10);

    if ($page < 1) {
        $page = 1;
    }

    if ($perPage < 1) {
        $perPage = 10;
    }

    if ($perPage > 100) {
        $perPage = 100;
    }

    $offset = ($page - 1) * $perPage;

    /*
    |--------------------------------------------------------------------------
    | Safe sorting
    |--------------------------------------------------------------------------
    | Do not directly inject request sort values into SQL.
    */
    $allowedSortColumns = [
        'proposal_code' => 'sd.proposal_code',
        'submission_id' => 'sd.submission_id',
    ];

    $sortByInput = $request->input('sort_by', 'proposal_code');

    $sortBy = $allowedSortColumns[$sortByInput] ?? 'sd.proposal_code';

    $sort = strtolower($request->input('sort', 'asc')) === 'desc'
        ? 'DESC'
        : 'ASC';

    /*
    |--------------------------------------------------------------------------
    | Statuses to exclude
    |--------------------------------------------------------------------------
    | I included status 11 here also because your main Joomla query excludes it,
    | but your count query did not. This keeps pagination accurate.
    */
    $excludedStatuses = [
        1, 8, 11, 15, 19, 21, 23, 26, 28, 31, 48, 49
    ];

    $excludedStatusPlaceholders = implode(',', array_fill(0, count($excludedStatuses), '?'));

    /*
    |--------------------------------------------------------------------------
    | Count total records
    |--------------------------------------------------------------------------
    */
    $countSql = "
        SELECT COUNT(DISTINCT sd.submission_id) AS total
        FROM utxvj_pm_submission_data sd
        LEFT JOIN utxvj_pm_submissions s 
            ON sd.submission_id = s.submission_id
        WHERE 
            (
                ? IS NULL 
                OR TRIM(LOWER(sd.public_title)) LIKE TRIM(LOWER(?))
            )
            AND s.current_status NOT IN ($excludedStatusPlaceholders)
    ";

    $countParams = array_merge(
        [$searchParam, $searchParam],
        $excludedStatuses
    );

    $countResult = DB::selectOne($countSql, $countParams);

    $totalRecords = (int) ($countResult->total ?? 0);
    $totalPages = (int) ceil($totalRecords / $perPage);

    $hasNextPage = $page < $totalPages;
    $hasPrevPage = $page > 1;

    /*
    |--------------------------------------------------------------------------
    | Main query
    |--------------------------------------------------------------------------
    */
    $sql = "
        SELECT 
            CAST(sd.submission_id AS CHAR) AS submission_id_sd, 
            CAST(s.submission_id AS CHAR) AS submission_id_s,

            sd.submission_id AS submission_id,
            sd.proposal_code AS proposal_code,
            sd_program.public_title AS program_title,
            sd.public_title AS project_title,
            sd.objectives AS objectives,
            sd.description AS description,
            sd.economic_impact AS economic_impact,
            statuses.title AS current_status,
            agencies.title AS implementing_agency,

            lib.submission_id AS lib_submission_id,
            lib.lib_id AS lib_id,
            lib.cyear AS cyear,

            libitem.counterpart_agency_id,

            SUM(
                CASE 
                    WHEN libitem.item = 2 
                    THEN COALESCE(libitem.amount, 0) 
                    ELSE 0 
                END
            ) AS total_mooe,

            SUM(COALESCE(libitem.co_amount, 0)) AS total_co,

            SUM(
                COALESCE(libitem.ps_quantity, 0) * 
                COALESCE(libitem.ps_num_duration, 0) * 
                COALESCE(psi.salary, 0)
            ) AS total_ps

        FROM utxvj_pm_submission_data sd 

        LEFT JOIN utxvj_pm_submissions s 
            ON sd.submission_id = s.submission_id 

        LEFT JOIN utxvj_pm_submission_data sd_program 
            ON sd_program.submission_id = s.program_id

        LEFT JOIN utxvj_pm_submission_lib lib 
            ON sd.submission_id = lib.submission_id 
            AND lib.submission_id IS NOT NULL

        LEFT JOIN utxvj_pm_submission_lib_items libitem 
            ON lib.lib_id = libitem.lib_id 
            AND lib.lib_id IS NOT NULL

        LEFT JOIN utxvj_pm_agencies agencies 
            ON agencies.agency_id = sd.implementing_agency_id

        LEFT JOIN utxvj_pm_statuses statuses 
            ON statuses.status_id = s.current_status

        LEFT JOIN utxvj_pm_personal_service_items psi 
            ON libitem.ps_item_id = psi.ps_item_id

        LEFT JOIN utxvj_pm_personal_services ps 
            ON psi.ps_id = ps.ps_id

        WHERE 
            (
                ? IS NULL 
                OR TRIM(LOWER(sd.public_title)) LIKE TRIM(LOWER(?))
            )
            AND s.current_status NOT IN ($excludedStatusPlaceholders)

        GROUP BY 
            sd.submission_id,
            s.submission_id,
            sd.proposal_code,
            sd_program.public_title,
            sd.public_title,
            sd.objectives,
            sd.description,
            sd.economic_impact,
            statuses.title,
            agencies.title,
            lib.submission_id,
            lib.lib_id,
            lib.cyear,
            libitem.counterpart_agency_id

        ORDER BY {$sortBy} {$sort}
        LIMIT {$offset}, {$perPage}
    ";

    $mainParams = array_merge(
        [$searchParam, $searchParam],
        $excludedStatuses
    );

    $rows = DB::select($sql, $mainParams);

    $projects = [];

    foreach ($rows as $row) {
        $submissionId = $row->submission_id_sd ?? $row->submission_id_s ?? null;
        $libId = $row->lib_id ?? null;

        $key = $submissionId . '_' . $libId;

        if (!isset($projects[$key])) {
            $projects[$key] = [
                'submission_id' => $submissionId,
                'details' => [
                    'proposal_code' => $row->proposal_code,
                    'program_title' => $row->program_title,
                    'project_title' => $row->project_title,
                    'objectives' => $row->objectives,
                    'description' => $row->description,
                    'economic_impact' => $row->economic_impact,
                    'current_status' => $row->current_status,
                    'implementing_agency' => $row->implementing_agency,
                ],
                'lib' => [
                    'lib_id' => $row->lib_id,
                    'submission_id' => $row->submission_id,
                    'cyear' => $row->cyear,
                ],
                'amount_summary' => [
                    'dost' => null,
                    'counterpart' => [],
                ],
            ];
        }

        $amountSummary = [
            'counterpart_agency_id' => $row->counterpart_agency_id,
            'total_ps' => (float) ($row->total_ps ?? 0),
            'total_mooe' => (float) ($row->total_mooe ?? 0),
            'total_co' => (float) ($row->total_co ?? 0),
        ];

        if ((int) $row->counterpart_agency_id === 0) {
            $projects[$key]['amount_summary']['dost'] = $amountSummary;
        } else {
            $projects[$key]['amount_summary']['counterpart'][] = $amountSummary;
        }
    }

    $projects = array_values($projects);

    return response()->json([
        'data' => $projects,
        'pagination' => [
            'current_page' => $page,
            'per_page' => $perPage,
            'total_records' => $totalRecords,
            'total_pages' => $totalPages,
            'has_next_page' => $hasNextPage,
            'has_previous_page' => $hasPrevPage,
        ],
    ]);
}


}


