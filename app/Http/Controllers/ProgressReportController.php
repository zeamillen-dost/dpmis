<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\FtmProgress;
use App\Models\FtmProgressAccomplishment;
use App\Models\FtmProgressCps;
use App\Models\FtmProgressOutput;
use App\Models\SubmissionData; // adjust if your model name differs
use App\Models\SiteOfImplementation;
use App\Models\Submissions;
use App\Models\UserData;
use App\Models\Libraries\Agencies;

class ProgressReportController extends Controller
{
    public function show($submissionId)
    {
    $submissionId = (int) $submissionId;

    // 1) progress header row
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
    $yearCount = max(1, (int) ($progress->projectYear ?? 1));

    // ✅ Load submission + submissionData + implementing agency + user + userData
    $submission = Submissions::with([
        'submissionData.mainImplementingAgency',
        'user',
    ])->where('submission_id', $submissionId)->first();

    $sd = optional($submission)->submissionData;
    $cooperatingAgencyIds = $this->parseIdList($sd?->cooperating_agencies ?? null);

    $cooperatingAgencyTitles = Agencies::query()
        ->whereIn('agency_id', $cooperatingAgencyIds)
        ->where('is_deleted', 0) // safe if you have this column
        ->pluck('title')
        ->filter()
        ->values()
        ->all();



    // ✅ user_data is a separate model, key is user_id
    $ud = null;
    if ($submission && $submission->user_id) {
        $ud = UserData::with(['title', 'institution'])->where('user_id', $submission->user_id)->first();
    }

    // ✅ Project leader name + gender
    $leaderName = trim(collect([
        optional($ud?->title)->title,
        $ud?->first_name,
        $ud?->middle_name,
        $ud?->last_name,
        $ud?->suffix_name,
    ])->filter()->implode(' '));

    $leaderGender = '';

    if (!is_null($ud?->gender)) {
        $g = (int) $ud->gender;
        $leaderGender = $g === 0 ? 'Female' : ($g === 1 ? 'Male' : (string) $ud->gender);
    }


    // ✅ Agency (from submissionData relation)
    $agencyName = optional($sd?->mainImplementingAgency)->title ?? '';

    // fallback if no implementing agency saved
    if (!$agencyName) {
        $agencyName = optional($ud?->institution)->title ?? '';
    }

    // ✅ Address / Tel / Email
    $addressParts = collect([
        $ud?->address,
        $ud?->landline ? 'Tel: ' . $ud->landline : null,
        $ud?->mobile ? 'Mobile: ' . $ud->mobile : null,
        optional($submission?->user)->email ? 'Email: ' . $submission->user->email : null,
    ])->filter()->values();

    $addressTelFaxEmail = $addressParts->implode(' | ');

        $sites = SiteOfImplementation::with(['country', 'region', 'province', 'municipality', 'barangay'])
            ->where('submission_id', $submissionId)
            ->orderBy('created_at')
            ->orderBy('site_id')
            ->get();

        /*
        |--------------------------------------------------------------------------
        | 1. Convert each row to readable location text
        |--------------------------------------------------------------------------
        */
        $sitesText = $sites->map(function ($s) {

            // Foreign site
            if ((int) $s->country_id !== 177) {
                return trim(collect([
                    $s->foreign_barangay,
                    $s->foreign_municipality,
                    $s->foreign_district,
                    $s->foreign_province,
                    $s->foreign_region,
                    optional($s->country)->title,
                ])->filter()->implode(', '));
            }

            // Philippines site
            return trim(collect([
                optional($s->barangay)->title,
                optional($s->municipality)->title,
                optional($s->province)->title,
                optional($s->region)->title,
                optional($s->country)->title,
            ])->filter()->implode(', '));

        })->filter()->values()->all();

        /*
        |--------------------------------------------------------------------------
        | 2. Split into Base Station + Other Sites
        |--------------------------------------------------------------------------
        */
        $baseStation = $sitesText[0] ?? '';
        $otherSites  = array_slice($sitesText, 1);



        // 4) Accomplishments
        $acc = FtmProgressAccomplishment::where('is_deleted', 0)
            ->where('is_active', 1)
            ->where(function ($q) use ($progressId, $submissionId) {
                $q->where('progress_id', $progressId)     // normal design
                ->orWhere('progress_id', $submissionId); // your current saved data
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



        // 5) CPS (Catch-up / Problems / Solutions)
        $cps = FtmProgressCps::where('is_deleted', 0)
            ->where('is_active', 1)
            ->where(function ($q) use ($progressId, $submissionId) {
                $q->where('progress_id', $progressId)
                ->orWhere('progress_id', $submissionId);
            })
            ->orderBy('cps_id')
            ->get();


        $catchup = $cps->firstWhere('cpsType', 1)->cpsText ?? '';
        $problems = $cps->firstWhere('cpsType', 2)->cpsText ?? '';
        $solutions = $cps->firstWhere('cpsType', 3)->cpsText ?? '';

        // 6) Outputs (6Ps)
        $outs = FtmProgressOutput::where('is_deleted', 0)
            ->where('is_active', 1)
            ->where(function ($q) use ($progressId, $submissionId) {
                $q->where('progress_id', $progressId)
                ->orWhere('progress_id', $submissionId);
            })
            ->orderBy('output_id')
            ->get();


        // helper map expected type -> label used by your Vue
        $labelMap = [
            'publications' => 'Publications',
            'patents' => 'Patents/IP',
            'products' => 'Products',
            'peopleServices' => 'People Services',
            'partnership' => 'Places and Partnerships',
            'policy' => 'Policy',
        ];

        // build the 6 rows your Vue expects
        $expectedOutputs = collect($labelMap)->map(function ($label, $key) use ($outs, $yearCount) {
            $row = $outs->firstWhere('expected', $key);

            return [
                'label' => $label,
                'yearly_targets' => $this->buildYearMap($yearCount, $row->periodPA ?? ''),
                'actual' => $this->buildExpectedActualMap($yearCount, $row),
            ];
        })->values()->all();


        // ✅ FINAL: return keys your Vue expects
        return response()->json([
            'ok' => true,
            'progress_id' => $progressId,
            'report' => [
                'header' => [
                    'reporting_period' => '',
                    'program_title' => $sd->program_title ?? '',
                    'project_title' => $sd->public_title ?? '',
                    'project_leader' => $leaderName,
                    'project_leader_gender' => $leaderGender,
                    'agency' => $agencyName,
                    'address_tel_fax_email' => $addressTelFaxEmail,
                    'cooperating_agencies' => $cooperatingAgencyTitles,
                    'base_station' => $baseStation,
                    'sites_of_implementation' => $otherSites,

                    'project_duration_months' => '',
                    'project_start_date' => (string) ($sd->target_start_date ?? ''),
                    'project_end_date' => (string) ($sd->target_completion_date ?? ''),
                    'total_project_budget' => '',
                    'project_year' => (int) ($progress->projectYear ?? 0),
                ],

                'accomplishments' => $accomplishments,
                'catch_up_plan' => $catchup,
                'expected_outputs' => $expectedOutputs,
                'footer' => [
                    'problems_concerns' => $problems,
                    'suggested_solutions' => $solutions,
                    'prepared_by' => '',
                    'noted_by' => '',
                    'project_leader_name' => $leaderName,
                    'head_of_agency_name' => '',
                ],
                'summary' => [
                    'yearly_target_accomplishment' => $this->buildEmptyYearMap($yearCount, ''),
                    'yearly_actual_accomplishment' => $this->buildEmptyYearMap($yearCount, ''),
                    'overall_yearly_accomplishment' => $this->buildEmptyYearMap($yearCount, ''),
                    'yearly_6ps_actual' => $this->buildEmptyYearMap($yearCount, ''),
                    'yearly_6ps_percentage' => $this->buildEmptyYearMap($yearCount, ''),
                    'cumulative_6ps_percentage' => $this->buildEmptyYearMap($yearCount, ''),
                ],
            ],
        ]);
    }

    private function parseCooperatingAgencies($raw): array
    {
        if (!$raw) return [];

        // JSON array?
        if (is_string($raw)) {
            $trim = trim($raw);

            if (str_starts_with($trim, '[') || str_starts_with($trim, '{')) {
                $decoded = json_decode($trim, true);
                if (json_last_error() === JSON_ERROR_NONE) {
                    // if it's a list of strings/ids
                    if (is_array($decoded)) return array_values(array_filter($decoded));
                }
            }

            // comma separated
            if (str_contains($trim, ',')) {
                return array_values(array_filter(array_map('trim', explode(',', $trim))));
            }

            // single string
            return [$trim];
        }

        // already array
        if (is_array($raw)) return array_values(array_filter($raw));

        return [];
    }

    private function parseIdList($raw): array
    {
        if (!$raw) return [];

        // If already array
        if (is_array($raw)) {
            return collect($raw)->map(fn($v) => (int) $v)->filter()->values()->all();
        }

        if (!is_string($raw)) return [];

        $s = trim($raw);

        // JSON list?
        if (str_starts_with($s, '[')) {
            $decoded = json_decode($s, true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                return collect($decoded)->map(fn($v) => (int) $v)->filter()->values()->all();
            }
        }

        // Single quoted number like "5169"
        $s = trim($s, "\"' ");

        // Comma separated?
        if (str_contains($s, ',')) {
            return collect(explode(',', $s))
                ->map(fn($v) => (int) trim($v, "\"' "))
                ->filter()
                ->values()
                ->all();
        }

        // Single id
        $id = (int) $s;
        return $id ? [$id] : [];
    }

    private function buildYearMap(int $years, $y1 = '', $y2 = '', $y3 = ''): array
    {
        $years = max(1, $years);

        $out = [];
        for ($i = 1; $i <= $years; $i++) {
            $key = "y{$i}";
            $out[$key] = (string) (${"y{$i}"} ?? '');
        }
        return $out;
    }

    private function buildEmptyYearMap(int $years, string $default = ''): array
    {
        $years = max(1, $years);

        $out = [];
        for ($i = 1; $i <= $years; $i++) {
            $out["y{$i}"] = $default;
        }
        return $out;
    }

    private function buildExpectedActualMap(int $years, $row): array
    {
        $years = max(1, $years);

        $out = [];
        for ($i = 1; $i <= $years; $i++) {
            $out["y{$i}"] = [
                'figure' => $i === 1 ? (string) ($row->cumulativePA ?? '') : '',
                'desc'   => $i === 1 ? (string) ($row->actualOutput ?? '') : '',
            ];
        }
        return $out;
    }


}