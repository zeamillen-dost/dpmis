<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use Inertia\Inertia;

// Existing library models
use App\Models\Libraries\DostPillars;

// RdPlan lookup models (create only if not yet existing)
use App\Models\RdPlan\RdPlanBigTicket;
use App\Models\RdPlan\RdPlanProjectClassification;
use App\Models\RdPlan\RdPlanThematicArea;
use App\Models\RdPlan\RdPlanThematicFocus;
use App\Models\RdPlan\RdPlanSubThematicFocus;
use App\Models\SubmissionData;
use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use App\Models\RdPlan\RdPlanSpecificFocus;
use App\Models\RdPlan\RdPlan;
use Illuminate\Support\Facades\Schema;



class RdPlanController extends Controller
{
    public function index()
    {

        $user = auth()->user();

        // ✅ safest: load roles then pluck from collection
        $roleIds = $user->roles()->pluck('utxvj_pm_roles.role_id') // explicit table
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();

        // ✅ Allowed roles
        $allowed = [1, 3, 15, 16, 17, 18];

        if (empty(array_intersect($roleIds, $allowed))) {
            abort(403);
        }

        // pass to Vue (optional)
        $authRoleId = $roleIds[0] ?? 0;

        // Big Tickets
        $bigTickets = RdPlanBigTicket::query()
            ->orderBy('name')
            ->get(['BigTicketUID', 'name'])
            ->map(fn ($r) => [
                'id'   => (int) $r->BigTicketUID,
                'name' => $r->name,
            ])
            ->values();


        // // Project Classifications
        // $classifications = RdPlanProjectClassification::query()
        //     ->orderBy('classification')
        //     ->get(['id', 'classification'])
        //     ->map(fn ($r) => [
        //         'id'   => $r->id,
        //         'name' => $r->classification,
        //     ])
        //     ->values();

        // ✅ REUSE EXISTING DOST PILLARS MODEL
        $pillars = DostPillars::query()
            ->where('enabled', 1)
            ->orderBy('title')
            ->get(['pillars_id', 'title'])
            ->map(fn ($r) => [
                'id'   => $r->pillars_id,
                'name' => $r->title,
            ])
            ->values();

        // Thematic Areas ✅
        $thematicAreas = RdPlanThematicArea::query()
            ->orderBy('name')
            ->get(['thematic_area_id', 'pillars_id', 'name'])
            ->map(fn ($r) => [
                'thematic_area_id' => (int) $r->thematic_area_id, // ✅ FIX
                'pillars_id'       => (int) $r->pillars_id,
                'name'             => $r->name,
            ])
            ->values();


        // Thematic Focuses ✅
        $thematicFocuses = RdPlanThematicFocus::query()
            ->orderBy('name')
            ->get(['thematic_focus_id', 'thematic_area_id', 'name'])
            ->map(fn ($r) => [
                'thematic_focus_id' => (int) $r->thematic_focus_id, // ✅ FIX
                'thematic_area_id'  => (int) $r->thematic_area_id,
                'name'              => $r->name,
            ])
            ->values();



        // Sub Thematic Focuses ✅ (looks fine already)
        $subThematicFocuses = RdPlanSubThematicFocus::query()
            ->orderBy('name')
            ->get(['id', 'thematic_focus_id', 'name'])
            ->map(fn ($r) => [
                'id'                => (int) $r->id,
                'thematic_focus_id' => (int) $r->thematic_focus_id,
                'name'              => $r->name,
            ])
            ->values();

        // ✅ Specific Focus options (connected to sub thematic focus)
        $specificFocuses = RdPlanSpecificFocus::query()
            ->orderBy('name')
            ->get(['specfic_focus_id', 'id', 'name'])
            ->map(fn ($r) => [
                'specfic_focus_id' => (int) $r->specfic_focus_id, // option id
                'sub_focus_id'     => (int) $r->id,               // FK to rdplan_sub_thematic_focuses.id
                'name'             => (string) $r->name,
            ])
            ->values();



        return Inertia::render('Reports/RdPlan', [
            'authRoleId'         => $authRoleId,
            'authRoleIds'        => $roleIds,

            'bigTickets'         => $bigTickets,
            'pillars'            => $pillars,
            'thematicAreas'      => $thematicAreas,
            'thematicFocuses'    => $thematicFocuses,
            'subThematicFocuses' => $subThematicFocuses,
            'specificFocuses' => $specificFocuses,

        ]);
    }

