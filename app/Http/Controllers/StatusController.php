<?php

namespace App\Http\Controllers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Throwable;
use Illuminate\Support\Facades\Schema;

class StatusController extends Controller
{
         // If you want Passport protection, uncomment:
    // public function __construct() {
    //     $this->middleware(['auth:api', 'scopes:dpmis:read'])->only('index');
    //     $this->middleware(['auth:api', 'scopes:dpmis:write'])->only(['store','update','destroy']);
    // }

    /** GET /api/v1/statuses?per_page=15  (mirror of fetchAll) */
    public function index(Request $request)
    {
        $perPage = max(1, min((int)$request->integer('per_page', 15), 100));

        // If you want the original table (utxvj_pm_submission_data):
        /** @var LengthAwarePaginator $rows */
        $rows = DB::table('utxvj_pm_submission_data')->paginate($perPage);

        return response()->json($rows);
    }

//Reed version
    // public function store(Request $request)
    // {
    //     $data = $this->validatePayload($request);

    //     // e.g. "CP-2025-12-A2-PCAARRD-192" -> 192
    //     $submissionId = $this->normalizeSubmissionId($data['project_id']);

    //     // mapped internal status_id (your ladder)
    //     $mappedDpmis = $this->mapStatus(
    //         (int) $data['status_type'],
    //         (int) ($data['is_closed'] ?? 0)
    //     );

    //     $now = Carbon::now()->toDateTimeString();

    //     try {
    //         DB::transaction(function () use ($data, $submissionId, $mappedDpmis, $now) {

    //             // 1) Find the previous INTERNAL status_id (most recent history row)
    //             $prevInternalStatusId = DB::table('utxvj_pm_submission_statuses')
    //                 ->where('submission_id', $submissionId)
    //                 ->orderByDesc('date_created')
    //                 ->value('status_id'); // INTERNAL (mapped) status

    //             // 2) Resolve transition_id based on prev -> next INTERNAL status
    //             // NOTE: If there is no previous row yet, transition_id will stay NULL.
        

    // // Default transition rule
    // $transitionId = null;

    // // ? If status is In Progress, always default to transition_id = 91
    // // Your payload sends status_type=1 for "In Progress" (based on your screenshot),
    // // but we also guard using the name just in case.
    // $isInProgress = ((int) $data['status_type'] === 1)
    //     || (strtolower(trim((string) $data['status_name'])) === 'in progress');

    // if ($isInProgress) {
    //     $transitionId = 91;
    // } else {
    //     // Normal transition lookup: previous INTERNAL status -> new INTERNAL status
    //     if (!is_null($prevInternalStatusId)) {
    //         $transitionId = DB::table('utxvj_pm_transitions')
    //             ->where('connected_status_id', (int) $prevInternalStatusId)
    //             ->where('outgoing_status_id', (int) $mappedDpmis)
    //             ->value('transition_id');
    //     }
    // }

    //             /* ------------------------------
    //             * Upsert history row
    //             * ------------------------------ */
    //             $key = [
    //                 'submission_id'    => $submissionId,
    //                 'agency_status_id' => (int) $data['status_id'], // council code you send (e.g., 1, 40, etc)
    //             ];

    //             $payload = [
    //                 'submission_id'        => $submissionId,
    //                 'concept_id'           => $submissionId,

    //                 'agency_status_id'     => (int) $data['status_id'],
    //                 'agency_status_name'   => (string) $data['status_name'],
    //                 'agency_status_type'   => (int) $data['status_type'],

    //                 'remarks'              => (string) ($data['remarks'] ?? ''),
    //                 'date_created'         => $data['date_created'] ?? $now,
    //                 'agency_created_by'    => (string) ($data['created_by'] ?? ''),
    //                 'evaluation_level'     => (int) ($data['evaluation_level'] ?? 0),
    //                 'is_closed'            => (int) ($data['is_closed'] ?? 0),

    //                 // INTERNAL mapped status (what your table shows as 45, 40, etc)
    //                 'status_id'            => (int) $mappedDpmis,

    //                 // ? this is the fix
    //                 'transition_id'        => $transitionId,
    //             ];

    //             $exists = DB::table('utxvj_pm_submission_statuses')->where($key)->exists();

    //             if ($exists) {
    //                 DB::table('utxvj_pm_submission_statuses')
    //                     ->where($key)
    //                     ->update($payload + ['date_modified' => $now]);
    //             } else {
    //                 DB::table('utxvj_pm_submission_statuses')
    //                     ->insert($payload + ['date_modified' => $now]);
    //             }

    //             /* -----------------------------------------
    //             * Update utxvj_pm_submissions.current_status
    //             * (keep your existing logic)
    //             * ----------------------------------------- */
    //             if ((int) $mappedDpmis === 49) {
    //                 $programId = DB::table('utxvj_pm_submissions')
    //                     ->where('submission_id', $submissionId)
    //                     ->value('program_id');

