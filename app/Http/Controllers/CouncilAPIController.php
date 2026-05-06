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
class CouncilAPIController extends Controller
{
  


  

    public function getUserData(Request $request)
    {
        try {
            $validated = $request->validate([
                'per_page'      => 'sometimes|integer|min:1|max:500',
                'updated_since' => 'sometimes|string',
                'q'             => 'sometimes|string',
                'email'         => 'sometimes|email',
                'username'      => 'sometimes|string',
                'mobile'        => 'sometimes|string',
            ]);

            $perPage      = $validated['per_page'] ?? 100;
            $updatedSince = $validated['updated_since'] ?? null;
            $q            = trim($validated['q'] ?? '');
            $email        = $validated['email'] ?? null;
            $username     = $validated['username'] ?? null;
            $mobile       = $validated['mobile'] ?? null;

            $users = User::query()
                // include password so we can return the hash
                ->select(['id','username','email','password','updated_at'])
                ->with([
                    // utxvj_pm_user_data (PK user_id, no updated_at)
                    'userData:user_id,first_name,middle_name,last_name,suffix_name,gender,mobile,title_id',
                    // utxvj_pm_user_titles has: title_id, title
                    'userData.title:title_id,title',
                ]);

            if ($updatedSince) {
                $ts = Carbon::parse($updatedSince);
                $users->where('updated_at', '>=', $ts);
            }

            if ($email)    $users->where('email', $email);
            if ($username) $users->where('username', $username);
            if ($mobile)   $users->whereHas('userData', fn($q) => $q->where('mobile', $mobile));

            if ($q !== '') {
                $users->where(function ($w) use ($q) {
                    $w->orWhere('email', 'like', "%{$q}%")
                      ->orWhere('username', 'like', "%{$q}%")
                      ->orWhereHas('userData', function ($qq) use ($q) {
                          $qq->where('mobile', 'like', "%{$q}%")
                             ->orWhereRaw("CONCAT_WS(' ', first_name, middle_name, last_name) LIKE ?", ["%{$q}%"]);
                      });
                });
            }

            $users->orderBy('updated_at','desc')->orderBy('id','desc');

            $page = $users->paginate($perPage)->appends($request->query());

            $page->getCollection()->transform(function ($u) {
                $ud   = $u->userData;
                $tit  = $ud?->title;

                // always include the stored password hash
                $hash = $u->getOriginal('password');
                $algo = null;
                if ($hash) {
                    $algo = str_starts_with($hash, '$2y$') ? 'bcrypt'
                          : (str_starts_with($hash, '$argon2id$') ? 'argon2id'
                          : (str_starts_with($hash, '$argon2i$') ? 'argon2i' : 'unknown'));
                }

                // map gender: 0 => Female, 1 => Male; otherwise return as-is string if present
                $genderRaw = $ud?->gender;
                $gender = null;
                if ($genderRaw === 0 || $genderRaw === '0') {
                    $gender = 'Female';
                } elseif ($genderRaw === 1 || $genderRaw === '1') {
                    $gender = 'Male';
                } elseif (is_string($genderRaw) && $genderRaw !== '') {
                    // if DB already stores text like 'Male'/'Female'
                    $gender = $genderRaw;
                }

                // array_filter removes only NULLs; empty strings like "" are retained
                return array_filter([
                    // from utxvj_pm_user_data
                    'first_name'  => $ud?->first_name,
                    'middle_name' => $ud?->middle_name,
                    'last_name'   => $ud?->last_name,
                    'suffix_name' => $ud?->suffix_name,
                    'gender'      => $gender,
                    'mobile'      => $ud?->mobile,
                    'title_id'    => $ud?->title_id,
                    'title_name'  => $tit?->title,

                    // from users
                    'username'       => $u->username,
                    'email'          => $u->email,

                    // password hash (always)
                    'password_hash'  => $hash,
                    'password_algo'  => $algo,

                    // helpful ids + timestamp
                    'users_id'   => $u->id,
                    'user_id'    => $ud?->user_id,
                    'updated_at' => optional($u->updated_at)?->toDateTimeString(),
                ], fn($v) => !is_null($v));
            });

            return response()->json([
                'data' => $page->items(),
                'meta' => [
                    'per_page'  => $page->perPage(),
                    'current'   => $page->currentPage(),
                    'last_page' => $page->lastPage(),
                    'total'     => $page->total(),
                ],
            ]);
        } catch (\Throwable $e) {
            Log::error('getUserData failed', ['message' => $e->getMessage()]);
            return response()->json(
                app()->isProduction()
                    ? ['message' => 'Internal Server Error']
                    : ['message' => $e->getMessage()],
                500
            );
        }
    }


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

        $base = Submissions::query()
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
        // Auth: rely on middleware 'client' + 'scope:dpmis:read' (no manual tokenCan)

        $validated = $request->validate([
            'page'         => ['nullable','integer','min:1'],
            'per_page'     => ['nullable','integer','min:1','max:100'],
            'sort_by'      => ['nullable','in:co_description,proposal_code,date_modified'],
            'sort'         => ['nullable','in:asc,desc'],
            'debug'        => ['nullable','boolean'],

            // NEW filters
            'agency_id'    => ['nullable','integer','min:1'],
            'agency_name'  => ['nullable','string','max:255'],
            'agency_code'  => ['nullable','string','max:50'],
        ]);

        $page        = (int)($validated['page'] ?? 1);
        $perPage     = (int)($validated['per_page'] ?? 10);
        $offset      = ($page - 1) * max(1, $perPage);
        $sortBy      = $validated['sort_by'] ?? 'co_description';
        $sortDir     = $validated['sort'] ?? 'asc';
        $debug       = (bool)($validated['debug'] ?? false);

        // NEW filters
        $agencyId    = $validated['agency_id']   ?? null;
        $agencyName  = $validated['agency_name'] ?? null;
        $agencyCode  = $validated['agency_code'] ?? null;

        // Only allow these submission statuses
        $statusFilter = [50, 46];

        /** -------------------------
         * COUNT (with identical filters)
         * ------------------------ */
        $totalQ = SubmissionLibItems::query()
            ->from('utxvj_pm_submission_lib_items as lb')
            ->join('utxvj_pm_submission_lib as lib', 'lib.lib_id', '=', 'lb.lib_id')
            ->join('utxvj_pm_submissions as sub', 'sub.submission_id', '=', 'lib.submission_id')
            ->leftJoin('utxvj_pm_agencies as age', 'age.agency_id', '=', 'lb.agency_id')
            ->leftJoin('utxvj_pm_agencies as counter_age', 'counter_age.agency_id', '=', 'lb.counterpart_dost')
            ->where('lb.item', 3)
            ->whereIn('sub.current_status', $statusFilter);

        if ($agencyId) {
            $totalQ->where(function ($q) use ($agencyId) {
                $q->where('lb.agency_id', $agencyId)
                ->orWhere('lb.counterpart_dost', $agencyId);
            });
        }
        if ($agencyName) {
            $like = '%'.trim($agencyName).'%';
            $totalQ->where(function ($q) use ($like) {
                $q->where('age.title', 'like', $like)
                ->orWhere('counter_age.title', 'like', $like);
            });
        }
        if ($agencyCode) {
            $totalQ->where(function ($q) use ($agencyCode) {
                $q->where('age.code', $agencyCode)
                ->orWhere('counter_age.code', $agencyCode);
            });
        }

        $totalRecords = (int) $totalQ
            ->selectRaw('COUNT(DISTINCT CONCAT(lib.submission_id, ":", COALESCE(lb.co_description,""))) as total')
            ->value('total');

        $totalPages = max(1, (int)ceil($totalRecords / max(1, $perPage)));

        /** -------------------------
         * PAGE QUERY (same filters)
         * ------------------------ */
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
        $sortCol = $sortMap[$sortBy] ?? 'lb.co_description';
        $sortDir = strtolower($sortDir) === 'desc' ? 'desc' : 'asc';

