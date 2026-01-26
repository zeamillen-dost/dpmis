<?php

namespace App\Http\Controllers;

use App\Models\SubmissionCsf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx as Reader;

use App\Exports\CsfExport;

class CSFController extends Controller
{
    /**
     * Return CSF feedback questions from the database
     */
    public function getQuestions()
    {
        $questions = DB::table('utxvj_pm_submission_csf_questions')
            ->where('important', 1)
            ->orderBy('csfq_id')
            ->get(['csfq_id as id', 'question', 'comments']);

        return response()->json($questions);
    }

    /**
     * Save CSF feedback response
     */
    public function submit(Request $request)
    {
        $userId = $request->input('user_id') ?? ($request->input('user')['user_id'] ?? null);

        if (!$userId) {
            return response()->json(['error' => 'User ID is required'], 422);
        }

        // Validate base fields
        $request->validate([
            'concept_id'    => 'nullable|integer|exists:utxvj_pm_submissions_conceptproposal,concept_id',
            'submission_id' => 'nullable|integer|exists:utxvj_pm_submissions,submission_id',
            'feedback'      => 'required|array',
        ]);

        $conceptId = $request->input('concept_id');
        $submissionId = $request->input('submission_id');

        // ❗ Ensure at least one is provided
        if (!$conceptId && !$submissionId) {
            return response()->json([
                'error' => 'Either concept_id or submission_id is required.'
            ], 422);
        }

        // --- Build Feedback JSON ---
        $feedbackData = [];
        foreach ($request->input('feedback') as $index => $item) {
            $qNum = $index + 1;
            $feedbackData["csf_q{$qNum}"] = (string) ($item['response'] ?? '');
            $feedbackData["csfq_comments{$qNum}"] = (string) ($item['comment'] ?? '');
        }

        $feedbackData['csf_age']      = (string) ($request->input('user.age') ?? '');
        $feedbackData['csf_q10']      = (string) ($request->input('discovery') ?? '');
        $feedbackData['csf_q11']      = (string) ($request->input('suggestion') ?? '');
        $feedbackData['csfagreement'] = $request->input('csfagreement') === 'on' ? 'on' : '';

        DB::table('utxvj_pm_submission_csf')->insert([
            'concept_id'     => $conceptId ?: null,
            'submission_id'  => $submissionId ?: 0,
            'csfqset_id'     => 1,
            'feedback'       => json_encode($feedbackData),
            'user_id'        => $userId,
            'date_submitted' => now(),
            'created_at'     => now(),
            'updated_at'     => now(),
        ]);

        return response()->json(['message' => 'CSF submitted successfully.']);
    }