    public function getProjects(Request $request)
    {
        $search = trim((string) $request->query('search', ''));

        // ❌ statuses to exclude
        $excludedStatuses = [
            11, 15, 19, 21, 23,
            26, 28, 31,
            44, 48, 49, 52, 54,
        ];

        $q = SubmissionData::query()
            ->from('utxvj_pm_submission_data as sd')
            ->join('utxvj_pm_submissions as sb', 'sb.submission_id', '=', 'sd.submission_id')
            ->select([
                'sd.proposal_code as project_code',
                'sd.public_title as title',
            ])
            // ✅ status condition
            ->where('sb.current_status', '>=', 3)
            ->whereNotIn('sb.current_status', $excludedStatuses);

        if ($search !== '') {
            $q->where('sd.public_title', 'like', "%{$search}%");
        }

        return $q
            ->orderBy('sd.public_title')
            ->paginate(10);
    }

    public function exportRdPlanExcel(Request $request)
    {
        $search = trim((string) $request->query('search', ''));
        $hasBigTicket = (int) $request->query('has_big_ticket', 0) === 1;
        $hasPillar    = (int) $request->query('has_pillar', 0) === 1;

        // ✅ template path
        $templatePath = public_path('template/DOST GIA_R&D Plan template.xlsx');
        if (!file_exists($templatePath)) {
            abort(404, 'Template file not found: ' . $templatePath);
        }

        // ✅ Load template
        $spreadsheet = IOFactory::load($templatePath);
        $sheet = $spreadsheet->getSheetByName('RDPlan');

        if (!$sheet) {
            abort(404, 'Sheet "RDPlan" not found in template.');
        }

        /**
         * ✅ Lookups (ID -> Title)
         */
        $pillarMap = DostPillars::query()
            ->get(['pillars_id', 'title'])
            ->mapWithKeys(fn ($r) => [(int) $r->pillars_id => (string) $r->title])
            ->all();

        $bigTicketMap = RdPlanBigTicket::query()
            ->get(['BigTicketUID', 'name'])
            ->mapWithKeys(fn ($r) => [(int) $r->BigTicketUID => (string) $r->name])
            ->all();

        $thematicAreaMap = RdPlanThematicArea::query()
            ->get(['thematic_area_id', 'name'])
            ->mapWithKeys(fn ($r) => [(int) $r->thematic_area_id => (string) $r->name])
            ->all();

        $thematicFocusMap = RdPlanThematicFocus::query()
            ->get(['thematic_focus_id', 'name'])
            ->mapWithKeys(fn ($r) => [(int) $r->thematic_focus_id => (string) $r->name])
            ->all();

        $subThematicFocusMap = RdPlanSubThematicFocus::query()
            ->get(['id', 'name'])
            ->mapWithKeys(fn ($r) => [(int) $r->id => (string) $r->name])
            ->all();

        // ✅ Hardcoded Project Classification labels (same as your dropdown)
        $projectClassificationMap = [
            1 => '1.A. Research and Development',
            2 => '1.B. R&D Results Utilization',
            3 => '1.C. Innovative HRD',
            4 => '1.D. Provision of S&T Services',
        ];

        // ✅ Hardcoded IA Classification labels (same as your dropdown)
        $iaClassificationMap = [
            0 => 'NGAs (Others)',
            1 => 'NGAs (DOST)',
            2 => 'NGAs (DOST CO)',
            3 => 'NGAs (DOST ROs)',
            4 => 'SUCs',
            5 => 'Private HEIs',
            6 => 'Private/CSOs',
        ];

        // ✅ Hardcoded Source labels (same as your dropdown)
        $sourceMap = [
            0 => 'DOST GIA',
            1 => 'DOST GAA',
            2 => 'External Fund',
        ];

        /**
         * ✅ Pull all projects (NOT paginated)
         * NOTE: add/select the fields you store in utxvj_pm_submission_data
         */
        $q = SubmissionData::query()
            ->from('utxvj_pm_submission_data as sd')
            ->join('utxvj_pm_submissions as sb', 'sb.submission_id', '=', 'sd.submission_id')
            ->select([
                'sd.proposal_code as project_code',
                'sd.public_title as title',

                // Your tagging fields (must exist in sd)
                'sd.pillar_id',
                'sd.big_ticket_id',
                'sd.classification_id',
                'sd.thematic_area_id',
                'sd.thematic_focus_id',
                'sd.sub_thematic_focus_id',

                // New user-input fields (must exist in sd)
                'sd.implementing_agency',
                'sd.ia_classification',
                'sd.project_description',
                'sd.budget',
                'sd.source',
                'sd.targets',
            ]);

        if ($search !== '') {
            $q->where('sd.public_title', 'like', "%{$search}%");
        }

        if ($hasBigTicket) {
            $q->whereNotNull('sd.big_ticket_id');
        }

        if ($hasPillar) {
            $q->whereNotNull('sd.pillar_id');
        }

        $rows = $q->orderBy('sd.public_title')->get();

        /**
         * ✅ Write starting at row 2
         */
        $excelRow = 2;
        $no = 1;

        foreach ($rows as $r) {
            $pillarId = $r->pillar_id !== null ? (int) $r->pillar_id : null;
            $bigTicketId = $r->big_ticket_id !== null ? (int) $r->big_ticket_id : null;
            $classId = $r->classification_id !== null ? (int) $r->classification_id : null;

            $areaId = $r->thematic_area_id !== null ? (int) $r->thematic_area_id : null;
            $focusId = $r->thematic_focus_id !== null ? (int) $r->thematic_focus_id : null;
            $subFocusId = $r->sub_thematic_focus_id !== null ? (int) $r->sub_thematic_focus_id : null;

            $iaClassId = $r->ia_classification !== null ? (int) $r->ia_classification : null;
            $sourceId  = $r->source !== null ? (int) $r->source : null;

            // A: No.
            $sheet->setCellValue("A{$excelRow}", $no);

            // B: Council (leave blank unless you have it)
            $sheet->setCellValue("B{$excelRow}", "");

            // C: DOST Pillar
            $sheet->setCellValue("C{$excelRow}", $pillarId !== null ? ($pillarMap[$pillarId] ?? '') : '');

            // D: Big Ticket
            $sheet->setCellValue("D{$excelRow}", $bigTicketId !== null ? ($bigTicketMap[$bigTicketId] ?? '') : '');

            // E: Project Classification
            $sheet->setCellValue("E{$excelRow}", $classId !== null ? ($projectClassificationMap[$classId] ?? '') : '');

            // F: Thematic Area
            $sheet->setCellValue("F{$excelRow}", $areaId !== null ? ($thematicAreaMap[$areaId] ?? '') : '');

            // G: Thematic Focus
            $sheet->setCellValue("G{$excelRow}", $focusId !== null ? ($thematicFocusMap[$focusId] ?? '') : '');

            // H: Sub-Thematic Focus
            $sheet->setCellValue("H{$excelRow}", $subFocusId !== null ? ($subThematicFocusMap[$subFocusId] ?? '') : '');

            // I: Specific Focus (leave blank unless you add this field later)
            $sheet->setCellValue("I{$excelRow}", "");

            // J: Implementing Agency (textarea field)
            $sheet->setCellValue("J{$excelRow}", (string) ($r->implementing_agency ?? ''));

            // K: IA Classification
            $sheet->setCellValue("K{$excelRow}", $iaClassId !== null ? ($iaClassificationMap[$iaClassId] ?? '') : '');

            // L: Title
            $sheet->setCellValue("L{$excelRow}", (string) ($r->title ?? ''));

            // M: Project Description
            $sheet->setCellValue("M{$excelRow}", (string) ($r->project_description ?? ''));

            // N: Budget (numeric)
            $sheet->setCellValue("N{$excelRow}", $r->budget !== null ? (float) $r->budget : null);

            // O: Source
            $sheet->setCellValue("O{$excelRow}", $sourceId !== null ? ($sourceMap[$sourceId] ?? '') : '');

            // P: Innovation Targets
            $sheet->setCellValue("P{$excelRow}", (string) ($r->targets ?? ''));

            $excelRow++;
            $no++;
        }

        /**
         * ✅ Save to temp file and download
         */
        $filename = 'RDPlan_Export_' . now()->format('Ymd_His') . '.xlsx';
        $tempPath = storage_path('app/' . $filename);

        $writer = new Xlsx($spreadsheet);
        $writer->save($tempPath);

        return response()->download($tempPath, $filename)->deleteFileAfterSend(true);
    }