    //                 $update = [
    //                     'date_status_modified' => $payload['date_created'],
    //                     'current_status'       => 49,
    //                 ];

    //                 if (!is_null($programId)) {
    //                     $update['reference_id'] = $programId;
    //                     $update['program_id']   = null;
    //                 }

    //                 DB::table('utxvj_pm_submissions')
    //                     ->where('submission_id', $submissionId)
    //                     ->update($update);

    //                 // Best-effort cron call
    //                 try {
    //                     Http::timeout(10)->get('http://dpmis.dost.gov.ph/index.php', [
    //                         'option' => 'com_ajtechsadmin',
    //                         'view'   => 'cronjob',
    //                         'task'   => 'api.apiresubmit',
    //                         'id'     => $submissionId,
    //                     ]);
    //                 } catch (\Throwable $e) {
    //                     Log::warning('cron apiresubmit failed', [
    //                         'submission_id' => $submissionId,
    //                         'error'         => $e->getMessage(),
    //                     ]);
    //                 }
    //             } else {
    //                 $blocked = DB::table('utxvj_pm_submissions')
    //                     ->where('submission_id', $submissionId)
    //                     ->whereIn('current_status', [15, 50, 28])
    //                     ->exists();

    //                 if (!$blocked) {
    //                     DB::table('utxvj_pm_submissions')
    //                         ->where('submission_id', $submissionId)
    //                         ->update([
    //                             'date_status_modified' => $payload['date_created'],
    //                             'current_status'       => (int) $data['status_id'], // council code
    //                         ]);
    //                 }
    //             }

    //             /* ---------------------------------------------------------
    //             * Mirror to concept header table current_status
    //             * --------------------------------------------------------- */
    //             $conceptTables = [
    //                 'ubvvi_pm_submissions_conceptproposal',
    //                 'utxvj_pm_submissions_conceptproposal',
    //             ];

    //             foreach ($conceptTables as $tbl) {
    //                 if (Schema::hasTable($tbl) && Schema::hasColumn($tbl, 'current_status')) {

    //                     $affected = DB::table($tbl)
    //                         ->where(function ($q) use ($submissionId) {
    //                             $q->where('submission_id', $submissionId)
    //                             ->orWhere('concept_id', $submissionId);
    //                         })
    //                         ->update([
    //                             'current_status' => (int) $data['status_id'],
    //                             'updated_at'     => now(),
    //                         ]);

    //                     if ($affected === 0) {
    //                         Log::warning('concept header not updated (no matching row)', [
    //                             'table'         => $tbl,
    //                             'submission_id' => $submissionId,
    //                         ]);
    //                     }

    //                     break;
    //                 }
    //             }
    //         });

    //         return response()->json(['status' => 'ok'], 200);

    //     } catch (\Throwable $e) {
    //         Log::error('Statuses.store failed', ['error' => $e->getMessage()]);
    //         return response()->json([
    //             'status'  => 'error',
    //             'message' => 'Failed to save status',
    //         ], 500);
    //     }
    // }

    





    /**
     * PUT /api/v1/statuses/{id}
     * Updates a specific row by its primary key (id). If you prefer the original Zend behavior
     * (update by submission_id + agency_status_id), just omit {id} from the route and call store().
     */