    /**
     * Optional: get CSF configuration (title, subtitle, notes, etc.)
     */
    public function getCsfHeader()
    {
        $config = DB::table('utxvj_pm_submission_csfqset_data')
            ->where('csfqset_id', 1)
            ->first();

        return response()->json($config);
    }

private function exportAll(Request $request)
{
    $dateStart = $request->query('date_start');
    $dateEnd = $request->query('date_end');
    $type = $request->query('type'); // "all" or "quarterly"

    $filePath = public_path('template/Client Satisfaction Feedback (CSF) Report-All.xlsx');

    $reader = new Reader();
    $spreadsheet = $reader->load($filePath);

    // Set correct active sheet
    $spreadsheet->setActiveSheetIndexByName('CSF');
    $sheet = $spreadsheet->getActiveSheet();

    // Fetch feedback data
    $feedbacks = SubmissionCsf::with('user.userData', 'user.userData.institution')
        ->whereBetween('date_submitted', [$dateStart, $dateEnd])
        ->get();

    $rows = [];
    $i = 1;

    foreach ($feedbacks as $f) {
        $fb = json_decode($f->feedback, true);

        // Normalize csf_q1 in case it's an array
        if (isset($fb['csf_q1']) && is_array($fb['csf_q1'])) {
            $fb['csf_q1'] = implode(',', $fb['csf_q1']);
        }

        // Log for debugging
        \Log::info('📌 Exporting CSF Feedback', [
            'user_id' => $f->user->id ?? null,
            'name' => $f->user->name ?? null,
            'gender' => $f->user->userData->gender ?? null,
            'institution' => $f->user->userData->institution ?? null,
            'feedback_json' => $fb,
        ]);

        // Gender
        $gender = $f->user->userData->gender ?? null;
        $genderText = $gender === 0 ? 'Female' : ($gender === 1 ? 'Male' : 'N/A');

        // Institution Title (safe)
        $institutionTitle = is_object($f->user->userData->institution) && isset($f->user->userData->institution->title)
            ? $f->user->userData->institution->title
            : '';

        // Build export row
        $rows[] = [
            $i++,
            $f->user->name ?? '',
            $genderText,
            $fb['csf_age'] ?? '',
            $institutionTitle,
            $fb['csf_q1'] ?? '', $fb['csfq_comments1'] ?? '',
            $fb['csf_q2'] ?? '', $fb['csfq_comments2'] ?? '',
            $fb['csf_q3'] ?? '', $fb['csfq_comments3'] ?? '',
            $fb['csf_q4'] ?? '', $fb['csfq_comments4'] ?? '',
            $fb['csf_q5'] ?? '', $fb['csfq_comments5'] ?? '',
            $fb['csf_q6'] ?? '', $fb['csfq_comments6'] ?? '',
            $fb['csf_q7'] ?? '', $fb['csfq_comments7'] ?? '',
            $fb['csf_q8'] ?? '', $fb['csfq_comments8'] ?? '',
            $fb['csf_q9'] ?? '', $fb['csfq_comments9'] ?? '',
            $f->submission_id ?? '',
            $fb['public_title'] ?? '',
            $f->date_submitted,
        ];
    }

    // No data case
    if (empty($rows)) {
        return response()->json(['message' => 'No data found for the selected date range.'], 404);
    }

    // Write to Excel
    $sheet->fromArray($rows, null, 'A7');

    $writer = new Xlsx($spreadsheet);
    $filename = $type === 'quarterly'
        ? 'Client Satisfaction Feedback (CSF) Report-Quarterly.xlsx'
        : 'Client Satisfaction Feedback (CSF) Report-All.xlsx';

    ob_end_clean();
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header("Content-Disposition: attachment;filename=\"$filename\"");
    header('Cache-Control: max-age=0');
    $writer->save('php://output');
    exit;
}


