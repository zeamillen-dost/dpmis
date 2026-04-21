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
use Illuminate\Support\Str;

class StatusController extends Controller
{
    // public function __construct() {
    //     $this->middleware(['auth:api', 'scopes:dpmis:read'])->only('index');
    //     $this->middleware(['auth:api', 'scopes:dpmis:write'])->only(['store','update','destroy']);
    // }

    /** GET /api/v1/statuses?per_page=15 */
    public function index(Request $request)
    {
        $perPage = max(1, min((int) $request->integer('per_page', 15), 100));

        /** @var LengthAwarePaginator $rows */
        $rows = DB::table('utxvj_pm_submission_data')->paginate($perPage);

        return response()->json($rows);
    }

    public function store(Request $request)
    {
        $data = $this->validatePayload($request);

        // accept either proposal_code (concept) or project_id (fullblown)
        $rawProjectCode = trim((string) ($data['proposal_code'] ?? $data['project_id'] ?? ''));

        // concept if starts with CP-
        $isConcept = Str::startsWith(Str::upper($rawProjectCode), 'CP-');

        // normalize trailing numeric id
        $normalizedId = $this->normalizeSubmissionId($rawProjectCode);

        // save to ONLY ONE column
        $submissionId = $isConcept ? null : $normalizedId;
        $conceptId    = $isConcept ? $normalizedId : null;

        $statusType = (int) $data['status_type'];
        $isClosed   = (int) ($data['is_closed'] ?? 0);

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
            DB::transaction(function () use (
                $data,
                $rawProjectCode,
                $isConcept,
                $submissionId,
                $conceptId,
                $mappedDpmis,
                $now,
                $statusType
            ) {
                // 1) Find previous INTERNAL status_id using the correct entity column
                $prevQuery = DB::table('utxvj_pm_submission_statuses');

                if ($isConcept) {
                    $prevQuery->where('concept_id', $conceptId)
                        ->where(function ($q) {
                            $q->whereNull('submission_id')
                              ->orWhere('submission_id', 0);
                        });
                } else {
                    $prevQuery->where('submission_id', $submissionId)
                        ->where(function ($q) {
                            $q->whereNull('concept_id')
                              ->orWhere('concept_id', 0);
                        });
                }

                $prevInternalStatusId = $prevQuery
                    ->orderByDesc('date_created')
                    ->orderByDesc('submission_status_id')
                    ->value('status_id');

                // 2) Resolve transition_id
                $transitionId = null;

                if (in_array($statusType, [1, 9], true)) {
                    $transitionId = 91;
                } elseif ($statusType === 53) {
                    $transitionId = 53;
                } elseif ($statusType === 54) {
                    $transitionId = 54;
                } else {
                    if (!is_null($prevInternalStatusId)) {
                        $transitionId = DB::table('utxvj_z_ajtechs_transitions')
                            ->where('connected_status_id', (int) $prevInternalStatusId)
                            ->where('outgoing_status_id', (int) $mappedDpmis)
                            ->value('transition_id');
                    }
                }

                $payload = [
                    'submission_id'        => $submissionId,
                    'concept_id'           => $conceptId,

                    'agency_status_id'     => (int) $data['status_id'],
                    'agency_status_name'   => (string) $data['status_name'],
                    'agency_status_type'   => (int) $data['status_type'],

                    'remarks'              => (string) ($data['remarks'] ?? ''),
                    'date_created'         => $data['date_created'] ?? $now,
                    'agency_created_by'    => (string) ($data['created_by'] ?? ''),
                    'evaluation_level'     => (int) ($data['evaluation_level'] ?? 0),
                    'is_closed'            => (int) ($data['is_closed'] ?? 0),

                    'status_id'            => (int) $mappedDpmis,
                    'transition_id'        => $transitionId,
                ];

                // upsert history row using the correct entity column
                $existsQuery = DB::table('utxvj_pm_submission_statuses')
                    ->where('agency_status_id', (int) $data['status_id']);

                if ($isConcept) {
                    $existsQuery->where('concept_id', $conceptId)
                        ->where(function ($q) {
                            $q->whereNull('submission_id')
                              ->orWhere('submission_id', 0);
                        });
                } else {
                    $existsQuery->where('submission_id', $submissionId)
                        ->where(function ($q) {
                            $q->whereNull('concept_id')
                              ->orWhere('concept_id', 0);
                        });
                }

                $exists = $existsQuery->exists();

                if ($exists) {
                    $existsQuery->update($payload + ['date_modified' => $now]);
                } else {
                    DB::table('utxvj_pm_submission_statuses')
                        ->insert($payload + ['date_modified' => $now]);
                }

                /* -----------------------------------------
                 * Update utxvj_pm_submissions.current_status
                 * ONLY for fullblown submissions
                 * ----------------------------------------- */
                if (!$isConcept) {
                    // status_type 12 = Excluded from program
                    if ((int) $statusType === 12) {
                        $programId = DB::table('utxvj_pm_submissions')
                            ->where('submission_id', $submissionId)
                            ->value('program_id');

                        $update = [
                            'date_status_modified' => $payload['date_created'],
                            'current_status'       => (int) $statusType,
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
                            Log::error('Statuses.store cron failed', [
                                'error' => $e->getMessage(),
                                'line'  => $e->getLine(),
                                'file'  => $e->getFile(),
                                'id'    => $submissionId,
                            ]);
                        }
                    } else {
                        $blocked = DB::table('utxvj_pm_submissions')
                            ->where('submission_id', $submissionId)
                            ->whereIn('current_status', [15, 50, 28]) // review this if current_status now stores status_type
                            ->exists();

                        if (!$blocked) {
                            DB::table('utxvj_pm_submissions')
                                ->where('submission_id', $submissionId)
                                ->update([
                                    'date_status_modified' => $payload['date_created'],
                                    'current_status'       => (int) $statusType,
                                ]);
                        }
                    }
                }

                /* ---------------------------------------------------------
                 * Mirror to concept header table current_status
                 * IMPORTANT:
                 * concept payload  -> update by concept_id only
                 * fullblown payload -> update by submission_id only
                 * --------------------------------------------------------- */
                $conceptTables = [
                    'ubvvi_pm_submissions_conceptproposal',
                    'utxvj_pm_submissions_conceptproposal',
                ];

                foreach ($conceptTables as $tbl) {
                    if (Schema::hasTable($tbl) && Schema::hasColumn($tbl, 'current_status')) {
                        $headerQuery = DB::table($tbl);

                        if ($isConcept) {
                            $headerQuery->where('concept_id', $conceptId);
                        } else {
                            $headerQuery->where('submission_id', $submissionId);
                        }

                        $updatePayload = [
                            'current_status' => (int) $statusType,
                        ];

                        if (Schema::hasColumn($tbl, 'updated_at')) {
                            $updatePayload['updated_at'] = now();
                        }

                        $affected = $headerQuery->update($updatePayload);

                        if ($affected === 0) {
                            Log::warning('concept header not updated (no matching row)', [
                                'table'         => $tbl,
                                'rawProjectCode'=> $rawProjectCode,
                                'is_concept'    => $isConcept,
                                'submission_id' => $submissionId,
                                'concept_id'    => $conceptId,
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
                'line'  => $e->getLine(),
                'file'  => $e->getFile(),
            ]);

            return response()->json([
                'status'  => 'error',
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    public function update(Request $request, int $id)
    {
        $data = $this->validatePayload($request);
        $now  = Carbon::now()->toDateTimeString();

        try {
            $row = DB::transaction(function () use ($id, $data, $now) {
                $existing = DB::table('utxvj_pm_submission_statuses')
                    ->where('submission_status_id', $id)
                    ->first();

                if (!$existing) {
                    return null;
                }

                $rawProjectCode = trim((string) ($data['proposal_code'] ?? $data['project_id'] ?? ''));

                $isConcept = Str::startsWith(Str::upper($rawProjectCode), 'CP-');
                $normalizedId = $this->normalizeSubmissionId($rawProjectCode);

                $submissionId = $isConcept ? null : $normalizedId;
                $conceptId    = $isConcept ? $normalizedId : null;

                $statusType = (int) $data['status_type'];
                $isClosed   = (int) ($data['is_closed'] ?? 0);

                if (in_array($statusType, [1, 9], true)) {
                    $dpmis = 45;
                } elseif ($statusType === 53) {
                    $dpmis = 53;
                } elseif ($statusType === 54) {
                    $dpmis = 54;
                } else {
                    $dpmis = $this->mapStatus($statusType, $isClosed);
                }

                $prevQuery = DB::table('utxvj_pm_submission_statuses')
                    ->where('submission_status_id', '!=', $id);

                if ($isConcept) {
                    $prevQuery->where('concept_id', $conceptId)
                        ->where(function ($q) {
                            $q->whereNull('submission_id')
                            ->orWhere('submission_id', 0);
                        });
                } else {
                    $prevQuery->where('submission_id', $submissionId)
                        ->where(function ($q) {
                            $q->whereNull('concept_id')
                            ->orWhere('concept_id', 0);
                        });
                }

                $prevInternalStatusId = $prevQuery
                    ->orderByDesc('date_created')
                    ->orderByDesc('submission_status_id')
                    ->value('status_id');

                $transitionId = null;

                if (in_array($statusType, [1, 9], true)) {
                    $transitionId = 91;
                } elseif ($statusType === 53) {
                    $transitionId = 53;
                } elseif ($statusType === 54) {
                    $transitionId = 54;
                } else {
                    if (!is_null($prevInternalStatusId)) {
                        $transitionId = DB::table('utxvj_z_ajtechs_transitions')
                            ->where('connected_status_id', (int) $prevInternalStatusId)
                            ->where('outgoing_status_id', (int) $dpmis)
                            ->value('transition_id');
                    }
                }

                DB::table('utxvj_pm_submission_statuses')
                    ->where('submission_status_id', $id)
                    ->update([
                        'submission_id'        => $submissionId,
                        'concept_id'           => $conceptId,
                        'agency_status_id'     => (int) $data['status_id'],
                        'agency_status_name'   => (string) $data['status_name'],
                        'agency_status_type'   => (int) $data['status_type'],
                        'remarks'              => (string) ($data['remarks'] ?? ''),
                        'date_created'         => $data['date_created'] ?? $now,
                        'agency_created_by'    => (string) ($data['created_by'] ?? ''),
                        'evaluation_level'     => (int) ($data['evaluation_level'] ?? 0),
                        'is_closed'            => (int) ($data['is_closed'] ?? 0),
                        'status_id'            => (int) $dpmis,
                        'transition_id'        => $transitionId,
                        'date_modified'        => $now,
                    ]);

                /* -----------------------------------------
                * Update utxvj_pm_submissions.current_status
                * ONLY for fullblown submissions
                * ----------------------------------------- */
                if (!$isConcept) {
                    // status_type 12 = Excluded from program
                    if ((int) $statusType === 12) {
                        $programId = DB::table('utxvj_pm_submissions')
                            ->where('submission_id', $submissionId)
                            ->value('program_id');

                        $update = [
                            'date_status_modified' => $data['date_created'] ?? $now,
                            'current_status'       => (int) $statusType,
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
                            Log::error('Statuses.update cron failed', [
                                'error' => $e->getMessage(),
                                'line'  => $e->getLine(),
                                'file'  => $e->getFile(),
                                'id'    => $submissionId,
                            ]);
                        }
                    } else {
                        $blocked = DB::table('utxvj_pm_submissions')
                            ->where('submission_id', $submissionId)
                            ->whereIn('current_status', [15, 50, 28]) // review this list if current_status now stores status_type
                            ->exists();

                        if (!$blocked) {
                            DB::table('utxvj_pm_submissions')
                                ->where('submission_id', $submissionId)
                                ->update([
                                    'date_status_modified' => $data['date_created'] ?? $now,
                                    'current_status'       => (int) $statusType,
                                ]);
                        }
                    }
                }

                /* ---------------------------------------------------------
                * Mirror to concept header table current_status
                * IMPORTANT:
                * concept payload   -> update by concept_id only
                * fullblown payload -> update by submission_id only
                * --------------------------------------------------------- */
                $conceptTables = [
                    'ubvvi_pm_submissions_conceptproposal',
                    'utxvj_pm_submissions_conceptproposal',
                ];

                foreach ($conceptTables as $tbl) {
                    if (Schema::hasTable($tbl) && Schema::hasColumn($tbl, 'current_status')) {
                        $headerQuery = DB::table($tbl);

                        if ($isConcept) {
                            $headerQuery->where('concept_id', $conceptId);
                        } else {
                            $headerQuery->where('submission_id', $submissionId);
                        }

                        $updatePayload = [
                            'current_status' => (int) $statusType,
                        ];

                        if (Schema::hasColumn($tbl, 'updated_at')) {
                            $updatePayload['updated_at'] = now();
                        }

                        $affected = $headerQuery->update($updatePayload);

                        if ($affected === 0) {
                            Log::warning('concept header not updated on status update (no matching row)', [
                                'table'         => $tbl,
                                'rawProjectCode'=> $rawProjectCode,
                                'is_concept'    => $isConcept,
                                'submission_id' => $submissionId,
                                'concept_id'    => $conceptId,
                                'submission_status_id' => $id,
                            ]);
                        }

                        break;
                    }
                }

                return DB::table('utxvj_pm_submission_statuses')
                    ->where('submission_status_id', $id)
                    ->first();
            });
        } catch (Throwable $e) {
            Log::error('Statuses.update failed', [
                'e'  => $e,
                'id' => $id,
            ]);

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
            Log::error('Statuses.destroy failed', [
                'e'            => $e,
                'submissionId' => $submissionId
            ]);

            return response()->json(['message' => 'Failed to delete statuses'], 500);
        }
    }

    /* ----------------- helpers ----------------- */

    private function validatePayload(Request $request): array
    {
        return $request->validate([
            'project_id'       => ['nullable', 'string', 'max:255', 'required_without:proposal_code'],
            'proposal_code'    => ['nullable', 'string', 'max:255', 'required_without:project_id'],
            'status_id'        => ['required', 'integer'],
            'status_name'      => ['required', 'string', 'max:255'],
            'status_type'      => ['required', 'integer', Rule::in([1,2,3,4,5,6,7,8,9,10,11,12,13,14,15,53,54])],
            'remarks'          => ['nullable', 'string'],
            'date_created'     => ['nullable', 'date'],
            'created_by'       => ['nullable', 'string', 'max:255'],
            'evaluation_level' => ['nullable', 'integer'],
            'is_closed'        => ['nullable', 'integer', 'in:0,1'],
        ]);
    }

    private function normalizeSubmissionId(string $projectId): int
    {
        $tmp = explode('-', $projectId);
        return (int) end($tmp);
    }

    private function mapStatus(int $statusType, int $isClosed): int
    {
        return match (true) {
            $statusType === 91                    => 91,
            $statusType === 2 && $isClosed === 0 => 45,
            $statusType === 2 && $isClosed === 1 => 46,
            $statusType === 3                    => 44,
            $statusType === 4                    => 47,
            $statusType === 5                    => 28,
            $statusType === 6                    => 19,
            $statusType === 7                    => 48,
            $statusType === 8                    => 21,
            $statusType === 9                    => 45,
            $statusType === 10                   => 18,
            $statusType === 11                   => 52,
            $statusType === 12                   => 49,
            $statusType === 13                   => 38,
            $statusType === 14                   => 46,
            $statusType === 15                   => 22,
            $statusType === 53                   => 53,
            $statusType === 54                   => 54,
            default                              => 45,
        };
    }
}