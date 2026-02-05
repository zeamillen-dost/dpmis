<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\Submissions;
use App\Models\UserData;
use App\Models\Agencies;

// ✅ add these models (same ones you use in ProgressReportController)
use App\Models\FtmProgressAccomplishment;
use App\Models\FtmProgressOutput;
use App\Models\FtmProgressCps;

class WorkplanReportController extends Controller
{
    public function show($submissionId)
    {
        $submissionId = (int) $submissionId;

        // ✅ Get latest progress row (same as ProgressReportController)
        $progress = DB::table('utxvj_pm_ftm_progress')
            ->where('submission_id', $submissionId)
            ->where('is_deleted', 0)
            ->orderByDesc('progress_id')
            ->first();

        if (!$progress) {
            return response()->json([
                'ok' => false,
                'message' => 'No progress record found for this submission.',
            ], 404);
        }

        $progressId = (int) $progress->progress_id;
        $yearCount  = max(1, (int) ($progress->projectYear ?? 1));

        // ✅ Load submission + submissionData + implementing agency + user
        $submission = Submissions::with([
            'submissionData.mainImplementingAgency',
            'user',
        ])->where('submission_id', $submissionId)->first();

        if (!$submission) {
            return response()->json([
                'ok' => false,
                'message' => 'Submission not found.',
            ], 404);
        }

        $sd = optional($submission)->submissionData;

        // ✅ header fields (Form 5)
        $programTitle = $sd->program_title ?? 'N/A';
        $projectTitle = $sd->public_title ?? '';
        $startDate    = (string) ($sd->target_start_date ?? '');
        $endDate      = (string) ($sd->target_completion_date ?? '');

        // ✅ duration months (same logic you used)
        $durationMonths = '';
        if ($startDate && $endDate) {
            try {
                $s = new \DateTime(explode(' ', $startDate)[0]);
                $e = new \DateTime(explode(' ', $endDate)[0]);
                $diff = $s->diff($e);

                $months = ($diff->y * 12) + $diff->m;
                if ((int) $e->format('d') < (int) $s->format('d')) $months -= 1;
                if ($months < 0) $months = 0;

                $durationMonths = (string) $months;
            } catch (\Throwable $ex) {
                $durationMonths = '';
            }
        }

        // ✅ user_data (for footer project_leader_name)
        $ud = null;
        if ($submission && $submission->user_id) {
            $ud = UserData::with(['title'])->where('user_id', $submission->user_id)->first();
        }

        $leaderName = trim(collect([
            optional($ud?->title)->title,
            $ud?->first_name,
            $ud?->middle_name,
            $ud?->last_name,
            $ud?->suffix_name,
        ])->filter()->implode(' '));

        /**
         * ✅ ACCOMPLISHMENTS (same as your ProgressReportController)
         */
        $acc = FtmProgressAccomplishment::where('is_deleted', 0)
            ->where('is_active', 1)
            ->where(function ($q) use ($progressId, $submissionId) {
                $q->where('progress_id', $progressId)
                  ->orWhere('progress_id', $submissionId);
            })
            ->orderBy('accomplishment_id')
            ->get();

        $accomplishments = $acc->map(function ($r) use ($yearCount) {
            return [
                'objective' => $r->objective ?? '',
                'objective_weight' => '',
                'activities' => $r->target ?? '',
                'target' => array_merge(
                    ['text' => $r->target ?? ''],
                    $this->buildEmptyYearMap($yearCount, '')
                ),
                'actual' => array_merge(
                    ['text' => $r->actual ?? ''],
                    $this->buildYearMap($yearCount, $r->periodPA ?? '')
                ),
                'weighted_actual' => $this->buildEmptyYearMap($yearCount, ''),
                'cumulative_percent' => (string) ($r->cumulativePA ?? ''),
            ];
        })->values()->all();

        /**
         * ✅ EXPECTED OUTPUTS (6Ps) (same as ProgressReportController)
         */
        $outs = FtmProgressOutput::where('is_deleted', 0)
            ->where('is_active', 1)
            ->where(function ($q) use ($progressId, $submissionId) {
                $q->where('progress_id', $progressId)
                  ->orWhere('progress_id', $submissionId);
            })
            ->orderBy('output_id')
            ->get();

        $labelMap = [
            'publications'    => 'Publications',
            'patents'         => 'Patents/IP',
            'products'        => 'Products',
            'peopleServices'  => 'People Services',
            'partnership'     => 'Places and Partnerships',
            'policy'          => 'Policy',
        ];

        $expectedOutputs = collect($labelMap)->map(function ($label, $key) use ($outs, $yearCount) {
            $row = $outs->firstWhere('expected', $key);

            return [
                'label' => $label,
                'yearly_targets' => $this->buildYearMap($yearCount, $row->periodPA ?? ''),
                'actual' => $this->buildExpectedActualMap($yearCount, $row),
            ];
        })->values()->all();

        /**
         * ✅ FOOTER (Problems/Solutions + project_leader_name)
         */
        $cps = FtmProgressCps::where('is_deleted', 0)
            ->where('is_active', 1)
            ->where(function ($q) use ($progressId, $submissionId) {
                $q->where('progress_id', $progressId)
                  ->orWhere('progress_id', $submissionId);
            })
            ->orderBy('cps_id')
            ->get();

        $problems  = $cps->firstWhere('cpsType', 2)->cpsText ?? '';
        $solutions = $cps->firstWhere('cpsType', 3)->cpsText ?? '';

        return response()->json([
            'ok' => true,
            'report' => [
                'header' => [
                    'program_title'    => $programTitle,
                    'project_title'    => $projectTitle,
                    'duration_months'  => $durationMonths,
                    'start_date'       => $startDate,
                    'end_date'         => $endDate,
                ],

                // ✅ for your Workplan page you can reuse these too
                'accomplishments'   => $accomplishments,
                'expected_outputs'  => $expectedOutputs,
                'footer' => [
                    'problems_concerns'     => $problems,
                    'suggested_solutions'   => $solutions,
                    'prepared_by'           => '',
                    'noted_by'              => '',
                    'project_leader_name'   => $leaderName,
                    'head_of_agency_name'   => '',
                ],
            ],
        ]);
    }

    // ✅ same helpers you already use in ProgressReportController
    private function buildEmptyYearMap(int $yearCount, $value = '')
    {
        $out = [];
        for ($i = 1; $i <= $yearCount; $i++) $out["y{$i}"] = $value;
        return $out;
    }

    private function buildYearMap(int $yearCount, $value = '')
    {
        // if you store values like "y1:100|y2:50" etc, adapt here.
        // For now: put same value on Y1 only if you want.
        $out = [];
        for ($i = 1; $i <= $yearCount; $i++) $out["y{$i}"] = ($i === 1 ? (string)$value : '');
        return $out;
    }

    private function buildExpectedActualMap(int $yearCount, $row)
    {
        $out = [];
        for ($i = 1; $i <= $yearCount; $i++) {
            $out["y{$i}"] = [
                'figure' => $row?->actualFigure ?? '',
                'desc'   => $row?->actualDesc ?? '',
            ];
        }
        return $out;
    }
}