   private function exportQuarterly(Request $request)
    {
        $dateStart = $request->query('date_start');
        $dateEnd = $request->query('date_end');

        $filePath = public_path('template/Client Satisfaction Feedback (CSF) Report-Quarterly.xlsx');
        $reader = new Reader();
        $spreadsheet = $reader->load($filePath);
        $sheet = $spreadsheet->getSheetByName('CSF Quarterly Report');

        $feedbacks = SubmissionCsf::with('user.userData')
            ->whereBetween('date_submitted', [$dateStart, $dateEnd])
            ->get();

        if ($feedbacks->isEmpty()) {
            return response()->json(['message' => 'No data found for the selected date range.'], 404);
        }

        // === AGE & SEX direct increment logic ===

        $ageCellMap = [
            '21 and under' => 11,
            '22 to 34'     => 12,
            '35 to 44'     => 13,
            '45 to 54'     => 14,
            '55 to 64'     => 15,
            'Above 65'     => 16,
            'No Response'  => 17,
        ];

        $sexCellMap = [
            'Female' => 25,
            'Male' => 26,
            'No Response' => 27,
        ];

        // Clear all age/sex counts in Excel first
        foreach ($ageCellMap as $row) {
            $sheet->setCellValue("H$row", 0);
        }
        foreach ($sexCellMap as $row) {
            $sheet->setCellValue("H$row", 0);
        }

        foreach ($feedbacks as $f) {
            // AGE → determine age bracket
            $age = (int) $f->age;
            $ageLabel = 'No Response';
            if ($age > 0 && $age <= 21) $ageLabel = '21 and under';
            elseif ($age >= 22 && $age <= 34) $ageLabel = '22 to 34';
            elseif ($age >= 35 && $age <= 44) $ageLabel = '35 to 44';
            elseif ($age >= 45 && $age <= 54) $ageLabel = '45 to 54';
            elseif ($age >= 55 && $age <= 64) $ageLabel = '55 to 64';
            elseif ($age >= 65) $ageLabel = 'Above 65';

            $ageRow = $ageCellMap[$ageLabel];
            $currentAgeCount = (int) $sheet->getCell("H$ageRow")->getValue();
            $sheet->setCellValue("H$ageRow", $currentAgeCount + 1);

            // SEX → determine gender
            $genderLabel = 'No Response';
            if ($f->gender === 0) $genderLabel = 'Male';
            elseif ($f->gender === 1) $genderLabel = 'Female';

            $sexRow = $sexCellMap[$genderLabel];
            $currentSexCount = (int) $sheet->getCell("H$sexRow")->getValue();
            $sheet->setCellValue("H$sexRow", $currentSexCount + 1);
        }

        // === Ratings Map ===
        $ratingMap = [
            'Responsiveness to queries/concerns'       => [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0],
            'Quality of transaction of product/service'=> [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0],
        ];

        foreach ($feedbacks as $f) {
            $fb = json_decode($f->feedback, true);

            if (isset($fb['csf_q1']) && is_array($fb['csf_q1'])) {
                $fb['csf_q1'] = implode(',', $fb['csf_q1']);
            }

            $q1 = (int) ($fb['csf_q1'] ?? 0);
            $q2 = (int) ($fb['csf_q2'] ?? 0);

            if (isset($ratingMap['Responsiveness to queries/concerns'][$q1])) {
                $ratingMap['Responsiveness to queries/concerns'][$q1]++;
            }

            if (isset($ratingMap['Quality of transaction of product/service'][$q2])) {
                $ratingMap['Quality of transaction of product/service'][$q2]++;
            }
        }

        // === Place Rating Counts in Excel ===
        $sheet->setCellValue('G48', $ratingMap['Responsiveness to queries/concerns'][5]);
        $sheet->setCellValue('G49', $ratingMap['Responsiveness to queries/concerns'][4]);
        $sheet->setCellValue('G50', $ratingMap['Responsiveness to queries/concerns'][3]);
        $sheet->setCellValue('G51', $ratingMap['Responsiveness to queries/concerns'][2]);
        $sheet->setCellValue('G52', $ratingMap['Responsiveness to queries/concerns'][1]);

        $sheet->setCellValue('G59', $ratingMap['Quality of transaction of product/service'][5]);
        $sheet->setCellValue('G60', $ratingMap['Quality of transaction of product/service'][4]);
        $sheet->setCellValue('G61', $ratingMap['Quality of transaction of product/service'][3]);
        $sheet->setCellValue('G62', $ratingMap['Quality of transaction of product/service'][2]);
        $sheet->setCellValue('G63', $ratingMap['Quality of transaction of product/service'][1]);

        $totalResponsesQ1 = array_sum($ratingMap['Responsiveness to queries/concerns']);
        $totalPointsQ1 = $ratingMap['Responsiveness to queries/concerns'][5] * 5 +
                        $ratingMap['Responsiveness to queries/concerns'][4] * 4 +
                        $ratingMap['Responsiveness to queries/concerns'][3] * 3 +
                        $ratingMap['Responsiveness to queries/concerns'][2] * 2 +
                        $ratingMap['Responsiveness to queries/concerns'][1] * 1;

        $averageQ1 = $totalResponsesQ1 > 0 ? round($totalPointsQ1 / $totalResponsesQ1, 2) : '-';
        $sheet->setCellValue('G54', $averageQ1);

        // === Export XLSX ===
        $writer = new Xlsx($spreadsheet);
        $filename = 'Client Satisfaction Feedback (CSF) Report-Quarterly.xlsx';

        ob_end_clean();
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header("Content-Disposition: attachment;filename=\"$filename\"");
        header('Cache-Control: max-age=0');
        $writer->save('php://output');
        exit;
    }