    public function store(Request $request)
    {
        $data = $this->validatePayload($request);

        // e.g. "CP-2025-12-A2-PCAARRD-192" -> 192
        $submissionId = $this->normalizeSubmissionId($data['project_id']);

        $statusType = (int) $data['status_type'];
        $isClosed   = (int) ($data['is_closed'] ?? 0);

        // ✅ INTERNAL mapped status_id (based on STATUS TYPE rules)
        // - type 1 & 9 => 45
        // - type 53    => 53
        // - type 54    => 54
        // - others     => your ladder
        if (in_array($statusType, [1, 9], true)) {
            $mappedDpmis = 45;
        } elseif ($statusType === 53) {
            $mappedDpmis = 53;
        } elseif ($statusType === 54) {
            $mappedDpmis = 54;
        } else {
            $mappedDpmis = $this->mapStatus($statusType, $isClosed);
        }

        $now = Carbon::now()->toDateTimeString();

        try {
            DB::transaction(function () use ($data, $submissionId, $mappedDpmis, $now, $statusType) {

                // 1) Find previous INTERNAL status_id
                $prevInternalStatusId = DB::table('utxvj_pm_submission_statuses')
                    ->where('submission_id', $submissionId)
                    ->orderByDesc('date_created')
                    ->value('status_id');

                // 2) Resolve transition_id based on STATUS TYPE rules
                $transitionId = null;

                // ✅ Force transition_id by status_type
                if (in_array($statusType, [1, 9], true)) {
                    $transitionId = 91;
                } elseif ($statusType === 53) {
                    $transitionId = 53;
                } elseif ($statusType === 54) {
                    $transitionId = 54;
                } else {
                    // fallback to normal transition lookup
                    if (!is_null($prevInternalStatusId)) {
                        $transitionId = DB::table('utxvj_z_ajtechs_transitions')
                            ->where('connected_status_id', (int) $prevInternalStatusId)
                            ->where('outgoing_status_id', (int) $mappedDpmis)
                            ->value('transition_id');
                    }
                }

                /* ------------------------------
                * Upsert history row
                * ------------------------------ */
                $key = [
                    'submission_id'    => $submissionId,
                    'agency_status_id' => (int) $data['status_id'], // council code stays here
                ];

                $payload = [
                    'submission_id'        => $submissionId,
                    'concept_id'           => $submissionId,

                    'agency_status_id'     => (int) $data['status_id'],
                    'agency_status_name'   => (string) $data['status_name'],
                    'agency_status_type'   => (int) $data['status_type'],

                    'remarks'              => (string) ($data['remarks'] ?? ''),
                    'date_created'         => $data['date_created'] ?? $now,
                    'agency_created_by'    => (string) ($data['created_by'] ?? ''),
                    'evaluation_level'     => (int) ($data['evaluation_level'] ?? 0),
                    'is_closed'            => (int) ($data['is_closed'] ?? 0),

                    // ✅ INTERNAL mapped status
                    'status_id'            => (int) $mappedDpmis,

                    // ✅ transition_id rule-based
                    'transition_id'        => $transitionId,
                ];

                $exists = DB::table('utxvj_pm_submission_statuses')->where($key)->exists();

                if ($exists) {
                    DB::table('utxvj_pm_submission_statuses')
                        ->where($key)
                        ->update($payload + ['date_modified' => $now]);
                } else {
                    DB::table('utxvj_pm_submission_statuses')
                        ->insert($payload + ['date_modified' => $now]);
                }

                /* -----------------------------------------
                * Update utxvj_pm_submissions.current_status
                * (leave as your existing logic)
                * ----------------------------------------- */
                if ((int) $mappedDpmis === 49) {
                    $programId = DB::table('utxvj_pm_submissions')
                        ->where('submission_id', $submissionId)
                        ->value('program_id');

                    $update = [
                        'date_status_modified' => $payload['date_created'],
                        'current_status'       => 49,
                    ];

                    if (!is_null($programId)) {
                        $update['reference_id'] = $programId;
                        $update['program_id']   = null;
                    }

                    DB::table('utxvj_pm_submissions')
                        ->where('submission_id', $submissionId)
                        ->update($update);

                    try {
                        Http::timeout(10)->get('http://dpmis.dost.gov.ph/index.php', [
                            'option' => 'com_ajtechsadmin',
                            'view'   => 'cronjob',
                            'task'   => 'api.apiresubmit',
                            'id'     => $submissionId,
                        ]);
                    } catch (\Throwable $e) {
                            Log::error('Statuses.store failed', [
                                'error' => $e->getMessage(),
                                'line' => $e->getLine(),
                                'file' => $e->getFile(),
                            ]);

                            return response()->json([
                                'status' => 'error',
                                'message' => $e->getMessage(),
                            ], 500);
                        }
                } else {
                    $blocked = DB::table('utxvj_pm_submissions')
                        ->where('submission_id', $submissionId)
                        ->whereIn('current_status', [15, 50, 28])
                        ->exists();

                    if (!$blocked) {
                        DB::table('utxvj_pm_submissions')
                            ->where('submission_id', $submissionId)
                            ->update([
                                'date_status_modified' => $payload['date_created'],
                                'current_status'       => (int) $data['status_id'], // keep council code here if you want
                            ]);
                    }
                }

                /* ---------------------------------------------------------
                * Mirror to concept header table current_status
                * ✅ MUST BE INTERNAL (45/53/54/etc), not council code
                * --------------------------------------------------------- */
                $conceptTables = [
                    'ubvvi_pm_submissions_conceptproposal',
                    'utxvj_pm_submissions_conceptproposal',
                ];

                foreach ($conceptTables as $tbl) {
                    if (Schema::hasTable($tbl) && Schema::hasColumn($tbl, 'current_status')) {

                        $affected = DB::table($tbl)
                            ->where(function ($q) use ($submissionId) {
                                $q->where('submission_id', $submissionId)
                                ->orWhere('concept_id', $submissionId);
                            })
                            ->update([
                                'current_status' => (int) $mappedDpmis, // ✅ INTERNAL
                                'updated_at'     => now(),
                            ]);

                        if ($affected === 0) {
                            Log::warning('concept header not updated (no matching row)', [
                                'table'         => $tbl,
                                'submission_id' => $submissionId,
                            ]);
                        }

                        break;
                    }
                }
            });

            return response()->json(['status' => 'ok'], 200);

       } catch (\Throwable $e) {
            Log::error('Statuses.store failed', [
                'error' => $e->getMessage(),
                'line' => $e->getLine(),
                'file' => $e->getFile(),
            ]);

            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    public function update(Request $request, int $id)
    {
        $data = $this->validatePayload($request);
        $submissionId = $this->normalizeSubmissionId($data['project_id']);
        $dpmis = $this->mapStatus((int)$data['status_type'], (int)($data['is_closed'] ?? 0));
        $now  = Carbon::now()->toDateTimeString();

        try {
            $row = DB::transaction(function () use ($id, $data, $submissionId, $dpmis, $now) {
                $exists = DB::table('utxvj_pm_submission_statuses')
                ->where('submission_status_id', $id)
                ->exists();
                if (!$exists) {
                    return null;
                }

              DB::table('utxvj_pm_submission_statuses')
                ->where('submission_status_id', $id)
                    ->update([
                        'submission_id'     => $submissionId,
                        'agency_status_id'  => (int)$data['status_id'],
                        'agency_status_name'=> (string)$data['status_name'],
                        'agency_status_type'=> (int)$data['status_type'],
                        'remarks'           => (string)($data['remarks'] ?? ''),
                        'date_created'      => $data['date_created'] ?? $now,
                        'agency_created_by' => (string)($data['created_by'] ?? ''),
                        'evaluation_level'  => (int)($data['evaluation_level'] ?? 0),
                        'is_closed'         => (int)($data['is_closed'] ?? 0),
                        'status_id'         => (int)$dpmis,
                    ]);

               return DB::table('utxvj_pm_submission_statuses')
                ->where('submission_status_id', $id)
                ->first();
            });
        } catch (Throwable $e) {
            Log::error('Statuses.update failed', ['e' => $e, 'id' => $id]);
            return response()->json(['message' => 'Failed to update status'], 500);
        }

        if (!$row) {
            return response()->json(['message' => 'Not found'], 404);
        }

        return response()->json($row);
    }

    /** DELETE /api/v1/statuses/by-submission/{submissionId} */
    public function destroy(int $submissionId)
    {
        try {
            $deleted = DB::table('utxvj_pm_submission_statuses')
                ->where('submission_id', $submissionId)
                ->delete();

            return response()->json(['deleted' => $deleted]);
        } catch (Throwable $e) {
            Log::error('Statuses.destroy failed', ['e' => $e, 'submissionId' => $submissionId]);
            return response()->json(['message' => 'Failed to delete statuses'], 500);
        }
    }

    /* ----------------- helpers ----------------- */

    private function validatePayload(Request $request): array
    {
        return $request->validate([
            'project_id'       => ['required','string','max:255'], // can be "123-456-789"
            'status_id'        => ['required','integer'],
            'status_name'      => ['required','string','max:255'],
            'status_type'      => ['required','integer', Rule::in([1,2,3,4,5,6,7,8,9,10,11,12,13,14,15,53,54])],
            'remarks'          => ['nullable','string'],
            'date_created'     => ['nullable','date'],
            'created_by'       => ['nullable','string','max:255'],
            'evaluation_level' => ['nullable','integer'],
            'is_closed'        => ['nullable','integer','in:0,1'],
        ]);
    }   

    private function normalizeSubmissionId(string $projectId): int
    {
        $tmp = explode('-', $projectId);
        return (int) end($tmp);
    }

    /** Map status_type + is_closed to dpmis_status_id (same as your Zend ladder) */
    private function mapStatus(int $statusType, int $isClosed): int
    {
        return match (true) {
            $statusType === 91                               => 91, // Inprogress
            $statusType === 2 && $isClosed === 0            => 45, // Inprogress
            $statusType === 2 && $isClosed === 1            => 46, // Approved for COUNCIL-GIA Funding
            $statusType === 3                               => 44, // Disapproved
            $statusType === 4                               => 47, // Returned
            $statusType === 5                               => 28, // Withdrawn
            $statusType === 6                               => 19, // Deferred
            $statusType === 7                               => 48, // Suspended
            $statusType === 8                               => 21, // Terminated
            $statusType === 9                               => 45, // Ongoing
            $statusType === 10                              => 18, // Extended
            $statusType === 11                                 => 52, // Returned for revision
            $statusType === 12                              => 49, // Excluded from program
            $statusType === 13                              => 38, // Endorsed for DOST-GIA Funding
            $statusType === 14                              => 46,
             $statusType === 15                              => 22,
            $statusType === 53                              => 53,
            $statusType === 54                              => 54,
            default                                         => 45, // safe default to Inprogress
        };
    }
}