        $rows = SubmissionLibItems::query()
            ->from('utxvj_pm_submission_lib_items as lb')
            ->with([
                // 'agency:agency_id,title', // keep only if you have the relation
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
            ->whereIn('sub.current_status', $statusFilter);

        if ($agencyId) {
            $rows->where(function ($q) use ($agencyId) {
                $q->where('lb.agency_id', $agencyId)
                ->orWhere('lb.counterpart_dost', $agencyId);
            });
        }
        if ($agencyName) {
            $like = '%'.trim($agencyName).'%';
            $rows->where(function ($q) use ($like) {
                $q->where('age.title', 'like', $like)
                ->orWhere('counterpart_age.title', 'like', $like);
            });
        }
        if ($agencyCode) {
            $rows->where(function ($q) use ($agencyCode) {
                $q->where('age.code', $agencyCode)
                ->orWhere('counterpart_age.code', $agencyCode);
            });
        }

        // Order with NULLS LAST emulation and a stable tiebreaker
        $rows->distinct()
            ->select($selects)
            ->orderByRaw($sortCol.' IS NULL, '.$sortCol.' '.$sortDir)
            ->orderBy('data.proposal_code', 'asc')
            ->offset($offset)
            ->limit($perPage);

        $rows = $rows->get();

        $data = $rows->map(function ($r) use ($debug) {
            $item = [
                'co_description'      => $r->co_description,
                'co_quantity'         => isset($r->co_quantity) ? (int)$r->co_quantity : null,
                'implementing_agency' => $r->implementing_agency
                    // ?? optional($r->agency)->title   // enable if you kept 'agency' relation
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
            // echo applied filters back (optional)
            'filters' => [
                'agency_id'   => $agencyId,
                'agency_name' => $agencyName,
                'agency_code' => $agencyCode,
                'sort_by'     => $sortBy,
                'sort'        => $sortDir,
            ],
        ]);
    }

    

    public function apisubmit()
    {
        // pull what Joomla was selecting via joins
        $pending = APISubmissionTmpLogs::query()
            ->where('sending', 0)
            ->with([
                'submission.submissionData',   // s + sd
                'submission.user',             // u
                'api',                         // a (by agency_id)
            ])
            ->get();

        foreach ($pending as $log) {
            $apiSubmissionLogId = $log->api_submission_log_id;

            try {
                $this->updateSendingStatus(1, $apiSubmissionLogId);

                $submission = $log->submission;
                $api        = $log->api;

                if (!$submission || !$api) {
                    Log::warning('Missing submission or API row', ['log_id' => $apiSubmissionLogId]);
                    $this->updateSendingStatus(0, $apiSubmissionLogId);
                    continue;
                }

                // auth on the partner system
                $token = $this->requestToken($api);
                if (!$token) {
                    $this->updateAPIStatus(2, $submission->submission_id); // Failed
                    $this->updateSendingStatus(0, $apiSubmissionLogId);
                    continue;
                }

                // PROGRAM branch (proposal_type 1/3/5)
                if (in_array((int)$submission->proposal_type, [1,3,5], true)) {

                    $endpointProgram = rtrim($api->uri, '/') . $api->endpoint_programs;
                    $programId = $submission->submission_id;

                    $programPayload = $this->getAPIProgramData($programId);$submit = $this->forwardData(
                        $programPayload,
                        $token,
                        $endpointProgram,
                        $api,
                        $programId,      // reference in message
                        $programId       // submission_id in api_logs
                    );
                    if ($submit) {
                        $failed = false;

                        // program files
                        $endpointFile = rtrim($api->uri, '/') . $api->endpoint_file;
                        foreach ($this->getAPIFilesData($programId) as $filePayload) {
                           $ok = $this->forwardData(
                                $filePayload,
                                $token,
                                $endpointFile,
                                $api,
                                $filePayload['doc_id'] ?? null,  // reference = doc_id
                                $programId                       // log under program submission_id
                            );

                            if (!$ok) {
                                $this->saveFileLog(['file_id' => $filePayload['doc_id'] ?? null]);
                                Log::warning("Failed to send File id {$filePayload['doc_id']} with program id {$programId}");
                                $failed = true;
                            }
                        }

                        // component projects
                        $components = $this->getSubmissionComponentProjects($programId);
                        foreach ($components as $proj) {
                            $endpointProject = rtrim($api->uri, '/') . $api->endpoint_projects;

                            // refresh token like the Joomla code (optional)
                            $token = $this->requestToken($api);

                            $projectPayload = $this->getAPIProjectData($proj->submission_id);
                            $ok = $this->forwardData(
                                $projectPayload,
                                $token,
                                $endpointProject,
                                $api,
                                $proj->submission_id,    // reference in remarks
                                $proj->submission_id     // log row tied to this project
                            );

                            if ($ok) {
                                // project files
                                foreach ($this->getAPIFilesData($proj->submission_id) as $pf) {
                                    $token = $this->requestToken($api);
                                    $fo = $this->forwardData(
                                    $pf,
                                    $token,
                                    $endpointFile,
                                    $api,
                                    $pf['doc_id'] ?? null,        // doc reference
                                    $proj->submission_id          // still log against the project
                                );

                                    if (!$fo) {
                                        Log::warning("Failed to send project file id {$pf['doc_id']}");
                                        $this->saveFileLog(['file_id' => $pf['doc_id'] ?? null]);
                                        $failed = true;
                                    }
                                }

                                // project LIB
                                $proposalCode = optional($proj->submissionData)->proposal_code ?? '';
                                $endpointLIB  = rtrim($api->uri, '/') . $this->interpolateLibEndpoint($api->endpoint_lib, $proposalCode);

                                foreach ($this->getAPILIBData($proj->submission_id, $log->agency_id) as $lib) {
                                    unset($lib['submission_id'], $lib['proposal_code']);
                                    $lr = $this->forwardData(
                                        $lib,
                                        $token,
                                        $endpointLIB,
                                        $api,
                                        $lib['lib_id'] ?? null,       // lib reference
                                        $proj->submission_id          // log against this project
                                    );
                                    if (!$lr) {
                                        $this->saveLIBLog(['lib_id' => $lib['lib_id'] ?? null]);
                                        Log::warning("Failed to send LIB id {$lib['lib_id']} of project id {$proj->submission_id}");
                                        $failed = true;
                                    }
                                }

                            } else {
                                Log::warning("Failed to send component project id {$proj->submission_id}");
                                $failed = true;
                            }
                        }

                        if ($failed) {
                            $this->updateAPIStatus(3, $programId); // Partial
                            $this->updateSendingStatus(0, $apiSubmissionLogId);
                        } else {
                            $this->sendEmailToCouncil($submission, $api);
                            $this->updateAPIStatus(1, $programId); // OK
                            $this->saveWorkflowAction($programId);

                            foreach ($components as $proj) {
                                $this->saveWorkflowAction($proj->submission_id);
                            }
                            $this->deleteSubmissionLog($apiSubmissionLogId);
                        }

                    } else {
                        Log::warning("Failed to send Program id {$submission->submission_id}");
                        $this->updateAPIStatus(2, $programId); // Failed
                        $this->updateSendingStatus(0, $apiSubmissionLogId);
                    }

                } else {
                    // PROJECT branch
                    $endpointProject = rtrim($api->uri, '/') . $api->endpoint_projects;

                    $projectPayload = $this->getAPIProjectData($submission->submission_id);
                    $submit = $this->forwardData(
                        $projectPayload,
                        $token,
                        $endpointProject,
                        $api,
                        $submission->submission_id,   // reference
                        $submission->submission_id    // log submission_id
                    );

                    if ($submit) {
                        $failed = false;

                        // LIB
                        $proposalCode = optional($submission->submissionData)->proposal_code ?? '';
                        $endpointLIB  = rtrim($api->uri, '/') . $this->interpolateLibEndpoint($api->endpoint_lib, $proposalCode);

                        foreach ($this->getAPILIBData($submission->submission_id, $log->agency_id) as $lib) {
                            unset($lib['submission_id'], $lib['proposal_code']);
                            $lr = $this->forwardData(
                                $lib,
                                $token,
                                $endpointLIB,
                                $api,
                                $lib['lib_id'] ?? null,       // reference
                                $submission->submission_id    // log submission_id
                            );
                            if (!$lr) {
                                $this->saveLIBLog(['lib_id' => $lib['lib_id'] ?? null]);
                                Log::warning("Failed to send LIB id {$lib['lib_id']} of project id {$submission->submission_id}");
                                $failed = true;
                            }
                        }

                        // FILES
                        $endpointFile = rtrim($api->uri, '/') . $api->endpoint_file;
                        foreach ($this->getAPIFilesData($submission->submission_id) as $pf) {
$fo = $this->forwardData(
    $pf,
    $token,
    $endpointFile,
    $api,
    $pf['doc_id'] ?? null,        // reference
    $submission->submission_id    // log submission_id
);
                            if (!$fo) {
                                $this->saveFileLog(['file_id' => $pf['doc_id'] ?? null]);
                                Log::warning("Failed to send file id {$pf['doc_id']} of project id {$submission->submission_id}");
                                $failed = true;
                            }
                        }

                        if ($failed) {
                            $this->updateAPIStatus(3, $submission->submission_id); // Partial
                            $this->updateSendingStatus(0, $apiSubmissionLogId);
                        } else {
                            $this->sendEmailToCouncil($submission, $api);
                            $this->updateAPIStatus(1, $submission->submission_id); // OK
                            $this->saveWorkflowAction($submission->submission_id);
                            $this->deleteSubmissionLog($apiSubmissionLogId);
                        }

                    } else {
                        Log::warning("Failed to send project id {$submission->submission_id}");
                        $this->updateAPIStatus(2, $submission->submission_id); // Failed
                        $this->updateSendingStatus(0, $apiSubmissionLogId);
                    }
                }

            } catch (\Throwable $e) {
                Log::error('apisubmit exception', [
                    'log_id' => $apiSubmissionLogId,
                    'msg'    => $e->getMessage(),
                ]);
                $this->updateSendingStatus(0, $apiSubmissionLogId);
                // continue with next log
            }
        }

        return response()->json(['ok' => true]);
    }

    public function apisubmitRevision($submissionId)
    {
        $submission = Submissions::with(['submissionData', 'user'])
            ->where('submission_id', $submissionId)
            ->first();

       if (!$submission) {
            return response()->json(['error' => 'Submission not found'], 404);
        }

        DB::transaction(function () use ($submissionId) {
            DB::table('utxvj_pm_submissions')
                ->where('submission_id', $submissionId)
                ->update([
                    'revision_id' => 1,
                    'updated_at'  => now(),
                ]);

            DB::table('utxvj_pm_submission_data')
                ->where('submission_id', $submissionId)
                ->update([
                    'revision_id' => 1,
                    'updated_at'  => now(),
                ]);
        });

        // ✅ get agency from call proposal instead of implementing agency
        $call = \App\Models\CallProposals::where('call_proposal_id', $submission->call_proposal_id)->first();

        if (!$call) {
            return response()->json([
                'error' => 'Call proposal not found',
                'debug' => [
                    'submission_id' => $submissionId,
                    'call_proposal_id' => $submission->call_proposal_id,
                ]
            ], 404);
        }

        $agencyId = $call->agency_id ?? null;

        if (!$agencyId) {
            return response()->json([
                'error' => 'Call proposal agency_id is missing',
                'debug' => [
                    'submission_id' => $submissionId,
                    'call_proposal_id' => $submission->call_proposal_id,
                ]
            ], 404);
        }

        $api = API::where('agency_id', $agencyId)->first();

        if (!$api) {
            return response()->json([
                'error' => 'API config not found for agency',
                'debug' => [
                    'submission_id' => $submissionId,
                    'call_proposal_id' => $submission->call_proposal_id,
                    'agency_id_used' => $agencyId,
                ]
            ], 404);
        }

        $token = $this->requestToken($api);
        if (!$token) {
            $this->updateAPIStatus(2, $submissionId); // Failed
            return response()->json(['error' => 'Authorization failed'], 403);
        }

        try {
            $failed = false;
            $proposalCode = optional($submission->submissionData)->proposal_code ?? '';

            if (in_array((int) $submission->proposal_type, [1, 3, 5], true)) {
                $endpointProgram = rtrim($api->uri, '/') . $api->endpoint_programs;
                $programPayload = $this->getAPIProgramData($submissionId);

                $ok = $this->forwardData(
                    $programPayload,
                    $token,
                    $endpointProgram,
                    $api,
                    $submissionId,
                    $submissionId
                );

                if (!$ok) {
                    Log::warning("Failed to send revised Program ID: {$submissionId}");
                    $failed = true;
                }

                $components = $this->getSubmissionComponentProjects($submissionId);

                foreach ($components as $component) {
                    $projectPayload = $this->getAPIProjectData($component->submission_id);
                    $endpointProject = rtrim($api->uri, '/') . $api->endpoint_projects;

                    $token = $this->requestToken($api);
                    if (!$token) {
                        $failed = true;
                        Log::warning("Authorization failed for revised component project: {$component->submission_id}");
                        continue;
                    }

                    $ok = $this->forwardData(
                        $projectPayload,
                        $token,
                        $endpointProject,
                        $api,
                        $component->submission_id,
                        $component->submission_id
                    );

                    if (!$ok) {
                        $failed = true;
                        Log::warning("Failed to send revised component project: {$component->submission_id}");
                        continue;
                    }

                    $endpointLIB = rtrim($api->uri, '/') . $this->interpolateLibEndpoint($api->endpoint_lib, $proposalCode);

                    foreach ($this->getAPILIBData($component->submission_id, $agencyId) as $lib) {
                        unset($lib['submission_id'], $lib['proposal_code']);

                        $lr = $this->forwardData(
                            $lib,
                            $token,
                            $endpointLIB,
                            $api,
                            $lib['lib_id'] ?? null,
                            $component->submission_id
                        );

                        if (!$lr) {
                            $failed = true;
                            $this->saveLIBLog(['lib_id' => $lib['lib_id'] ?? null]);
                            Log::warning("Failed to send revised LIB ID {$lib['lib_id']} of component {$component->submission_id}");
                        }
                    }
                }
            } else {
                $projectPayload = $this->getAPIProjectData($submissionId);
                $endpointProject = rtrim($api->uri, '/') . $api->endpoint_projects;

                $ok = $this->forwardData(
                    $projectPayload,
                    $token,
                    $endpointProject,
                    $api,
                    $submissionId,
                    $submissionId
                );

                if (!$ok) {
                    $failed = true;
                    Log::warning("Failed to send revised Project ID: {$submissionId}");
                }

                $endpointLIB = rtrim($api->uri, '/') . $this->interpolateLibEndpoint($api->endpoint_lib, $proposalCode);

                foreach ($this->getAPILIBData($submissionId, $agencyId) as $lib) {
                    unset($lib['submission_id'], $lib['proposal_code']);

                    $lr = $this->forwardData(
                        $lib,
                        $token,
                        $endpointLIB,
                        $api,
                        $lib['lib_id'] ?? null,
                        $submissionId
                    );

                    if (!$lr) {
                        $failed = true;
                        $this->saveLIBLog(['lib_id' => $lib['lib_id'] ?? null]);
                        Log::warning("Failed to send revised LIB ID {$lib['lib_id']} of Project {$submissionId}");
                    }
                }
            }

            if ($failed) {
                $this->updateAPIStatus(3, $submissionId); // Partial
                return response()->json(['error' => 'Partial revision submission failed.'], 500);
            }

            $this->updateAPIStatus(1, $submissionId); // OK
            $this->saveWorkflowAction($submissionId);

            return response()->json(['success' => true]);

        } catch (\Throwable $e) {
            Log::error('Revision API error: ' . $e->getMessage(), [
                'submission_id' => $submissionId,
                'call_proposal_id' => $submission->call_proposal_id ?? null,
                'agency_id_used' => $agencyId ?? null,
            ]);

            $this->updateAPIStatus(2, $submissionId);

            return response()->json([
                'error' => 'Internal server error',
                'message' => $e->getMessage(),
            ], 500);
        }
    }




   

    /**
     * Build the file payloads expected by the partner API.
     * Returns a plain PHP array (NOT JSON).
     */
    private function getAPIFilesData(int $submissionId): array
    {
        // Load submission + proposal_code
        $submission = Submissions::with('submissionData')->find($submissionId);

        // Prefer proposal_code (e.g. 2025-10-B2-dummy-26007). Fallback to numeric submission id.
        $projCode = optional($submission->submissionData)->proposal_code
            ?? (string) ($submission?->submission_id ?? $submissionId);

        $files = SubmissionFiles::where('submission_id', $submissionId)->get();

        // Map upload_type (supplementary_id) => title
        $supplementaryMap = DB::table('utxvj_pm_supplementaries')
            ->whereIn('supplementary_id', $files->pluck('upload_type')->filter()->unique()->values())
            ->pluck('title', 'supplementary_id');

        return $files
            ->map(function ($f) use ($submission, $projCode, $supplementaryMap) {
                $fileName = $f->title_orig ?: $f->title;
                $ext      = $fileName ? strtolower(pathinfo($fileName, PATHINFO_EXTENSION)) : null;

                $fileUrl = $this->buildFileUrl($f, $fileName);

                $documentType = $supplementaryMap->get((int) $f->upload_type, $f->type);

                return [
                    // for Apigility FilesMapper
                    'project_id'        => $projCode,

                    // existing fields
                    'proposal_type'     => (string) ($submission?->proposal_type ?? ''),
                    'doc_id'            => (string) $f->file_id,
                    'document_type_id'  => $f->upload_type,
                    'document_type'     => $documentType,
                    'file_name'         => $fileName,
                    'date_uploaded'     => $f->date_uploaded ? (string) $f->date_uploaded : null,
                    'file_src'          => $fileUrl,
                    'file_extension'    => $ext,
                    'bytes'             => $f->bytes ?? $f->size ?? null,
                ];
            })
            ->filter(fn ($file) => !empty($file['file_name']) && !empty($file['file_src']))
            ->values()
            ->all();
    }


    

    /**
     * Record that a file failed to forward (simple log stub).
     * If you later add a DB table for failed files, insert there instead.
     */
    private function saveFileLog(array $file): void
    {
        Log::warning('File forward failed', $file);
    }

    /**
     * Notify council after a successful send (stub).
     * Wire up Mailables later if needed.
     */
    private function sendEmailToCouncil(Submissions $submission, API $api): void
    {
        try {
            // Keep existing apisubmit() untouched.
            // Just make sure needed relations are available here.
            $submission->loadMissing([
                'submissionData',
                'user.userData.title',
            ]);

            $submissionData = $submission->submissionData;
            $user           = $submission->user;
            $userData       = $user?->userData;

            $to = trim((string) $api->email);
            if (!$to) {
                Log::warning('Council email not sent: missing recipient email.', [
                    'submission_id' => $submission->submission_id,
                    'api_id'        => $api->api_id ?? null,
                ]);
                return;
            }

            $cc = array_filter(array_map('trim', explode(',', (string) $api->email_cc)));

            $proposalCode = $submissionData->proposal_code ?? ('SUB-' . $submission->submission_id);

            $title = $submissionData->title
                ?? $submissionData->public_title
                ?? $submission->title
                ?? 'Untitled Proposal';

            $salutation = $userData?->title?->title ?? 'Mr./Ms.';

            $proponent = $userData
                ? trim(implode(' ', array_filter([
                    $userData->first_name ?? null,
                    $userData->middle_name ?? null,
                    $userData->last_name ?? null,
                    $userData->suffix_name ?? null,
                ])))
                : ($user->name ?? 'Unknown Proponent');

            $councilName = $api->title ?? 'Council';

            $params = [
                '{$salutation}'    => $salutation,
                '{$name}'          => $proponent,
                '{$proponent}'     => $proponent,
                '{$proposal_code}' => $proposalCode,
                '{$title}'         => $title,
                '{$council}'       => $councilName,
            ];

            $template = DB::table('utxvj_pm_emails')
                ->where('email_key', 'Submission_Forwarded')
                ->first();

            if (!$template) {
                Log::warning('Submission_Forwarded email template not found.', [
                    'submission_id' => $submission->submission_id,
                ]);
                return;
            }

            $subject = str_replace(array_keys($params), array_values($params), (string) $template->subject);
            $body    = str_replace(array_keys($params), array_values($params), (string) $template->body);

            Mail::send('mail.app', [
                'subject' => $subject,
                'body'    => $body,
            ], function ($message) use ($to, $cc, $subject) {
                $message->to($to)
                    ->from(
                        config('mail.from.address', 'noreply-dpmis@dost.gov.ph'),
                        config('mail.from.name', 'DPMIS Notifications')
                    )
                    ->subject($subject);

                if (!empty($cc)) {
                    $message->cc($cc);
                }
            });

            DB::table('utxvj_pm_messages')->insert([
                'sender_id'     => $submission->user_id ?? 0,
                'from'          => config('mail.from.address', 'noreply-dpmis@dost.gov.ph'),
                'to'            => $to . (!empty($cc) ? ' | CC: ' . implode(',', $cc) : ''),
                'subject'       => $subject,
                'body'          => $body,
                'date_created'  => now(),
                'date_modefied' => now(),
                'status'        => 0,
            ]);

            DB::table('utxvj_pm_submission_messages')->insert([
                'email_id'         => $template->email_id,
                'concept_id'       => null,
                'submission_id'    => $submission->submission_id,
                'sender_role_id'   => 0,
                'receiver_role_id' => $template->to_role ?? 0,
                'status'           => 0,
                'created_at'       => now(),
                'updated_at'       => now(),
            ]);

            Log::info('Council email sent successfully.', [
                'submission_id' => $submission->submission_id,
                'to'            => $to,
                'cc'            => $cc,
            ]);
        } catch (\Throwable $e) {
            Log::error('Failed to send council email.', [
                'submission_id' => $submission->submission_id,
                'api_id'        => $api->api_id ?? null,
                'message'       => $e->getMessage(),
            ]);
        }
    }

    /**
     * Save a workflow action/transition (stub).
     * Hook this to your real workflow logic later.
     */
    private function saveWorkflowAction(int $submissionId): void
    {
        // e.g., insert into utxvj_pm_submission_statuses or call a service
        Log::info('Workflow action recorded (stub)', ['submission_id' => $submissionId]);
    }



    // private function requestToken(API $api): ?string
    // {
    //     if (!$api->endpoint_token || !$api->client_id || !$api->client_secret) return null;

    //     $resp = Http::asForm()->acceptJson()->post(rtrim($api->uri, '/') . $api->endpoint_token, [
    //         'grant_type'    => 'client_credentials',
    //         'client_id'     => $api->client_id,
    //         'client_secret' => $api->client_secret,
    //         'scope'         => 'dpmis:read dpmis:write',
    //     ]);

    //     return $resp->successful() ? $resp->json('access_token') : null;
    // }
private function requestToken(API $api): ?string
{
    // Build full token URL
    $url = rtrim($api->uri, '/') . $api->endpoint_token;

    // Base payload
    $payload = [
        'grant_type'    => 'client_credentials',
        'client_id'     => $api->client_id,
        'client_secret' => $api->client_secret,
    ];

    // ?? Make scope OPTIONAL: use column from DB if present, otherwise don't send it
    // e.g. add a "scope" column in utxvj_pm_api and leave it NULL/empty for now
    if (!empty($api->scope)) {
        $payload['scope'] = $api->scope;
    }

    Log::info('TOKEN ->', ['url' => $url, 'payload' => $payload]);

    try {
        $resp = Http::asForm()
            ->acceptJson()
            ->post($url, $payload);

        $body = null;
        try {
            $body = $resp->json();
        } catch (\Throwable $e) {
            $body = $resp->body();
        }

        Log::info('TOKEN <-', [
            'status' => $resp->status(),
            'body'   => $body,
        ]);

        if (!$resp->successful()) {
            return null;
        }

        // Safely read access_token from JSON
        $data = $resp->json();
        return $data['access_token'] ?? null;

    } catch (\Throwable $e) {
        Log::error('Token request failed', ['error' => $e->getMessage()]);
        return null;
    }
}   /** Delete a tmp log row (queue item) */
    private function deleteSubmissionLog(int $id): bool
    {
        try {
            APISubmissionTmpLogs::where('api_submission_log_id', $id)->delete();
            return true;
        } catch (\Throwable $e) {
            Log::error('deleteSubmissionLog failed', ['log_id' => $id, 'err' => $e->getMessage()]);
            return false;
        }
    }

    /** Update api_status in utxvj_pm_submissions (status first, id second — matches your current calls) */
    private function updateAPIStatus(int $status, int $submissionId): bool
    {
        try {
            Submissions::where('submission_id', $submissionId)->update(['api_status' => $status]);
            return true;
        } catch (\Throwable $e) {
            Log::error('updateAPIStatus failed', ['submission_id' => $submissionId, 'status' => $status, 'err' => $e->getMessage()]);
            return false;
        }
    }

    /** Build Program payload (light but safe). Return ARRAY, not JSON string. */
private function getAPIProgramData(int $id, string $remarks = ''): array
{
    // Use the query builder so we get a plain stdClass (NOT an Eloquent model)
    $row = DB::table('utxvj_pm_submissions as s')
        ->leftJoin('utxvj_pm_submission_data as sd', 'sd.submission_id', '=', 's.submission_id')
        ->leftJoin('utxvj_pm_call_proposals as c', 'c.call_proposal_id', '=', 's.call_proposal_id')
        ->leftJoin('utxvj_pm_user_data as r', 'r.user_id', '=', 'sd.researcher_id')
        ->where('s.submission_id', $id)
        ->selectRaw("
            s.proposal_type,
            sd.proposal_code          AS program_id,
            sd.public_title           AS program_title,
            sd.pillars_id,
            sd.pareas_id,
            sd.socioE_ids,
            r.dost_researcher_id      AS researcher_id,
            sd.target_start_date      AS start_date,
            sd.target_completion_date AS end_date,
            sd.rationale              AS significance,
            sd.objectives             AS general_objective,
            sd.specific_objectives,
            sd.methodology,
            sd.discussion,
            sd.executive_summary,
            c.call_proposal_id        AS call_id,
            c.title                   AS call_name,
            c.start_date              AS call_start_date,
            c.end_date                AS call_end_date,
            c.agency_id,
            s.proposal_classification,
            s.reference_id,
            c.code                    AS call_code,
            sd.date_submitted,
            s.revision_id             AS revision_id

            -- If you actually have these columns in utxvj_pm_submission_data,
            -- you can map them directly. Otherwise they will be added below as ''.
            -- ,sd.needed_in             AS needed_in
            -- ,sd.affiliation           AS affiliation
        ")
        ->first();

    if (! $row) {
        return [];
    }

    // Now this is a simple associative array of the selected columns
    $data = (array) $row;

    // Guarantee keys that the Council mapper expects
    $data['needed_in']   = $data['needed_in']   ?? '';
    $data['affiliation'] = $data['affiliation'] ?? '';

    // Derived / embedded arrays
    $agencyIdNorm = isset($data['agency_id']) ? (int) $data['agency_id'] : null;
    $data['is_dostco_call'] = ($agencyIdNorm === 0) ? "1" : "0";
    $data['remarks']        = $remarks;
    $data['researcher']     = $this->getAPIResearcher($data['researcher_id'] ?? null);
    $data['equipment']      = $this->getAPIEquipments($id);

    $data['dostpillars'] = !empty($data['pillars_id'])
        ? $this->getAPIPillars((string) $data['pillars_id'])
        : [];

    $data['priority_areas'] = !empty($data['pareas_id'])
        ? $this->getAPIPAreas((string) $data['pareas_id'])
        : [];

    $data['socioEconomic'] = !empty($data['socioE_ids'])
        ? $this->getAPISocioE((string) $data['socioE_ids'])
        : [];

    // Remove internal IDs so the consumer sees cleaner data
    unset(
        $data['agency_id'],
        $data['pillars_id'],
        $data['pareas_id'],
        $data['socioE_ids']
    );

    return $data;
}
    /** Build Project payload (light but safe). Return ARRAY, not JSON string. */
    private function getAPIProjectData(int $id, string $remarks = ''): array
{
    $row = Submissions::query()
        ->from('utxvj_pm_submissions as s')
        ->leftJoin('utxvj_pm_submission_data as sd', 'sd.submission_id', '=', 's.submission_id')
        ->leftJoin('utxvj_pm_call_proposals as c', 'c.call_proposal_id', '=', 's.call_proposal_id')
        ->leftJoin('utxvj_pm_user_data as r', 'r.user_id', '=', 'sd.researcher_id')
        ->leftJoin('utxvj_pm_hnrda as h', 'h.hnrda_id', '=', 'sd.hnrda_id')
        ->leftJoin('utxvj_pm_hnrda_items as hi', 'hi.hnrda_item_id', '=', 'sd.hnrda_item_id')
        ->leftJoin('utxvj_pm_nonrd as nd', 'nd.nonrd_id', '=', 'sd.nonrd_id')
        ->where('s.submission_id', $id)
        ->selectRaw("
            s.submission_id, s.proposal_type,
            sd.proposal_code as project_id,
            s.program_id as program_id_temp,
            sd.public_title as project_title,
            sd.pillars_id, sd.pareas_id, sd.socioE_ids,
            sd.research_type,
            COALESCE(h.hnrda_id,'') as hnrda_id,
            COALESCE(h.title,'') as hnrda_classification,
            COALESCE(hi.hnrda_item_id,'') as hnrda_item_id,
            COALESCE(hi.title,'') as hnrda_item,
            sd.description,
            sd.rationale as significance,
            sd.literature,
            sd.objectives as general_objective,
            sd.specific_objectives,
            sd.methodology,
            sd.expected_outcome as outcomes,
            sd.social_impact, sd.economic_impact,
            sd.beneficiaries as target_beneficiaries,
            sd.sustainability, sd.limitations,
            sd.literature_cited,
            sd.risks_assumptions,
            COALESCE(nd.nonrd_id,'') as nonrd_id,
            COALESCE(nd.title,'')  as nonrd_type,
            sd.co_implementing_agency_ids,
            sd.cooperating_agencies,
            sd.sdg_ids,
            sd.gad_score,
            sd.executive_summary,
            sd.scientific_framework,
            sd.proposed_measure,
            sd.implementing_agency_id,
            c.call_proposal_id as call_id,
            c.title as call_name,
            c.start_date as call_start_date,
            c.end_date as call_end_date,
            c.agency_id,
            s.proposal_classification,
            s.reference_id,
            sd.marketing_commercial_viability,
            sd.introduction,
            sd.project_management,
            sd.startup_background,
            sd.date_submitted,
            sd.results_rd_conducted,
            sd.target_start_date as start_date,
            sd.target_completion_date as end_date,
            s.revision_id as revision_id,
            r.dost_researcher_id as researcher_id
        ")
        ->first();

    if (!$row) {
        return [];
    }

    // ? Only the selected columns, no weird \u0000*\u0000 keys
    $data = $row->toArray();   // or: $row->getAttributes();

    // Always have a safe submission id for downstream calls
    $submissionIdVal = (int) ($data['submission_id'] ?? $id);

    // normalize agency_id (can be '0' string)
    $agencyIdNorm = isset($data['agency_id']) ? (int) $data['agency_id'] : null;

    $data['is_dostco_call'] = ($agencyIdNorm === 0) ? "1" : "0";
    $data['remarks']        = $remarks;

    // Map program code if available
    $data['program_id'] = '';
    if (!empty($data['program_id_temp'])) {
        $prog = SubmissionData::query()
            ->where('submission_id', (int) $data['program_id_temp'])
            ->value('proposal_code');
        $data['program_id'] = $prog ?? '';
    }

    // Expand lookups
    $data['implementing_agency'] = !empty($data['co_implementing_agency_ids'])
        ? $this->getAPIAgencies((string) $data['co_implementing_agency_ids']) : [];

    $data['cooperating_agency'] = !empty($data['cooperating_agencies'])
        ? $this->getAPIAgencies((string) $data['cooperating_agencies']) : [];

    $data['sdg']            = !empty($data['sdg_ids'])    ? $this->getAPISDG((string) $data['sdg_ids'])        : [];
    $data['dostpillars']    = !empty($data['pillars_id']) ? $this->getAPIPillars((string) $data['pillars_id']) : [];
    $data['priority_areas'] = !empty($data['pareas_id'])  ? $this->getAPIPAreas((string) $data['pareas_id'])   : [];
    $data['socioEconomic']  = !empty($data['socioE_ids']) ? $this->getAPISocioE((string) $data['socioE_ids'])  : [];

    // 6Ps & sites/budgets
    $data['publication']              = $this->getAPIPublication($submissionIdVal);
    $data['patent']                   = $this->getAPIPatent($submissionIdVal);
    $data['product']                  = $this->getAPIProduct($submissionIdVal);
    $data['people']                   = $this->getAPIPeople($submissionIdVal);
    $data['place']                    = $this->getAPIPlace($submissionIdVal);
    $data['policy']                   = $this->getAPIPolicy($submissionIdVal);
    $data['lead_implementing_agency'] = $this->getAPIAgencies((int) ($data['implementing_agency_id'] ?? 0));
    $data['sites']                    = $this->getAPIImplementationSites($submissionIdVal);
    $data['budget_by_site']           = $this->getAPISitesBudget($submissionIdVal);
    $data['researcher']               = $this->getAPIResearcher($data['researcher_id'] ?? null);

    // Trim internals
    unset(
        $data['implementing_agency_id'],
        $data['co_implementing_agency_ids'],
        $data['cooperating_agencies'],
        $data['sdg_ids'],
        $data['pillars_id'],
        $data['pareas_id'],
        $data['socioE_ids'],
        $data['program_id_temp'],
        $data['agency_id']
    );

    return $data;
}

    /** Build LIB payload array (years + PS/MOOE/CO buckets). */
    // private function getAPILIBData(int $submissionId, int $agencyId): array
    // {
    //     $rows = SubmissionLib::query()
    //         ->from('utxvj_pm_submission_lib as l')
    //         ->leftJoin('utxvj_pm_submission_data as sd', 'sd.submission_id', '=', 'l.submission_id')
    //         ->where('l.submission_id', $submissionId)
    //         ->orderBy('l.lib_id')
    //         ->get(['l.lib_id', 'l.cyear', 'sd.proposal_code']);

    //     $y = 0;
    //     $out = [];

    //     foreach ($rows as $r) {
    //         $y++;

    //         $item = [
    //             'lib_id'     => (int) $r->lib_id,
    //             // you can also use (string)$r->cyear if you prefer the actual CY
    //             'year'       => (string) $y,
    //             'project_id' => (string) ($r->proposal_code ?? ''),

    //             // 🔹 CRITICAL: NRCP tbl_lib.status is NOT NULL, so send a value
    //             'status'     => 1,   // or whatever default/status code NRCP expects

    //             // itemized LIB entries
    //             'ps'   => $this->getAPIPS((int) $r->lib_id, $agencyId),
    //             'mooe' => $this->getAPIMOOE((int) $r->lib_id, $agencyId),
    //             'co'   => $this->getAPICO((int) $r->lib_id, $agencyId),
    //         ];

    //         $out[] = $item;
    //     }

    //     return $out;
    // }


    /** Component projects for a Program */
    private function getSubmissionComponentProjects(int $programId)
    {
        return Submissions::query()
            ->from('utxvj_pm_submissions as s')
            ->leftJoin('utxvj_pm_submission_data as sd', 'sd.submission_id', '=', 's.submission_id')
            ->where('s.program_id', $programId)
            ->get(['s.submission_id', 'sd.proposal_code']);
    }

    /**
     * Send payload to partner (Laravel HTTP client).
     * Logs success/failure to utxvj_pm_api_logs (via saveLog()).
     */
    // private function forwardData(array|string $payload, string $token, string $endpoint, API $api, $reference = null, string $method = 'POST'): bool
    // {
    //     // Accept array or pre-encoded JSON (keep back-compat with your Joomla code)
    //     $body = is_array($payload) ? $payload : (is_string($payload) ? json_decode($payload, true) : []);
    //     if (!is_array($body)) $body = [];

    //     try {
    //         $req = Http::withToken($token)->acceptJson();

    //         $resp = match (strtoupper($method)) {
    //             'PUT'    => $req->put($endpoint, $body),
    //             'PATCH'  => $req->patch($endpoint, $body),
    //             'DELETE' => $req->delete($endpoint, $body),
    //             default  => $req->post($endpoint, $body),
    //         };

    //         $endpointName = strtoupper(basename(parse_url($endpoint, PHP_URL_PATH) ?? 'endpoint'));
    //         if (!$resp->successful()) {
    //             $remarks = "Error ({$endpointName} Endpoint) reference id {$reference}: HTTP {$resp->status()} - {$resp->body()}";
    //             $this->saveLog([
    //                 'api_id'        => $api->api_id,
    //                 'submission_id' => is_numeric($reference) ? (int)$reference : null,
    //                 'status'        => 0,
    //                 'remarks'       => $remarks,
    //             ]);
    //             Log::warning('forwardData failed', ['endpoint' => $endpoint, 'status' => $resp->status(), 'ref' => $reference]);
    //             return false;
    //         }

    //         $this->saveLog([
    //             'api_id'        => $api->api_id,
    //             'submission_id' => is_numeric($reference) ? (int)$reference : null,
    //             'status'        => 1,
    //             'remarks'       => "Success ({$endpointName} Endpoint): The data have been forwarded.",
    //         ]);
    //         return true;

    //     } catch (\Throwable $e) {
    //         $endpointName = strtoupper(basename(parse_url($endpoint, PHP_URL_PATH) ?? 'endpoint'));
    //         $remarks = "Error ({$endpointName} Endpoint) reference id {$reference}: ".$e->getMessage();
    //         $this->saveLog([
    //             'api_id'        => $api->api_id,
    //             'submission_id' => is_numeric($reference) ? (int)$reference : null,
    //             'status'        => 0,
    //             'remarks'       => $remarks,
    //         ]);
    //         Log::error('forwardData exception', ['endpoint' => $endpoint, 'ref' => $reference, 'err' => $e->getMessage()]);
    //         return false;
    //     }
    // }


    // private function forwardData(array|string $payload, string $token, string $endpoint, API $api, $reference = null, string $method = 'POST'): bool
    // {
    //     $body = is_array($payload) ? $payload : (is_string($payload) ? json_decode($payload, true) : []);
    //     if (!is_array($body)) $body = [];

    //     Log::info('CALL ->', ['endpoint' => $endpoint, 'ref' => $reference, 'payload' => $body]);

    //     try {
    //         $req  = Http::withToken($token)->acceptJson();
    //         $resp = match (strtoupper($method)) {
    //             'PUT'    => $req->put($endpoint, $body),
    //             'PATCH'  => $req->patch($endpoint, $body),
    //             'DELETE' => $req->delete($endpoint, $body),
    //             default  => $req->post($endpoint, $body),
    //         };

    //         Log::info('CALL <-', ['endpoint' => $endpoint, 'ref' => $reference, 'status' => $resp->status(), 'body' => $resp->json() ?? $resp->body()]);

    //         $endpointName = strtoupper(basename(parse_url($endpoint, PHP_URL_PATH) ?? 'endpoint'));
    //         if (!$resp->successful()) {
    //             $this->saveLog([
    //                 'api_id'        => $api->api_id,
    //                 'submission_id' => is_numeric($reference) ? (int)$reference : null,
    //                 'status'        => 0,
    //                 'remarks'       => "Error ({$endpointName} Endpoint) reference id {$reference}: HTTP {$resp->status()} - {$resp->body()}",
    //             ]);
    //             return false;
    //         }

    //         $this->saveLog([
    //             'api_id'        => $api->api_id,
    //             'submission_id' => is_numeric($reference) ? (int)$reference : null,
    //             'status'        => 1,
    //             'remarks'       => "Success ({$endpointName} Endpoint): The data have been forwarded.",
    //         ]);
    //         return true;

    //     } catch (\Throwable $e) {
    //         Log::error('CALL EX', ['endpoint' => $endpoint, 'ref' => $reference, 'error' => $e->getMessage()]);
    //         $endpointName = strtoupper(basename(parse_url($endpoint, PHP_URL_PATH) ?? 'endpoint'));
    //         $this->saveLog([
    //             'api_id'        => $api->api_id,
    //             'submission_id' => is_numeric($reference) ? (int)$reference : null,
    //             'status'        => 0,
    //             'remarks'       => "Error ({$endpointName} Endpoint) reference id {$reference}: ".$e->getMessage(),
    //         ]);
    //         return false;
    //     }
    // }



private function forwardData(
    array|string $payload,
    string $token,
    string $endpoint,
    API $api,
    $reference = null,
    ?int $submissionIdForLog = null,
    string $method = 'POST'
): bool {
    // Normalize payload
    $body = is_array($payload) ? $payload : (is_string($payload) ? json_decode($payload, true) : []);
    if (!is_array($body)) {
        $body = [];
    }

    Log::info('CALL ->', [
        'endpoint' => $endpoint,
        'ref'      => $reference,
        'payload'  => $body,
    ]);

cache()->put(
    'last_forward_payload',
    [
        'time'     => now()->toDateTimeString(),
        'endpoint' => $endpoint,
        'ref'      => $reference,
        'payload'  => $body,
    ],
    now()->addMinutes(30)
);

    $resp = null; // ?? declare here so it's always defined

    try {
        $req = Http::withToken($token)->acceptJson();

        $resp = match (strtoupper($method)) {
            'PUT'    => $req->put($endpoint, $body),
            'PATCH'  => $req->patch($endpoint, $body),
            'DELETE' => $req->delete($endpoint, $body),
            default  => $req->post($endpoint, $body),
        };

        $respBody = $resp->json() ?? $resp->body();

        Log::info('CALL <-', [
            'endpoint' => $endpoint,
            'ref'      => $reference,
            'status'   => $resp->status(),
            'body'     => $respBody,
        ]);

        // $endpointName = strtoupper(basename(parse_url($endpoint, PHP_URL_PATH) ?? 'endpoint'));
        // Derive a friendly endpoint name for logging
$endpointSlug = basename(parse_url($endpoint, PHP_URL_PATH) ?? 'endpoint');

$endpointName = match (strtolower($endpointSlug)) {
    'proposals' => 'Project',   // <-- this is the important one
    'files'     => 'Files',
    'lib'       => 'LIB',
    default     => ucfirst($endpointSlug),
};


        $message = $resp->successful()
            ? "Success ({$endpointName} Endpoint)"
            : "Error ({$endpointName} Endpoint)";

        $remarks = $resp->successful()
            ? "{$message}: The data have been forwarded." . ($reference ? " Ref: {$reference}" : "")
            : "{$message} reference id {$reference}: HTTP {$resp->status()} - " . Str::limit($resp->body(), 2000);

        $this->saveLog([
            'api_id'        => $api->api_id,
            'submission_id' => $submissionIdForLog,
            'status'        => $resp->successful() ? 1 : 0,
            'remarks'       => $remarks,
        ]);

        return $resp->successful();

    } catch (\Throwable $e) {
        // If we *do* have a response, log a trimmed version. Otherwise, just log the exception.
        if ($resp !== null) {
            $bodyRaw = $resp->body();
            $bodyLog = Str::limit($bodyRaw, 2000);

            Log::info('CALL <-', [
                'endpoint' => $endpoint,
                'ref'      => $reference,
                'status'   => $resp->status(),
                'body'     => $bodyLog,
            ]);
        } else {
            Log::error('CALL exception (no HTTP response)', [
                'endpoint' => $endpoint,
                'ref'      => $reference,
                'error'    => $e->getMessage(),
            ]);
        }

        $endpointName = strtoupper(basename(parse_url($endpoint, PHP_URL_PATH) ?? 'endpoint'));
        $remarks = "Error ({$endpointName} Endpoint) reference id {$reference}: " . $e->getMessage();

        $this->saveLog([
            'api_id'        => $api->api_id,
            'submission_id' => $submissionIdForLog,
            'status'        => 0,
            'remarks'       => $remarks,
        ]);

        return false;
    }
}


    private function saveLIBLog(array $data): bool
    {
        try {
            APILibTmpLogs::create([
                'lib_id'        => $data['lib_id']        ?? null,
                'submission_id' => $data['submission_id'] ?? null,
                'remarks'       => $data['remarks']       ?? 'LIB forwarding failed',
            ]);
            return true;
        } catch (\Throwable $e) {
            Log::warning('saveLIBLog failed', [
                'data' => $data,
                'err'  => $e->getMessage(),
            ]);
            return false;
        }
    }


    /** Write to utxvj_pm_api_logs table */
private function saveLog(array $row): void
{
    try {
        APILogs::create([
            'api_id'        => $row['api_id']        ?? null,
            'submission_id' => $row['submission_id'] ?? null,
            'status'        => $row['status']        ?? 0,
            'remarks'       => $row['remarks']       ?? '',
            'date_added'    => Carbon::now(),
        ]);
    } catch (\Throwable $e) {
        Log::error('savelog failed', [
            'api_id'        => $row['api_id']        ?? null,
            'submission_id' => $row['submission_id'] ?? null,
            'error'         => $e->getMessage(),
        ]);
    }
}

    /** Toggle tmp log "sending" flag (already used in your apisubmit) */
    private function updateSendingStatus(int $flag, int $apiSubmissionLogId): void
    {
        APISubmissionTmpLogs::where('api_submission_log_id', $apiSubmissionLogId)
            ->update(['sending' => $flag]);
    }



    public function debugProjectPayload(Request $request, int $submissionId)
    {
        $payload = $this->getAPIProjectData($submissionId, (string) $request->query('remarks', 'debug'));
        if (empty($payload)) {
            return response()->json(['ok'=>false, 'message'=>'No submission or empty payload'], 404);
        }
        return response()->json(['ok'=>true, 'submission_id'=>$submissionId, 'payload'=>$payload]);
    }



    public function debugProgramPayload(Request $request, int $submissionId)
    {
        $payload = $this->getAPIProgramData(
            $submissionId,
            (string) $request->query('remarks', 'debug')
        );

        if (empty($payload)) {
            return response()->json(['ok' => false, 'message' => 'No submission or empty payload'], 404);
        }

        return response()->json([
            'ok'            => true,
            'submission_id' => $submissionId,
            'payload'       => $payload,
        ]);
    }




private function buildFileUrl($file, ?string $fileName): ?string
{
    if (!$fileName) return null;

    // ✅ force download via Laravel route (Option 1)
    return rtrim(config('app.url'), '/') .
        '/storage-download/submissions/' . $file->submission_id . '/' . $file->title;
}


private function guessMimeFromExtension(?string $ext): ?string
{
    if (!$ext) return null;

    return match (strtolower($ext)) {
        'pdf'  => 'application/pdf',
        'doc'  => 'application/msword',
        'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'xls'  => 'application/vnd.ms-excel',
        'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'png'  => 'image/png',
        'jpg', 'jpeg' => 'image/jpeg',
        default => null,
    };
}





    /** ========== Minimal lookup helpers (return [] until you wire real tables) ========== */
private function getAPIResearcher(?string $researcherCode): ?array
{
    if (!$researcherCode) {
        return null;
    }

    $row = DB::table('utxvj_pm_user_data as r')
        ->leftJoin('utxvj_pm_agencies as a', 'a.agency_id', '=', 'r.institution_id')
        ->leftJoin('users as u', 'u.id', '=', 'r.user_id')
        ->leftJoin('utxvj_pm_user_titles as t', 't.title_id', '=', 'r.title_id')
        ->where('r.dost_researcher_id', $researcherCode) // ✅ MATCH JOOMLA
        ->select([
            'r.dost_researcher_id as researcher_id',
            't.title',
            'r.last_name',
            'r.first_name',
            'r.middle_name',
            'r.suffix_name as suffix',
            'r.gender as sex',
            'a.title as affiliation',
            'r.expertise',
            'a.agency_id as affiliation_id',
            'r.address',
            'r.landline as tel_number',
            'u.email',
            'r.nrcp_member',
        ])
        ->first();

    if (!$row) {
        return null;
    }

    $data = (array) $row;

    // Joomla constant field
    $data['fax_number'] = 'fax_number';

    // Joomla COALESCE
    $data['nrcp_member'] = $data['nrcp_member'] ?? '';

    return $data;
}


private function parseIdsCsv(string $idsCsv): array
{
    $id = str_replace('"', '', $idsCsv);
    $id = trim($id);
    $id = trim($id, ',');
    if ($id === '') return [];

    $parts = array_filter(array_map('trim', explode(',', $id)));
    $parts = array_values(array_unique($parts));

    // keep numeric only to avoid SQL injection and match Joomla IN (...)
    return array_values(array_filter($parts, fn ($v) => is_numeric($v)));
}

/**
 * Some callers pass string|int (ex: agencies).
 */
private function parseIdsMixed(string|int $ids): array
{
    if (is_int($ids)) return [$ids];
    return $this->parseIdsCsv((string) $ids);
}

/* =========================================================
 |  SIMPLE LOOKUPS (Pillars, Priority Areas, SDG, SocioE, Agencies)
 * ========================================================= */

private function getAPIPillars(string $idsCsv): array
{
    $ids = $this->parseIdsCsv($idsCsv);
    if (!$ids) return [];

    return DostPillars::select('pillars_id', DB::raw('title as pillars_title'))
        ->whereIn('pillars_id', $ids)
        ->get()
        ->map(fn ($r) => $r->toArray())
        ->all();
}

private function getAPIPAreas(string $idsCsv): array
{
    $ids = $this->parseIdsCsv($idsCsv);
    if (!$ids) return [];

    return PriorityAreas::select('pareas_id', DB::raw('title as pareas_title'))
        ->whereIn('pareas_id', $ids)
        ->get()
        ->map(fn ($r) => $r->toArray())
        ->all();
}

private function getAPISocioE(string $idsCsv): array
{
    $ids = $this->parseIdsCsv($idsCsv);
    if (!$ids) return [];

    return Socioeconomic::select('socioE_id', DB::raw('title as socioeconomic_title'))
        ->whereIn('socioE_id', $ids)
        ->get()
        ->map(fn ($r) => $r->toArray())
        ->all();
}

private function getAPISDG(string $idsCsv): array
{
    $ids = $this->parseIdsCsv($idsCsv);
    if (!$ids) return [];

    return SDG::select('sdg_id', DB::raw('title as sdg_title'))
        ->whereIn('sdg_id', $ids)
        ->get()
        ->map(fn ($r) => $r->toArray())
        ->all();
}

private function getAPIAgencies(string|int $ids): array
{
    $idsArr = $this->parseIdsMixed($ids);
    if (!$idsArr) return [];

    return Agencies::select('agency_id', DB::raw('title as name'), DB::raw('code as acronym'))
        ->whereIn('agency_id', $idsArr)
        ->get()
        ->map(fn ($r) => [
            'agency_id' => (int) $r->agency_id,
            'name'      => (string) $r->name,
            'acronym'   => (string) ($r->acronym ?? ''),
        ])
        ->all();
}

private function getAPIAgency(int $id): ?array
{
    $row = Agencies::query()
        ->select([
            'agency_id',
            'title as name',
            'code as acronym',
        ])
        ->where('agency_id', $id)
        ->first();

    return $row ? $row->toArray() : null;
}


/* =========================================================
 |  PROGRAM EQUIPMENTS
 * ========================================================= */

private function getAPIEquipments(int $submissionId): array
{
    return SubmissionProgramEquipments::select(
            'equipment_id',
            'equipment_name',
            'num_existing_equipment',
            'num_to_purchased',
            'justification',
            'num_existing_equipment_collaborating'
        )
        ->where('submission_id', $submissionId)
        ->get()
        ->map(fn ($r) => $r->toArray())
        ->all();
}


/* =========================================================
 |  IMPLEMENTATION SITES + SITE BUDGET
 * ========================================================= */

private function getAPIImplementationSites(int $submissionId): array
{
    $sites = SiteOfImplementation::query()
        ->with([
            'municipality.province',
            'municipality.region',
            'barangay',
            'country',
        ])
        ->where('submission_id', $submissionId)
        ->get();

    return $sites->map(function ($i) {
        $m = $i->municipality;
        $p = $m?->province;
        $r = $m?->region;
        $b = $i->barangay;
        $c = $i->country;

        return [
            'site_id' => (int) $i->site_id,
            'implementation_sites' => $i->site,                 // alias of i.site
            'municipality_id' => $m?->municipality_id,
            'municipality' => $m?->title,
            'district' => $m?->district ?? '0',                 // COALESCE(m.district,'0')
            'province_id' => $p?->province_id,
            'province' => $p?->title,
            'region_id' => $r?->region_id,
            'region' => $r?->title,
            'barangay_id' => $b?->barangay_id,
            'barangay' => $b?->title,

            'foreign_barangay' => $i->foreign_barangay,
            'foreign_municipality' => $i->foreign_municipality,
            'foreign_district' => $i->foreign_district,
            'foreign_province' => $i->foreign_province,
            'foreign_region' => $i->foreign_region,

            'country_id' => $c?->country_id ?? $i->country_id,
            'country' => $c?->title,
        ];
    })->all();
}

private function getAPISitesBudget(int $submissionId): array
{
    $rows = SubmissionImplementationSitesBudget::query()
        ->with(['site']) // joins site in PHP side
        ->where('submission_id', $submissionId)
        ->orderBy('count_year')
        ->get();

    return $rows->map(function ($i) {
        return [
            'site_budget_id' => (int) $i->site_budget_id,
            'year' => (string) $i->count_year,   // alias of i.count_year as year

            'site_id' => $i->site?->site_id ?? $i->site_id,
            'site' => $i->site?->site,           // from related site

            'site_ps' => $i->ps,                 // alias i.ps as site_ps
            'site_mooe' => $i->mooe,             // alias i.mooe as site_mooe
            'site_eo' => $i->co,                 // alias i.co as site_eo (same as Joomla)
        ];
    })->all();
}

/* =========================================================
 |  6Ps (Publication / Patent / Product / People / Place / Policy)
 |  These match your Joomla array output:
 |  [
 |    ['six_p_publication' => 1, 'title' => '...', 'value' => '...'],
 |    ...
 |  ]
 * ========================================================= */

private function getSixPsDescriptionsMap(): array
{
    // returns [sixps_id => description]
    return SixPs:: select('sixps_id', 'description')
        ->get()
        ->pluck('description', 'sixps_id')
        ->toArray();
}

private function getSixPsBaseRow(int $submissionId): ?object
{
    return DB::table('utxvj_pm_submission_data as sd')
        ->leftJoin('utxvj_pm_sixpsadditional as sa', 'sd.submission_id', '=', 'sa.submission_id')
        ->where('sd.submission_id', $submissionId)
        ->select('sd.submission_id', 'sd.six_p_publication', 'sd.six_p_patent', 'sd.six_p_product', 'sd.six_p_people', 'sd.six_p_place', 'sd.six_p_policy', 'sa.*')
        ->first();
}

private function explodeSixPsIds(?string $jsonish): array
{
    // Joomla did: explode('","', trim($field, '"'))
    if (!$jsonish) return [];
    $trimmed = trim($jsonish, '"');
    if ($trimmed === '') return [];
    return array_filter(array_map('trim', explode('","', $trimmed)));
}

private function getAPIPublication(int $submissionId): array
{
    $row = $this->getSixPsBaseRow($submissionId);
    if (!$row) return [];

    $descMap = $this->getSixPsDescriptionsMap();
    $ids = $this->explodeSixPsIds($row->six_p_publication);

    $out = [];
    foreach ($ids as $sixId) {
        $description = $descMap[$sixId] ?? 'No description available';
        $value = '';

        if ((int)$sixId === 1 && stripos($description, 'Number of ISI- and/or SCOPUS- indexed publications') !== false) {
            $value = $row->pub_isoscopus ?? '';
        } elseif ((int)$sixId === 2 && stripos($description, 'High impact factor journal publication') !== false) {
            $value = $row->pub_highimpact ?? '';
        } elseif ((int)$sixId === 3 && stripos($description, 'Industry Article Citation Impact') !== false) {
            $value = $row->pub_industry ?? '';
        }

        $out[] = [
            'six_p_publication' => $sixId,
            'title' => $description,
            'value' => $value,
        ];
    }

    return $out;
}

private function getAPIPatent(int $submissionId): array
{
    $row = $this->getSixPsBaseRow($submissionId);
    if (!$row) return [];

    $descMap = $this->getSixPsDescriptionsMap();
    $ids = $this->explodeSixPsIds($row->six_p_patent);

    $out = [];
    foreach ($ids as $sixId) {
        $description = $descMap[$sixId] ?? 'No description available';
        $value = '';

        if ((int)$sixId === 4 && stripos($description, 'Total Patent Volume') !== false) {
            $value = $row->pat_volume ?? '';
        } elseif ((int)$sixId === 5 && stripos($description, 'Total Patent Success') !== false) {
            $value = $row->pat_success ?? '';
        } elseif ((int)$sixId === 6 && stripos($description, 'Number of Global Patents') !== false) {
            $value = $row->pat_globalPat ?? '';
        } elseif ((int)$sixId === 7 && stripos($description, 'Number of utility models') !== false) {
            $value = $row->pat_um ?? '';
        } elseif ((int)$sixId === 8 && stripos($description, 'Patent Citations') !== false) {
            $value = $row->pat_citations ?? '';
        } elseif ((int)$sixId === 9 && stripos($description, 'Percent of Patents Cited') !== false) {
            $value = $row->pat_percentCited ?? '';
        } elseif ((int)$sixId === 10 && stripos($description, 'Number Utility Models filed') !== false) {
            $value = $row->pat_umFiled ?? '';
        } elseif ((int)$sixId === 11 && stripos($description, 'Number of Utility Models granted') !== false) {
            $value = $row->pat_umGranted ?? '';
        } elseif ((int)$sixId === 12 && stripos($description, 'Number IP Patents filed') !== false) {
            $value = $row->pat_ipFiled ?? '';
        } elseif ((int)$sixId === 13 && stripos($description, 'Number of Patents granted') !== false) {
            $value = $row->pat_granted ?? '';
        }

        $out[] = [
            'six_p_patent' => $sixId,
            'title' => $description,
            'value' => $value,
        ];
    }

    return $out;
}

private function getAPIProduct(int $submissionId): array
{
    $row = $this->getSixPsBaseRow($submissionId);
    if (!$row) return [];

    $descMap = $this->getSixPsDescriptionsMap();
    $ids = $this->explodeSixPsIds($row->six_p_product);

    $out = [];
    foreach ($ids as $sixId) {
        $description = $descMap[$sixId] ?? 'No description available';
        $value = '';

        if ((int)$sixId === 14 && stripos($description, 'R&D Ideation informed by industry') !== false) {
            $value = $row->prod_rdIdeation ?? '';
        } elseif ((int)$sixId === 16 && stripos($description, 'TRL 1') !== false) {
            $value = $row->prod_trl1 ?? '';
        } elseif ((int)$sixId === 17 && stripos($description, 'TRL 2') !== false) {
            $value = $row->prod_trl2 ?? '';
        } elseif ((int)$sixId === 18 && stripos($description, 'TRL 3') !== false) {
            $value = $row->prod_trl3 ?? '';
        } elseif ((int)$sixId === 19 && stripos($description, 'TRL 4') !== false) {
            $value = $row->prod_trl4 ?? '';
        } elseif ((int)$sixId === 20 && stripos($description, 'TRL 5') !== false) {
            $value = $row->prod_trl5 ?? '';
        } elseif ((int)$sixId === 21 && stripos($description, 'TRL 6') !== false) {
            $value = $row->prod_trl6 ?? '';
        } elseif ((int)$sixId === 22 && stripos($description, 'TRL 7') !== false) {
            $value = $row->prod_trl7 ?? '';
        } elseif ((int)$sixId === 23 && stripos($description, 'TRL 8') !== false) {
            $value = $row->prod_trl8 ?? '';
        } elseif ((int)$sixId === 24 && stripos($description, 'TRL 9') !== false) {
            $value = $row->prod_trl9 ?? '';
        } elseif ((int)$sixId === 25 && stripos($description, 'Investment and Market Readiness Level') !== false) {
            $value = $row->prod_investment ?? '';
        } elseif ((int)$sixId === 26 && stripos($description, 'Tech Transfer to Commercialization Modalities') !== false) {
            $value = $row->prod_rdTechtransfer ?? '';
        } elseif ((int)$sixId === 27 && stripos($description, 'R&D leading to Extension') !== false) {
            $value = $row->prod_rdExtension ?? '';
        } elseif ((int)$sixId === 28 && stripos($description, 'Integrated and used market') !== false) {
            $value = $row->prod_integrated ?? '';
        } elseif ((int)$sixId === 29 && stripos($description, 'Business canvas developed') !== false) {
            $value = $row->prod_canvasDev ?? '';
        } elseif ((int)$sixId === 30 && stripos($description, 'R&D product is commercialized') !== false) {
            $value = $row->prod_rdCommercialized ?? '';
        }

        $out[] = [
            'six_p_product' => $sixId,
            'title' => $description,
            'value' => $value,
        ];
    }

    return $out;
}

private function getAPIPeople(int $submissionId): array
{
    $row = $this->getSixPsBaseRow($submissionId);
    if (!$row) return [];

    $descMap = $this->getSixPsDescriptionsMap();
    $ids = $this->explodeSixPsIds($row->six_p_people);

    $out = [];
    foreach ($ids as $sixId) {
        $description = $descMap[$sixId] ?? 'No description available';
        $value = '';

        if ((int)$sixId === 31 && stripos($description, 'support for graduate studies') !== false) {
            $value = $row->ppl_gradStudies ?? '';
        } elseif ((int)$sixId === 32 && stripos($description, 'continuing professional development') !== false) {
            $value = $row->ppl_profDev ?? '';
        } elseif ((int)$sixId === 33 && stripos($description, 'Number of policies') !== false) {
            $value = $row->ppl_policies ?? '';
        } elseif ((int)$sixId === 34 && stripos($description, 'Number of S&T MSMEs') !== false) {
            $value = $row->ppl_stMsmes ?? '';
        } elseif ((int)$sixId === 35 && stripos($description, 'Number of STI jobs created') !== false) {
            $value = $row->ppl_stiJobs ?? '';
        } elseif ((int)$sixId === 36 && stripos($description, 'startups or enterprises created') !== false) {
            $value = $row->ppl_stStartups ?? '';
        } elseif ((int)$sixId === 37 && stripos($description, 'extension beneficiaries trained') !== false) {
            $value = $row->ppl_extension ?? '';
        }

        $out[] = [
            'six_p_people' => $sixId,
            'title' => $description,
            'value' => $value,
        ];
    }

    return $out;
}

private function getAPIPlace(int $submissionId): array
{
    $row = $this->getSixPsBaseRow($submissionId);
    if (!$row) return [];

    $descMap = $this->getSixPsDescriptionsMap();
    $ids = $this->explodeSixPsIds($row->six_p_place);

    $out = [];
    foreach ($ids as $sixId) {
        $description = $descMap[$sixId] ?? 'No description available';
        $value = '';

        if ((int)$sixId === 38 && stripos($description, 'projects conducted jointly with industry') !== false) {
            $value = $row->pp_projects ?? '';
        } elseif ((int)$sixId === 39 && stripos($description, 'Number of incubatees assisted') !== false) {
            $value = $row->pp_incubatees ?? '';
        } elseif ((int)$sixId === 40 && stripos($description, 'Total investments or grants received') !== false) {
            $value = $row->pp_investment ?? '';
        } elseif ((int)$sixId === 41 && stripos($description, 'industry-sponsored research expenditures') !== false) {
            $value = $row->pp_pesoValue ?? '';
        } elseif ((int)$sixId === 42 && stripos($description, 'individual private sector entities') !== false) {
            $value = $row->pp_privateS ?? '';
        } elseif ((int)$sixId === 43 && stripos($description, 'Number of industry collaborators') !== false) {
            $value = $row->pp_industryCollab ?? '';
        } elseif ((int)$sixId === 44 && stripos($description, 'community-based collaborators') !== false) {
            $value = $row->pp_commCollab ?? '';
        } elseif ((int)$sixId === 45 && stripos($description, 'grants, contracts and sub-agreements') !== false) {
            $value = $row->pp_grants ?? '';
        } elseif ((int)$sixId === 46 && stripos($description, 'utility models commercialized') !== false) {
            $value = $row->pp_umCommercialized ?? '';
        }

        $out[] = [
            'six_p_place' => $sixId,
            'title' => $description,
            'value' => $value,
        ];
    }

    return $out;
}

private function getAPIPolicy(int $submissionId): array
{
    $row = $this->getSixPsBaseRow($submissionId);
    if (!$row) return [];

    $descMap = $this->getSixPsDescriptionsMap();
    $ids = $this->explodeSixPsIds($row->six_p_policy);

    $out = [];
    foreach ($ids as $sixId) {
        $description = $descMap[$sixId] ?? 'No description available';
        $value = '';

        if ((int)$sixId === 48 && stripos($description, 'Number of policies') !== false) {
            $value = $row->pol_policies ?? '';
        }

        $out[] = [
            'six_p_policy' => $sixId,
            'title' => $description,
            'value' => $value,
        ];
    }

    return $out;
}

/* =========================================================
 |  LIB: getAPILIBData + PS/MOOE/CO (ported)
 * ========================================================= */

private function getAPILIBData(int $submissionId, int $agencyId): array
{
    $rows = DB::table('utxvj_pm_submission_lib as l')
        ->leftJoin('utxvj_pm_submission_data as sd', 'sd.submission_id', '=', 'l.submission_id')
        ->where('l.submission_id', $submissionId)
        ->orderBy('l.lib_id', 'asc')
        ->select([
            'l.lib_id',
            'l.current_funding',
            'l.saving',
            'l.split_fund',
            'l.within_ceiling',
            'l.above_ceiling',
            'l.status',
            'l.remarks',
            'l.lib_revision_id',
            'l.draft_lib_revision_id',
            'sd.proposal_code as project_id', // ✅ add project_id here
        ])
        ->get();

    $y = 0;
    $lib = [];

    foreach ($rows as $value) {
        $y++;

        $item = [
            'lib_id'                => (int) $value->lib_id,
            'project_id'            => (string) ($value->project_id ?? ''), // ✅ include in payload
            'current_funding'       => $value->current_funding,
            'saving'                => $value->saving,
            'split_fund'            => $value->split_fund,
            'within_ceiling'        => $value->within_ceiling,
            'above_ceiling'         => $value->above_ceiling,
            'status'                => $value->status,
            'remarks'               => $value->remarks,
            'lib_revision_id'       => $value->lib_revision_id,
            'draft_lib_revision_id' => $value->draft_lib_revision_id,
            'year'                  => (string) $y,
        ];

        // Keep LIB breakdowns
        $item['ps']   = $this->getAPIPS((int) $value->lib_id, $agencyId);
        $item['mooe'] = $this->getAPIMOOE((int) $value->lib_id, $agencyId);
        $item['co']   = $this->getAPICO((int) $value->lib_id, $agencyId);

        $lib[] = $item;
    }

    return $lib;
}


private function getAPIPosition(int $psItemId): ?array
{
    $row = DB::table('utxvj_pm_personal_service_items as i')
        ->leftJoin('utxvj_pm_personal_services as p', 'p.ps_id', '=', 'i.ps_id')
        ->where('i.ps_item_id', $psItemId)
        ->select([
            DB::raw('i.ps_item_id as position_id'),
            'i.year_rate',
            DB::raw('p.ps_id as position_name_id'),
            DB::raw('p.title as position_name'),
            DB::raw('i.salary as rate'),
        ])
        ->first();

    return $row ? (array) $row : null;
}

private function getAPIUACS(int $mooeId, int $mooeSubcategoryId): ?string
{
    $row = DB::table('utxvj_pm_mooe_items')
        ->where('mooe_id', $mooeId)
        ->where('mooe_subcat_id', $mooeSubcategoryId)
        ->value('uacs_code');

    return $row ?: null;
}

private function getAPIPS(int $libId, int $agencyId): array
{
    $rows = DB::table('utxvj_pm_submission_lib_items as i')
        ->leftJoin('utxvj_pm_personal_service_items as p', 'p.ps_item_id', '=', 'i.ps_item_id')
        ->where('i.item', 1)
        ->where('i.lib_id', $libId)
        ->select([
            'i.cost_type',
            'i.ps_type',
            DB::raw('i.ps_quantity as num_position'),
            DB::raw('i.ps_num_duration as num_duration'),
            'i.percent_devoted',
            'i.responsibilities',
            'i.ps_item_id',
            'i.counterpart_agency_id',
            'i.agency_id',
            DB::raw('i.counterpart_dost as counterpart_dost_id'),
            'i.amount',
            'p.mode_payment',
        ])
        ->get();

    $out = [];
    foreach ($rows as $r) {
        $item = (array) $r;

        // match Joomla: if no counterpart_agency_id, amount = "0" and funding_agency = main agency
        if (empty($r->counterpart_agency_id)) {
            $item['amount'] = "0";
            $item['funding_agency'] = (array) ($this->getAPIAgency($agencyId) ?? []);
        } else {
            $item['funding_agency'] = (array) ($this->getAPIAgency((int)$r->counterpart_agency_id) ?? []);
        }

        $item['imp_mon_agency'] = (array) ($this->getAPIAgency((int)$r->agency_id) ?? []);
        $item['counterpart_dost'] = (array) ($this->getAPIAgency((int)$r->counterpart_dost_id) ?? []);
        $item['position'] = (array) ($this->getAPIPosition((int)$r->ps_item_id) ?? []);

        unset($item['counterpart_agency_id'], $item['agency_id'], $item['ps_item_id'], $item['counterpart_dost_id']);

        $out[] = $item;
    }

    return $out;
}

private function getAPIMOOE(int $libId, int $agencyId): array
{
    $rows = DB::table('utxvj_pm_submission_lib_items as i')
        ->leftJoin('utxvj_pm_mooe as m', 'm.mooe_id', '=', 'i.mooe_id')
        ->leftJoin('utxvj_pm_mooe_subcategories as ms', 'ms.mooe_subcat_id', '=', 'i.mooe_subcat_id')
        ->leftJoin('utxvj_pm_mooe_items as mi', 'mi.mooe_item_id', '=', 'i.mooe_item_id')
        ->where('i.item', 2)
        ->where('i.lib_id', $libId)
        ->select([
            'i.cost_type',
            'm.mooe_id',
            DB::raw('m.title as mooe_classification'),
            DB::raw('ms.title as mooe_subcategory'),
            DB::raw('ms.mooe_subcat_id as mooe_subcategory_id'),
            DB::raw("COALESCE(mi.mooe_item_id,'') as mooe_item_id"),
            DB::raw("COALESCE(mi.title,'') as mooe_item"),
            'mi.uacs_code',
            'i.mooe_specification',
            'i.amount',
            'i.counterpart_agency_id',
            'i.agency_id',
            DB::raw('i.counterpart_dost as counterpart_dost_id'),
        ])
        ->get();

    $out = [];
    foreach ($rows as $r) {
        $item = (array) $r;

        if (empty($r->counterpart_agency_id)) {
            $item['funding_agency'] = (array) ($this->getAPIAgency($agencyId) ?? []);
        } else {
            $item['funding_agency'] = (array) ($this->getAPIAgency((int)$r->counterpart_agency_id) ?? []);
        }

        // match Joomla: if mooe_item_id empty -> get UACS via mooe_id + mooe_subcategory_id
        if (empty($item['mooe_item_id'])) {
            $item['uacs_code'] = $this->getAPIUACS((int)$r->mooe_id, (int)$r->mooe_subcategory_id);
        }

        $item['imp_mon_agency'] = (array) ($this->getAPIAgency((int)$r->agency_id) ?? []);
        $item['counterpart_dost'] = (array) ($this->getAPIAgency((int)$r->counterpart_dost_id) ?? []);

        unset($item['counterpart_agency_id'], $item['agency_id'], $item['counterpart_dost_id']);

        $out[] = $item;
    }

    return $out;
}

private function getAPICO(int $libId, int $agencyId): array
{
    $rows = DB::table('utxvj_pm_submission_lib_items as i')
        ->where('i.item', 3)
        ->where('i.lib_id', $libId)
        ->select([
            'i.cost_type',
            'i.co_quantity',
            'i.co_amount',
            'i.co_description',
            'i.amount',
            'i.counterpart_agency_id',
            'i.agency_id',
            DB::raw('i.counterpart_dost as counterpart_dost_id'),
        ])
        ->get();

    $out = [];
    foreach ($rows as $r) {
        $item = (array) $r;

        if (empty($r->counterpart_agency_id)) {
            $item['funding_agency'] = (array) ($this->getAPIAgency($agencyId) ?? []);
        } else {
            $item['funding_agency'] = (array) ($this->getAPIAgency((int)$r->counterpart_agency_id) ?? []);
        }

        $item['imp_mon_agency'] = (array) ($this->getAPIAgency((int)$r->agency_id) ?? []);
        $item['counterpart_dost'] = (array) ($this->getAPIAgency((int)$r->counterpart_dost_id) ?? []);

        unset($item['counterpart_agency_id'], $item['agency_id'], $item['counterpart_dost_id']);

        $out[] = $item;
    }

    return $out;
}

    /** Replace the 'id' token in the LIB endpoint with the proposal code (Joomla-compatible). */
    private function interpolateLibEndpoint(string $endpointLib, string $proposalCode): string
    {
        return preg_replace('/id/', $proposalCode, $endpointLib, 1);
    }


    public function searchProjectsDetailed(Request $request)
    {
        // Validate like your existing searchProjects(), but allow larger per_page if you want
        $validated = $request->validate([
            'search'   => ['nullable','string'],
            'page'     => ['nullable','integer','min:1'],
            'per_page' => ['nullable','integer','min:1','max:200'],
            'sort_by'  => ['nullable','in:proposal_code,submission_id'],
            'sort'     => ['nullable','in:asc,desc'],
        ]);

        $search  = trim((string)($validated['search'] ?? ''));
        $page    = (int)($validated['page'] ?? 1);
        $perPage = (int)($validated['per_page'] ?? 10);
        $offset  = ($page - 1) * $perPage;

        // Sort whitelist -> map to real columns (avoid SQL injection)
        $sortMap = [
            'proposal_code' => 'sd.proposal_code',
            'submission_id' => 's.submission_id',
        ];
        $sortBy = $sortMap[$validated['sort_by'] ?? 'proposal_code'] ?? 'sd.proposal_code';
        $sortDir = strtolower($validated['sort'] ?? 'asc') === 'desc' ? 'desc' : 'asc';

        // Apigility excludes these statuses (keep same list)
        $excludedStatuses = [1,8,15,19,21,23,26,28,31,48,49,11]; // includes 11 in main query :contentReference[oaicite:5]{index=5} :contentReference[oaicite:6]{index=6}

        // -------- COUNT (DISTINCT sd.submission_id) --------
        $countQ = DB::table('utxvj_pm_submission_data as sd')
            ->leftJoin('utxvj_pm_submissions as s', 'sd.submission_id', '=', 's.submission_id')
            ->whereNotIn('s.current_status', $excludedStatuses);

        if ($search !== '') {
            $countQ->whereRaw('TRIM(LOWER(sd.public_title)) LIKE TRIM(LOWER(?))', ['%'.$search.'%']);
        }

        $totalRecords = (int) $countQ->distinct('sd.submission_id')->count('sd.submission_id');
        $totalPages   = (int) max(1, ceil($totalRecords / max(1, $perPage)));

        // -------- MAIN QUERY --------
        // Mirrors your Apigility SELECT + joins + SUM buckets :contentReference[oaicite:7]{index=7}
        $base = DB::table('utxvj_pm_submission_data as sd')
            ->leftJoin('utxvj_pm_submissions as s', 'sd.submission_id', '=', 's.submission_id')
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
            ->whereNotIn('s.current_status', $excludedStatuses);

        if ($search !== '') {
            $base->whereRaw('TRIM(LOWER(sd.public_title)) LIKE TRIM(LOWER(?))', ['%'.$search.'%']);
        }

        $rows = $base
        ->selectRaw("
            sd.submission_id AS submission_id,

            MAX(sd.proposal_code) AS proposal_code,
            MAX(sd_program.public_title) AS program_title,
            MAX(sd.public_title) AS project_title,
            MAX(sd.objectives) AS objectives,
            MAX(sd.description) AS description,
            MAX(sd.economic_impact) AS economic_impact,
            MAX(statuses.title) AS current_status,
            MAX(agencies.title) AS implementing_agency,

            lib.lib_id AS lib_id,
            MAX(lib.cyear) AS cyear,

            libitem.counterpart_agency_id AS counterpart_agency_id,

            SUM(CASE WHEN libitem.item = 2 THEN COALESCE(libitem.amount, 0) ELSE 0 END) AS total_mooe,
            SUM(COALESCE(libitem.co_amount, 0)) AS total_co,
            SUM(
                COALESCE(libitem.ps_quantity, 0) *
                COALESCE(libitem.ps_num_duration, 0) *
                COALESCE(psi.salary, 0)
            ) AS total_ps
        ")
        ->groupBy('sd.submission_id', 'lib.lib_id', 'libitem.counterpart_agency_id')
        ->orderByRaw($sortBy.' '.$sortDir)
        ->offset($offset)
        ->limit($perPage)
        ->get();


        // -------- POST-PROCESS (same as Apigility grouping) -------- :contentReference[oaicite:8]{index=8}
        $projects = [];

        foreach ($rows as $row) {
            $submissionId = (string)($row->submission_id ?? '');
            $libId = $row->lib_id; // can be null
            $key = $submissionId . '_' . (string)$libId;

            if (!isset($projects[$key])) {
                $projects[$key] = [
                    'submission_id' => $submissionId,
                    'details' => [
                        'proposal_code'        => $row->proposal_code,
                        'program_title'        => $row->program_title,
                        'project_title'        => $row->project_title,
                        'objectives'           => $row->objectives,
                        'description'          => $row->description,
                        'economic_impact'      => $row->economic_impact,
                        'current_status'       => $row->current_status,
                        'implementing_agency'  => $row->implementing_agency,
                    ],
                    'lib' => [
                        'lib_id'        => $row->lib_id,
                        'submission_id' => $row->submission_id,
                        'cyear'         => $row->cyear,
                    ],
                    'amount_summary' => [
                        'dost'        => null,
                        'counterpart' => [],
                    ],
                ];
            }

            $amountSummary = [
                'counterpart_agency_id' => $row->counterpart_agency_id,
                'total_ps'   => (float) $row->total_ps,
                'total_mooe' => (float) $row->total_mooe,
                'total_co'   => (float) $row->total_co,
            ];

            if ((int)$row->counterpart_agency_id === 0) {
                $projects[$key]['amount_summary']['dost'] = $amountSummary;
            } else {
                $projects[$key]['amount_summary']['counterpart'][] = $amountSummary;
            }
        }

        $projects = array_values($projects);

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

    public function budgetHearing(Request $request)
    {
        // Accept JSON body like Apigility (POST) and also query params (GET)
        $input = $request->all();

        $page    = max(1, (int)($input['page'] ?? 1));
        $perPage = max(1, (int)($input['per_page'] ?? 10));
        $perPage = min($perPage, 200);
        $offset  = ($page - 1) * $perPage;

        $debug   = !empty($input['debug']);

        $yearFrom = (int)($input['year_from'] ?? 2022);
        $yearTo   = (int)($input['year_to']   ?? 2025);

        $statuses = $input['statuses'] ?? [53, 50, 16, 22];
        $statuses = is_array($statuses) ? array_values(array_filter(array_map('intval', $statuses))) : [53, 50, 16, 22];
        if (empty($statuses)) $statuses = [53, 50, 16, 22];

        $allowedSortColumns = [
            'submission_id', 'project_title', 'program_title', 'date_status_modified',
            'implementing_agency_title', 'country_title', 'region_title', 'province_title',
            'municipality_title', 'barangay_title',
            'lib_id', 'project_year', 'projectyear_amount',
        ];

        $sortBy  = in_array(($input['sort_by'] ?? ''), $allowedSortColumns, true)
            ? $input['sort_by']
            : 'date_status_modified';

        $sortDir = (strtolower((string)($input['sort'] ?? 'desc')) === 'asc') ? 'asc' : 'desc';

        // Map sort aliases -> real SQL columns (avoid injection)
        $sortMap = [
            'submission_id'              => 'sd.submission_id',
            'program_title'              => 'sd_program.public_title',
            'project_title'              => 'sd.public_title',
            'date_status_modified'       => 's.date_status_modified',
            'implementing_agency_title'  => 'ia.title',
            'country_title'              => 'countries.title',
            'region_title'               => 'reg.title',
            'province_title'             => 'prov.title',
            'municipality_title'         => 'muni.title',
            'barangay_title'             => 'brgy.title',
            'lib_id'                     => 'lib.lib_id',
            'project_year'               => 'prog.project_year',
            'projectyear_amount'         => 'prog.total_amount',
        ];
        $orderCol = $sortMap[$sortBy] ?? 's.date_status_modified';

        // ---------- COUNT ----------
        // Count distinct (submission_id, site_id) like your mapper :contentReference[oaicite:2]{index=2}
        $countSub = DB::table('utxvj_pm_submission_data as sd')
            ->join('utxvj_pm_submissions as s', 's.submission_id', '=', 'sd.submission_id')
            ->leftJoin('utxvj_pm_submission_implementation_sites as site', 'site.submission_id', '=', 'sd.submission_id')
            ->whereIn('s.current_status', $statuses)
            ->whereBetween(DB::raw('YEAR(s.date_status_modified)'), [$yearFrom, $yearTo])
            ->selectRaw('sd.submission_id, COALESCE(site.site_id, 0) as _site_id')
            ->distinct();

        $totalRecords = (int) DB::query()->fromSub($countSub, 'x')->count();

        $totalPages  = (int) max(1, ceil(max($totalRecords, 1) / max($perPage, 1)));
        $hasNextPage = $page < $totalPages;
        $hasPrevPage = $page > 1;

        // ---------- MAIN ----------
        // Mirrors your mapper SQL :contentReference[oaicite:3]{index=3}
        $q = DB::table('utxvj_pm_submission_data as sd')
            ->join('utxvj_pm_submissions as s', 's.submission_id', '=', 'sd.submission_id')
            ->leftJoin('utxvj_pm_submission_data as sd_program', 'sd_program.submission_id', '=', 's.program_id')

            // progress count
            ->leftJoinSub(
                DB::table('utxvj_pm_ftm_progress')
                    ->selectRaw('submission_id, COUNT(*) as progress_cnt')
                    ->groupBy('submission_id'),
                'ps',
                fn($j) => $j->on('ps.submission_id', '=', 'sd.submission_id')
            )

            // site count
            ->leftJoinSub(
                DB::table('utxvj_pm_submission_implementation_sites')
                    ->selectRaw('submission_id, COUNT(*) as site_cnt')
                    ->groupBy('submission_id'),
                'si_cnt',
                fn($j) => $j->on('si_cnt.submission_id', '=', 'sd.submission_id')
            )

            // site detail
            ->leftJoin('utxvj_pm_submission_implementation_sites as site', 'site.submission_id', '=', 'sd.submission_id')

            // lib header
            ->leftJoin('utxvj_pm_submission_lib as lib', 'lib.submission_id', '=', 's.submission_id')

            // per-lib_id per-ProjectYear SUM(amount) (note: uses ftm_progress.ProjectYear) :contentReference[oaicite:4]{index=4}
            ->leftJoinSub(
                DB::table('utxvj_pm_submission_lib_items as li')
                    ->join('utxvj_pm_ftm_progress as p', 'p.lib_id', '=', 'li.lib_id')
                    ->selectRaw('li.lib_id, p.ProjectYear as project_year, SUM(COALESCE(li.amount,0)) as total_amount')
                    ->groupBy('li.lib_id', 'p.ProjectYear'),
                'prog',
                fn($j) => $j->on('prog.lib_id', '=', 'lib.lib_id')
            )

            // implementing agency
            ->leftJoin('utxvj_pm_agencies as ia', 'ia.agency_id', '=', 'sd.implementing_agency_id')

            // cooperating agencies titles (CSV -> titles) :contentReference[oaicite:5]{index=5}
            ->leftJoinSub(
                DB::table('utxvj_pm_submission_data as sd2')
                    ->join('utxvj_pm_agencies as a', DB::raw("
                        FIND_IN_SET(
                            a.agency_id,
                            REPLACE(REPLACE(sd2.cooperating_agencies, '\"', ''), ' ', '')
                        ) > 0
                    "), DB::raw('1'), DB::raw('1'))
                    ->selectRaw("
                        sd2.submission_id,
                        GROUP_CONCAT(DISTINCT a.title ORDER BY a.title SEPARATOR ', ') as cooperating_agency_titles
                    ")
                    ->groupBy('sd2.submission_id'),
                'coop',
                fn($j) => $j->on('coop.submission_id', '=', 'sd.submission_id')
            )

            // geo lookups
            ->leftJoin('utxvj_pm_countries as countries', 'site.country_id', '=', 'countries.country_id')
            ->leftJoin('utxvj_pm_municipalities as muni', 'site.municipality_id', '=', 'muni.municipality_id')
            ->leftJoin('utxvj_pm_provinces as prov', 'muni.province_id', '=', 'prov.province_id')
            ->leftJoin('utxvj_pm_regions as reg', 'muni.region_id', '=', 'reg.region_id')
            ->leftJoin('utxvj_pm_barangays as brgy', 'site.barangay_id', '=', 'brgy.barangay_id')

            ->whereIn('s.current_status', $statuses)
            ->whereBetween(DB::raw('YEAR(s.date_status_modified)'), [$yearFrom, $yearTo]);

        $select = "
            sd.submission_id,
            sd_program.public_title AS program_title,
            sd.public_title AS project_title,
            s.date_status_modified,

            sd.implementing_agency_id,
            sd.cooperating_agencies,

            ia.title AS implementing_agency_title,
            coop.cooperating_agency_titles,

            countries.title AS country_title,
            reg.title AS region_title,
            prov.title AS province_title,
            muni.title AS municipality_title,
            brgy.title AS barangay_title,
            muni.district,

            lib.lib_id,
            prog.project_year,
            prog.total_amount AS projectyear_amount,

            COALESCE(ps.progress_cnt, 0) AS progress_count,
            COALESCE(si_cnt.site_cnt, 0) AS site_count
        ";

        if ($debug) {
            $select .= ", site.site_id AS _debug_site_id";
        }

        $rows = $q->selectRaw($select)
            ->orderByRaw($orderCol . ' ' . $sortDir)
            ->offset($offset)
            ->limit($perPage)
            ->get();

        // Output formatting exactly like mapper :contentReference[oaicite:6]{index=6}
        $data = $rows->map(function ($r) use ($debug) {
            $item = [
                'submission_id'              => isset($r->submission_id) ? (int)$r->submission_id : null,

                'program_title'              => $r->program_title ?? null,
                'project_title'              => $r->project_title ?? null,
                'date_status_modified'       => $r->date_status_modified ?? null,

                'implementing_agency_id'     => isset($r->implementing_agency_id) ? (int)$r->implementing_agency_id : null,
                'cooperating_agencies'       => $r->cooperating_agencies ?? null,

                'implementing_agency_title'  => $r->implementing_agency_title ?? null,
                'cooperating_agency_titles'  => $r->cooperating_agency_titles ?? null,

                'country_title'              => $r->country_title ?? null,
                'region_title'               => $r->region_title ?? null,
                'province_title'             => $r->province_title ?? null,
                'municipality_title'         => $r->municipality_title ?? null,
                'barangay_title'             => $r->barangay_title ?? null,
                'district'                   => $r->district ?? null,

                'lib_id'                     => isset($r->lib_id) ? (int)$r->lib_id : null,
                'project_year'               => isset($r->project_year) ? (int)$r->project_year : null,
                'projectyear_amount'         => isset($r->projectyear_amount) ? (float)$r->projectyear_amount : null,

                'progress_count'             => isset($r->progress_count) ? (int)$r->progress_count : 0,
                'site_count'                 => isset($r->site_count) ? (int)$r->site_count : 0,
            ];

            if ($debug) {
                $item['_debug_site_id'] = $r->_debug_site_id ?? null;
            }

            return $item;
        })->values();

        return response()->json([
            'data' => $data,
            'pagination' => [
                'current_page'      => $page,
                'per_page'          => $perPage,
                'total_records'     => $totalRecords,
                'total_pages'       => $totalPages,
                'has_next_page'     => $hasNextPage,
                'has_previous_page' => $hasPrevPage,
            ],
            'filters' => [
                'year_from' => $yearFrom,
                'year_to'   => $yearTo,
                'statuses'  => $statuses,
                'sort_by'   => $sortBy,
                'sort'      => strtoupper($sortDir),
            ],
        ]);
    }

public function apisubmitPreview(Request $request)
{
    $submissionId = (int) $request->query('submission_id', 0);
    $payload = strtolower((string) $request->query('payload', 'all')); // all|project|lib|files|program|components

    if ($submissionId <= 0) {
        return response()->json([
            'ok' => false,
            'message' => 'submission_id is required'
        ], 422);
    }

    $allowed = ['all', 'project', 'lib', 'files', 'program', 'components'];
    if (!in_array($payload, $allowed, true)) {
        return response()->json([
            'ok' => false,
            'message' => 'Invalid payload. Allowed: ' . implode(',', $allowed)
        ], 422);
    }

    // Ensure submission exists
    $submission = Submissions::query()
        ->with(['submissionData', 'user'])
        ->where('submission_id', $submissionId)
        ->first();

    if (!$submission) {
        return response()->json([
            'ok' => false,
            'message' => 'Submission not found'
        ], 404);
    }

    $isProgram = in_array((int) $submission->proposal_type, [1, 3, 5], true);

    // -----------------------------
    // PROGRAM MODE
    // -----------------------------
    if ($isProgram) {

        // ✅ PROGRAM only
        if ($payload === 'program') {
            return response()->json([
                'ok' => true,
                'mode' => 'PROGRAM',
                'submission_id' => $submissionId,
                'program' => $this->getAPIProgramData($submissionId),
            ]);
        }

        // ✅ FILES only (program files)
        if ($payload === 'files') {
            return response()->json([
                'ok' => true,
                'mode' => 'PROGRAM',
                'submission_id' => $submissionId,
                'files' => $this->getAPIFilesData($submissionId),
            ]);
        }

        // ✅ COMPONENTS only (project payloads/files/lib per component)
        if ($payload === 'components') {
            $components = $this->getSubmissionComponentProjects($submissionId);

            $componentPayloads = [];
            foreach ($components as $proj) {
                $projId = (int) $proj->submission_id;

                $projLib = [];
                foreach ($this->getAPILIBData($projId, 0) as $lib) {
                    unset($lib['submission_id'], $lib['proposal_code']); // safe even if missing
                    $projLib[] = $lib;
                }

                $componentPayloads[] = [
                    'component_submission_id' => $projId,
                    'project' => $this->getAPIProjectData($projId),
                    'files'   => $this->getAPIFilesData($projId),
                    'lib'     => $projLib,
                ];
            }

            return response()->json([
                'ok' => true,
                'mode' => 'PROGRAM',
                'submission_id' => $submissionId,
                'components' => $componentPayloads,
            ]);
        }

        // ✅ ALL (default program response - your original)
        $programPayload = $this->getAPIProgramData($submissionId);
        $programFiles   = $this->getAPIFilesData($submissionId);

        $components = $this->getSubmissionComponentProjects($submissionId);

        $componentPayloads = [];
        foreach ($components as $proj) {
            $projId = (int) $proj->submission_id;

            $projPayload = $this->getAPIProjectData($projId);
            $projFiles   = $this->getAPIFilesData($projId);

            $projLib = [];
            foreach ($this->getAPILIBData($projId, 0) as $lib) {
                unset($lib['submission_id'], $lib['proposal_code']);
                $projLib[] = $lib;
            }

            $componentPayloads[] = [
                'component_submission_id' => $projId,
                'project' => $projPayload,
                'files'   => $projFiles,
                'lib'     => $projLib,
            ];
        }

        return response()->json([
            'ok' => true,
            'mode' => 'PROGRAM',
            'submission_id' => $submissionId,
            'program' => $programPayload,
            'files'   => $programFiles,
            'components' => $componentPayloads,
        ]);
    }

    // -----------------------------
    // PROJECT MODE
    // -----------------------------

    // ✅ PROJECT only
    if ($payload === 'project') {
        return response()->json([
            'ok' => true,
            'mode' => 'PROJECT',
            'submission_id' => $submissionId,
            'project' => $this->getAPIProjectData($submissionId),
        ]);
    }

    // ✅ LIB only
    if ($payload === 'lib') {
        $libPayloads = [];
        foreach ($this->getAPILIBData($submissionId, 0) as $lib) {
            unset($lib['submission_id'], $lib['proposal_code']);
            $libPayloads[] = $lib;
        }

        return response()->json([
            'ok' => true,
            'mode' => 'PROJECT',
            'submission_id' => $submissionId,
            'lib' => $libPayloads,
        ]);
    }

    // ✅ FILES only
    if ($payload === 'files') {
        return response()->json([
            'ok' => true,
            'mode' => 'PROJECT',
            'submission_id' => $submissionId,
            'files' => $this->getAPIFilesData($submissionId),
        ]);
    }

    // ✅ ALL (default project response - your original)
    $projectPayload = $this->getAPIProjectData($submissionId);

    $libPayloads = [];
    foreach ($this->getAPILIBData($submissionId, 0) as $lib) {
        unset($lib['submission_id'], $lib['proposal_code']);
        $libPayloads[] = $lib;
    }

    $filePayloads = $this->getAPIFilesData($submissionId);

    return response()->json([
        'ok' => true,
        'mode' => 'PROJECT',
        'submission_id' => $submissionId,
        'project' => $projectPayload,
        'files'   => $filePayloads,
        'lib'     => $libPayloads,
    ]);
}


public function fprdiApprovedProposals(Request $request)
{
    $institutionId = 4391;

    $allowedStatuses = [16, 46, 50];

    $search = $request->filled('search')
        ? trim($request->input('search'))
        : null;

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

    $allowedSortColumns = [
        'proposal_code' => 'sd.proposal_code',
        'public_title' => 'sd.public_title',
        'full_name' => 'ud.last_name',
        'current_status' => 'ss.title',
        'submission_id' => 's.submission_id',
    ];

    $sortByInput = $request->input('sort_by', 'proposal_code');

    $sortBy = $allowedSortColumns[$sortByInput] ?? 'sd.proposal_code';

    $sort = strtolower($request->input('sort', 'asc')) === 'desc'
        ? 'DESC'
        : 'ASC';

    $baseQuery = DB::table('utxvj_pm_submissions as s')
        ->leftJoin('utxvj_pm_submission_data as sd', 's.submission_id', '=', 'sd.submission_id')
        ->leftJoin('utxvj_pm_user_data as ud', 'ud.user_id', '=', 's.user_id')
        ->leftJoin('utxvj_pm_statuses as ss', 'ss.status_id', '=', 's.current_status')
        ->where('ud.institution_id', $institutionId)
        ->whereIn('s.current_status', $allowedStatuses);

    if ($search) {
        $baseQuery->where(function ($query) use ($search) {
            $query->where('sd.proposal_code', 'LIKE', '%' . $search . '%')
                ->orWhere('sd.public_title', 'LIKE', '%' . $search . '%')
                ->orWhere('ud.last_name', 'LIKE', '%' . $search . '%')
                ->orWhere('ud.first_name', 'LIKE', '%' . $search . '%')
                ->orWhere('ss.title', 'LIKE', '%' . $search . '%');
        });
    }

    $totalRecords = (clone $baseQuery)->count();

    $rows = $baseQuery
        ->select([
            's.submission_id',
            DB::raw("CONCAT(ud.last_name, ', ', ud.first_name) AS full_name"),
            'sd.proposal_code',
            'sd.public_title',
            'ss.title as current_status',
        ])
        ->orderByRaw($sortBy . ' ' . $sort)
        ->offset($offset)
        ->limit($perPage)
        ->get();

    $totalPages = (int) ceil($totalRecords / $perPage);

    return response()->json([
        'success' => true,
        'message' => 'DOST-FPRDI approved proposals retrieved successfully.',
        'filters' => [
            'institution_id' => $institutionId,
            'current_statuses' => $allowedStatuses,
            'search' => $search,
        ],
        'data' => $rows,
        'pagination' => [
            'current_page' => $page,
            'per_page' => $perPage,
            'total_records' => $totalRecords,
            'total_pages' => $totalPages,
            'has_next_page' => $page < $totalPages,
            'has_previous_page' => $page > 1,
        ],
    ]);
}


  
}