    public function export(Request $request)
    {
        if ($request->type === 'quarterly') {
            return $this->exportQuarterly($request);
        } else {
            return $this->exportAll($request);
        }
    }


        public function search(Request $request)
    {
        $dateStart = $request->query('date_start');
        $dateEnd   = $request->query('date_end');

        $questionLabels = [
            'csf_q1'  => 'Responsiveness to queries/concerns',
            'csf_q2'  => 'Quality of transaction of product/service',
            'csf_q3'  => 'Accessibility of products/services',
            'csf_q4'  => 'Clarity of processes',
            'csf_q5'  => 'Cost of product/services',
            'csf_q6'  => 'Fairness and Trustworthiness of the delivery of transactions',
            'csf_q7'  => 'Knowledge or capability in delivering product/service',
            'csf_q8'  => 'Timeliness on the completion of transaction',
            'csf_q9'  => 'Overall rating',
            'csf_q10' => 'How did you learn about our service?',
            'csf_q11' => 'Suggestions',
        ];

        $ratingMap = [
            '5' => 'Very satisfactory',
            '4' => 'Satisfactory',
            '3' => 'Neutral',
            '2' => 'Unsatisfactory',
            '1' => 'Very unsatisfactory',
        ];


        $results = DB::table('utxvj_pm_submission_csf as c')
            ->join('users as u', 'u.id', '=', 'c.user_id')
            ->leftJoin('utxvj_pm_user_data as ud', 'ud.user_id', '=', 'u.id')
            ->leftJoin('utxvj_pm_agencies as ag', 'ag.agency_id', '=', 'ud.institution_id')
            ->whereBetween('c.date_submitted', [$dateStart, $dateEnd])
            ->orderBy('c.date_submitted', 'desc')
            ->get([
                'c.csf_id',
                'c.feedback',
                'c.date_submitted',
                'u.name',
                'u.email',
                'ud.gender',
                'ag.title as affiliation',
                DB::raw("JSON_UNQUOTE(JSON_EXTRACT(c.feedback, '$.csf_age')) as age")
            ]);

        $results->transform(function ($item) use ($questionLabels, $ratingMap) {
            $fb = json_decode($item->feedback, true);
            $pretty = [];

            foreach ($questionLabels as $key => $label) {
                if (isset($fb[$key]) && $fb[$key] !== '') {
                    $val = is_array($fb[$key]) ? implode(', ', $fb[$key]) : $fb[$key];

                    // If it's a rating (1–5), map it
                    if (in_array($key, ['csf_q1','csf_q2','csf_q3','csf_q4','csf_q5','csf_q6','csf_q7','csf_q8','csf_q9'])) {
                        $val = $ratingMap[$val] ?? $val;
                    }

                    $pretty[$label] = $val;
                }
            }

            $item->feedback_parsed = $pretty;
            unset($item->feedback); // optional
            return $item;
        });


        return response()->json($results);
    }

public function me()
{
    $u = auth()->user();
    if (!$u) {
        return response()->json(['ok' => false], 401);
    }

    $ud = \DB::table('utxvj_pm_user_data as ud')
        ->leftJoin('utxvj_pm_agencies as a', 'a.agency_id', '=', 'ud.institution_id')
        ->where('ud.user_id', $u->id)
        ->select(
            'ud.user_id',
            'ud.gender',
            'ud.institution_id',
            'ud.institution_other',
            'a.title as institution_title'
        )
        ->first();

    return response()->json([
        'ok' => true,
        'user_id' => $u->id,
        'name' => $u->name,
        'gender' => $ud->gender ?? null,

        // ✅ This is the important part
        'organization' => $ud->institution_title
            ?? $ud->institution_other
            ?? '',
    ]);
}






}
