<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class ProjectManagerController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | PROJECT MANAGER
    |--------------------------------------------------------------------------
    */

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'title' => ['nullable', 'string', 'max:255'],
            'first_name' => ['required', 'string', 'max:255'],
            'middle_name' => ['nullable', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'suffix_name' => ['nullable', 'string', 'max:255'],
            'sex' => ['nullable', 'string', 'max:50'],
            'landline' => ['nullable', 'string', 'max:100'],
            'mobile' => ['nullable', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255'],
            'expertise' => ['nullable', 'string'],
            'institution_id' => ['nullable'],
            'designation' => ['nullable', 'string', 'max:255'],
            'employment_status' => ['nullable', 'string', 'max:255'],
            'area_assignment_ids' => ['nullable', 'string'],
            'image' => ['nullable', 'string'],
            'pm_educations' => ['nullable', 'array'],
            'pm_educations.*.level' => ['nullable', 'string', 'max:255'],
            'pm_educations.*.school' => ['nullable', 'string', 'max:255'],
            'pm_educations.*.degree' => ['nullable', 'string', 'max:255'],
            'pm_educations.*.year_graduated' => ['nullable', 'string', 'max:50'],
            'pm_educations.*.awards' => ['nullable', 'string'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'message' => 'Validation failed.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $data = $validator->validated();

        if (!$this->checkPM($data)) {
            return response()->json([
                'status' => false,
                'message' => 'Project manager already exists.',
            ], 422);
        }

        DB::beginTransaction();

        try {
            $pmId = DB::table('utxvj_pm_project_managers')->insertGetId([
                'title' => $data['title'] ?? null,
                'first_name' => $data['first_name'],
                'middle_name' => $data['middle_name'] ?? null,
                'last_name' => $data['last_name'],
                'suffix_name' => $data['suffix_name'] ?? null,
                'sex' => $data['sex'] ?? null,
                'landline' => $data['landline'] ?? null,
                'mobile' => $data['mobile'] ?? null,
                'email' => $data['email'],
                'expertise' => $data['expertise'] ?? null,
                'institution_id' => $data['institution_id'] ?? null,
                'designation' => $data['designation'] ?? null,
                'employment_status' => $data['employment_status'] ?? null,
                'area_assignment_ids' => $data['area_assignment_ids'] ?? null,
                'image' => $data['image'] ?? null,
            ], 'pm_id');

            if (!empty($data['pm_educations']) && is_array($data['pm_educations'])) {
                $this->saveEducationalBackground($data['pm_educations'], $pmId);
            }

            DB::commit();

            return response()->json([
                'status' => true,
                'message' => 'Project manager saved successfully.',
                'data' => $this->fetchProjectManager($pmId),
            ], 201);
        } catch (\Throwable $e) {
            DB::rollBack();

            return response()->json([
                'status' => false,
                'message' => 'Failed to save project manager.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function show($id)
    {
        $pm = $this->fetchProjectManager($id);

        if (!$pm) {
            return response()->json([
                'status' => false,
                'message' => 'Project manager not found.',
            ], 404);
        }

        return response()->json([
            'status' => true,
            'data' => $pm,
        ]);
    }

    public function update(Request $request, $id)
    {
        $pmId = (int) $id;

        if (!$this->projectManagerExists($pmId)) {
            return response()->json([
                'status' => false,
                'message' => 'Project manager not found.',
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'title' => ['nullable', 'string', 'max:255'],
            'first_name' => ['required', 'string', 'max:255'],
            'middle_name' => ['nullable', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'suffix_name' => ['nullable', 'string', 'max:255'],
            'sex' => ['nullable', 'string', 'max:50'],
            'landline' => ['nullable', 'string', 'max:100'],
            'mobile' => ['nullable', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255'],
            'expertise' => ['nullable', 'string'],
            'institution_id' => ['nullable'],
            'designation' => ['nullable', 'string', 'max:255'],
            'employment_status' => ['nullable', 'string', 'max:255'],
            'area_assignment_ids' => ['nullable', 'string'],
            'image' => ['nullable', 'string'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'message' => 'Validation failed.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $data = $validator->validated();
        $data['pm_id'] = $pmId;

        if (!$this->checkPM($data)) {
            return response()->json([
                'status' => false,
                'message' => 'Project manager not found or update check failed.',
            ], 422);
        }

        DB::table('utxvj_pm_project_managers')
            ->where('pm_id', $pmId)
            ->update([
                'title' => $data['title'] ?? null,
                'first_name' => $data['first_name'],
                'middle_name' => $data['middle_name'] ?? null,
                'last_name' => $data['last_name'],
                'suffix_name' => $data['suffix_name'] ?? null,
                'sex' => $data['sex'] ?? null,
                'landline' => $data['landline'] ?? null,
                'mobile' => $data['mobile'] ?? null,
                'email' => $data['email'],
                'expertise' => $data['expertise'] ?? null,
                'institution_id' => $data['institution_id'] ?? null,
                'designation' => $data['designation'] ?? null,
                'employment_status' => $data['employment_status'] ?? null,
                'area_assignment_ids' => $data['area_assignment_ids'] ?? null,
                'image' => $data['image'] ?? null,
            ]);

        return response()->json([
            'status' => true,
            'message' => 'Project manager updated successfully.',
            'data' => $this->fetchProjectManager($pmId),
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | EDUCATION
    |--------------------------------------------------------------------------
    */

    public function storeEducation(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'pm_id' => ['required', 'integer'],
            'level' => ['nullable', 'string', 'max:255'],
            'school' => ['nullable', 'string', 'max:255'],
            'degree' => ['nullable', 'string', 'max:255'],
            'year_graduated' => ['nullable', 'string', 'max:50'],
            'awards' => ['nullable', 'string'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'message' => 'Validation failed.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $data = $validator->validated();

        if (!$this->projectManagerExists($data['pm_id'])) {
            return response()->json([
                'status' => false,
                'message' => 'Project manager not found.',
            ], 422);
        }

        $pmEduId = DB::table('utxvj_pm_project_managers_educations')->insertGetId([
            'pm_id' => $data['pm_id'],
            'level' => $data['level'] ?? null,
            'school' => $data['school'] ?? null,
            'degree' => $data['degree'] ?? null,
            'year_graduated' => $data['year_graduated'] ?? null,
            'awards' => $data['awards'] ?? null,
        ], 'pm_edu_id');

        return response()->json([
            'status' => true,
            'message' => 'Educational background saved successfully.',
            'data' => $this->fetchEducation($pmEduId),
        ], 201);
    }

    public function showEducation($id)
    {
        $education = $this->fetchEducation($id);

        if (!$education) {
            return response()->json([
                'status' => false,
                'message' => 'Educational background not found.',
            ], 404);
        }

        return response()->json([
            'status' => true,
            'data' => $education,
        ]);
    }

    public function updateEducation(Request $request, $id)
    {
        $pmEduId = (int) $id;

        if (!$this->educationExists($pmEduId)) {
            return response()->json([
                'status' => false,
                'message' => 'Educational background not found.',
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'pm_id' => ['required', 'integer'],
            'level' => ['nullable', 'string', 'max:255'],
            'school' => ['nullable', 'string', 'max:255'],
            'degree' => ['nullable', 'string', 'max:255'],
            'year_graduated' => ['nullable', 'string', 'max:50'],
            'awards' => ['nullable', 'string'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'message' => 'Validation failed.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $data = $validator->validated();

        if (!$this->projectManagerExists($data['pm_id'])) {
            return response()->json([
                'status' => false,
                'message' => 'Project manager not found.',
            ], 422);
        }

        DB::table('utxvj_pm_project_managers_educations')
            ->where('pm_edu_id', $pmEduId)
            ->update([
                'pm_id' => $data['pm_id'],
                'level' => $data['level'] ?? null,
                'school' => $data['school'] ?? null,
                'degree' => $data['degree'] ?? null,
                'year_graduated' => $data['year_graduated'] ?? null,
                'awards' => $data['awards'] ?? null,
            ]);

        return response()->json([
            'status' => true,
            'message' => 'Educational background updated successfully.',
            'data' => $this->fetchEducation($pmEduId),
        ]);
    }

    public function destroyEducation($id)
    {
        $pmEduId = (int) $id;

        if (!$this->educationExists($pmEduId)) {
            return response()->json([
                'status' => false,
                'message' => 'Educational background not found.',
            ], 404);
        }

        DB::table('utxvj_pm_project_managers_educations')
            ->where('pm_edu_id', $pmEduId)
            ->delete();

        return response()->json([
            'status' => true,
            'message' => 'Educational background deleted successfully.',
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | ASSIGNMENT
    |--------------------------------------------------------------------------
    */

    public function assignProjectManager(Request $request, $project_id)
    {
        $validator = Validator::make($request->all(), [
            'pm_id' => ['required', 'integer'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'message' => 'Validation failed.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $data = $validator->validated();
        $normalizedProjectId = $this->normalizeProjectId($project_id);

        if (!$this->projectManagerExists($data['pm_id'])) {
            return response()->json([
                'status' => false,
                'message' => 'Project manager not found.',
            ], 422);
        }

        if (!$this->projectExists($normalizedProjectId)) {
            return response()->json([
                'status' => false,
                'message' => 'Project not found.',
            ], 422);
        }

        DB::beginTransaction();

        try {
            DB::table('utxvj_pm_submissions')
                ->where('submission_id', $normalizedProjectId)
                ->update([
                    'pm_id' => $data['pm_id'],
                ]);

            $this->addPMLookup($data['pm_id'], $normalizedProjectId);

            DB::commit();

            return response()->json([
                'status' => true,
                'message' => 'Project manager assigned successfully.',
                'data' => $this->fetchAssignment($normalizedProjectId),
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();

            return response()->json([
                'status' => false,
                'message' => 'Failed to assign project manager.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function showAssignment($project_id)
    {
        $normalizedProjectId = $this->normalizeProjectId($project_id);
        $assignment = $this->fetchAssignment($normalizedProjectId);

        if (!$assignment) {
            return response()->json([
                'status' => false,
                'message' => 'Assignment not found.',
            ], 404);
        }

        return response()->json([
            'status' => true,
            'data' => $assignment,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | HELPERS
    |--------------------------------------------------------------------------
    */

    protected function saveEducationalBackground(array $educations, int $pmId): void
    {
        foreach ($educations as $value) {
            DB::table('utxvj_pm_project_managers_educations')->insert([
                'pm_id' => $pmId,
                'level' => $value['level'] ?? null,
                'school' => $value['school'] ?? null,
                'degree' => $value['degree'] ?? null,
                'year_graduated' => $value['year_graduated'] ?? null,
                'awards' => $value['awards'] ?? null,
            ]);
        }
    }

    protected function getEducationalBackground(int $pmId)
    {
        return DB::table('utxvj_pm_project_managers_educations')
            ->where('pm_id', $pmId)
            ->get();
    }

    protected function checkPM(array $data): bool
    {
        if (isset($data['pm_id'])) {
            return DB::table('utxvj_pm_project_managers')
                ->where('pm_id', $data['pm_id'])
                ->exists();
        }

        $exists = DB::table('utxvj_pm_project_managers')
            ->where('first_name', $data['first_name'])
            ->where('last_name', $data['last_name'])
            ->where('middle_name', $data['middle_name'] ?? null)
            ->where('email', $data['email'])
            ->exists();

        return !$exists;
    }

    protected function projectManagerExists(int $pmId): bool
    {
        return DB::table('utxvj_pm_project_managers')
            ->where('pm_id', $pmId)
            ->exists();
    }

    protected function educationExists(int $pmEduId): bool
    {
        return DB::table('utxvj_pm_project_managers_educations')
            ->where('pm_edu_id', $pmEduId)
            ->exists();
    }

    protected function projectExists(int $projectId): bool
    {
        return DB::table('utxvj_pm_submissions')
            ->where('submission_id', $projectId)
            ->exists();
    }

    protected function fetchProjectManager(int $id)
    {
        $pm = DB::table('utxvj_pm_project_managers')
            ->where('pm_id', $id)
            ->first();

        if (!$pm) {
            return false;
        }

        $pm->pm_educations = $this->getEducationalBackground($id);

        return $pm;
    }

    protected function fetchEducation(int $id)
    {
        return DB::table('utxvj_pm_project_managers_educations')
            ->where('pm_edu_id', $id)
            ->first();
    }

    protected function addPMLookup(int $pmId, int $projectId): void
    {
        $records = DB::table('utxvj_pm_submission_project_managers')
            ->where('submission_id', $projectId)
            ->orderBy('spm_id')
            ->get();

        $lastPm = $records->last();

        if (!$lastPm || (int) $lastPm->pm_id !== (int) $pmId) {
            DB::table('utxvj_pm_submission_project_managers')->insert([
                'pm_id' => $pmId,
                'submission_id' => $projectId,
            ]);
        }
    }

    protected function fetchAssignment(int $projectId)
    {
        return DB::table('utxvj_pm_submissions as s')
            ->leftJoin('utxvj_pm_submission_data as d', 's.submission_id', '=', 'd.submission_id')
            ->leftJoin('utxvj_pm_project_managers as p', 's.pm_id', '=', 'p.pm_id')
            ->where('s.submission_id', $projectId)
            ->selectRaw("
                d.proposal_code as project_id,
                d.public_title,
                s.pm_id,
                CONCAT(
                    COALESCE(p.first_name, ''), ' ',
                    COALESCE(p.middle_name, ''), ' ',
                    COALESCE(p.last_name, '')
                ) as project_manager
            ")
            ->first();
    }

    protected function normalizeProjectId($projectId): int
    {
        if (is_numeric($projectId)) {
            return (int) $projectId;
        }

        $parts = explode('-', (string) $projectId);
        return (int) end($parts);
    }
}