    public function saveProjectClassification(Request $request, $proposalCode)
    {
        $payload = $request->validate([
            'column' => 'required|string',
            'value'  => 'nullable',
        ]);

        $columnMap = [
            'pillar_id'             => 'pillars_id',
            'big_ticket_id'         => 'BigTicketUID',
            'thematic_area_id'      => 'thematic_area_id',
            'thematic_focus_id'     => 'thematic_focus_id',
            'sub_thematic_focus_id' => 'subthematic_focus_id',
            'specific_focus_id'     => 'specific_focus_id',

            'implementing_agency'   => 'implementing_agency',
            'ia_classification'     => 'ia_classification',
            'project_description'   => 'project_description',
            'budget'                => 'budget',
            'source'                => 'fund_source',
            'targets'               => 'targets',
        ];

        if (!isset($columnMap[$payload['column']])) {
            return response()->json(['message' => 'Invalid column'], 422);
        }

        $dbColumn = $columnMap[$payload['column']];

        // ✅ normalize
        $value = $payload['value'];
        if ($value === '') $value = null;

        $numericCols = [
            'pillars_id',
            'BigTicketUID',
            'thematic_area_id',
            'thematic_focus_id',
            'subthematic_focus_id',
            'specific_focus_id',
            'ia_classification',
            'fund_source',
        ];

        if (in_array($dbColumn, $numericCols, true)) {
            $value = $value !== null ? (int) $value : null;
        }

        if ($dbColumn === 'budget') {
            $value = $value !== null ? (float) $value : null;
        }

        // ✅ title from submission_data
        $sd = SubmissionData::query()
            ->from('utxvj_pm_submission_data as sd')
            ->where('sd.proposal_code', $proposalCode)
            ->select(['sd.public_title'])
            ->first();

        $publicTitle = $sd?->public_title ?? '';

        // ✅ find existing row first
        $rd = \App\Models\RdPlan\RdPlan::query()
            ->where('proposal_code', $proposalCode)
            ->first();

        // ✅ if no row, create WITH required fields
        if (!$rd) {
            $createData = [
                'proposal_code' => $proposalCode,
                'public_title'  => $publicTitle,
                'date_created'  => now(),
                'user_id'       => auth()->id(),
            ];

            // ✅ IMPORTANT: if the first save is pillar_id, include pillars_id
            // (because DB requires pillars_id NOT NULL)
            if ($dbColumn === 'pillars_id') {
                $createData['pillars_id'] = $value ?? 0; // or force int
            } else {
                // if first save is not pillar_id, put safe placeholder
                // (ONLY if your schema forces NOT NULL)
                $createData['pillars_id'] = 0;
            }

            $rd = \App\Models\RdPlan\RdPlan::create($createData);
        }

        // ✅ now update actual column
        $rd->{$dbColumn} = $value;
        $rd->save();

        return response()->json([
            'success' => true,
            'proposal_code' => $proposalCode,
            'column' => $payload['column'],
            'db_column' => $dbColumn,
            'value' => $value,
        ]);
    }

    public function save(Request $request)
    {
        $data = $request->validate([
            'proposal_code' => 'required|string',
            'public_title'  => 'required|string',

            'pillars_id'    => 'required|integer',
            'BigTicketUID'  => 'nullable|integer',

            'classification_id'     => 'nullable|integer',
            'thematic_area_id'      => 'nullable|integer',
            'thematic_focus_id'     => 'nullable|integer',
            'subthematic_focus_id'  => 'nullable|integer',
            'specific_focus_id'     => 'nullable|integer',

            'implementing_agency'   => 'nullable|string',
            'ia_classification'     => 'nullable|integer',
            'project_description'   => 'nullable|string',
            'budget'                => 'nullable|numeric',
            'fund_source'           => 'nullable|integer',
            'targets'               => 'nullable|string',
        ]);

        RdPlan::updateOrCreate(
            ['proposal_code' => $data['proposal_code']],
            array_merge($data, [
                'user_id' => auth()->id(),
                'date_created' => now(),
            ])
        );

        return response()->json(['success' => true]);
    }




}
