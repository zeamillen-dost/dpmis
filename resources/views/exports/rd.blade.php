<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>{{ data_get($submission, 'proposal_code', 'RD Project') }}</title>
<style>
    @page {
        size: A4;
        margin: 8mm 8mm 10mm 8mm;
    }

    body {
        font-family: Arial, sans-serif;
        font-size: 9px;
        color: #000;
        line-height: 1.05;
        margin: 0;
        background: #fff;
    }

    .page {
        width: 194mm;
        margin: 0 auto;
    }

    .doc-title {
        text-align: center;
        margin-bottom: 4px;
    }

    .doc-title .small {
        font-size: 9px;
        line-height: 1;
    }

    .doc-title .main {
        font-size: 10px;
        font-weight: 700;
        line-height: 1.1;
        margin-top: 1px;
    }

    table {
        width: 100%;
        border-collapse: collapse;
        table-layout: fixed;
    }

    .form-table,
    .form-table td,
    .form-table th,
    .inner-table,
    .inner-table td,
    .inner-table th {
        border: 1px solid #555;
    }

    .form-table td,
    .form-table th,
    .inner-table td,
    .inner-table th {
        padding: 2px 4px;
        vertical-align: top;
        word-wrap: break-word;
    }

    .compact td,
    .compact th {
        padding: 1px 3px;
        line-height: 1.02;
    }

    .section-head {
        font-weight: 700;
        font-size: 9.5px;
    }

    .section-note {
        font-weight: 400;
        font-size: 8px;
    }

    .inline-field {
        margin: 0 0 1px 0;
        font-size: 9px;
    }

    .field-label {
        font-weight: 400;
    }

    .indent {
        padding-left: 18px;
    }

    .indent2 {
        padding-left: 36px;
    }

    .question {
        margin-top: 4px;
        margin-bottom: 2px;
    }

    .checkbox-line {
        margin: 0;
        line-height: 1.05;
    }

    .line-check {
        margin: 0;
        line-height: 1.08;
    }

    .richtext {
        min-height: 18px;
    }

    .richtext p {
        margin: 0 0 2px;
    }

    .richtext ul,
    .richtext ol {
        margin: 0 0 2px 14px;
        padding: 0;
    }

    .text-center {
        text-align: center;
    }

    .screen-only {
        margin-bottom: 8px;
    }

    .screen-only button {
        padding: 6px 12px;
        border: 1px solid #888;
        background: #f5f5f5;
        cursor: pointer;
    }

    @media print {
        .screen-only {
            display: none !important;
        }
    }
    .page-break {
    page-break-before: always;
}

.category-cell {
    font-weight: 700;
    vertical-align: middle !important;
}

.tight-note {
    font-size: 7px;
    font-weight: 400;
}

.blank-box {
    min-height: 28px;
}

.certification {
    margin-top: 10px;
    font-size: 9px;
    line-height: 1.15;
    text-align: justify;
    font-weight: 700;
}

.footer-note {
    margin-top: 3px;
    font-size: 8px;
    font-style: italic;
}

.footer-title {
    text-align: center;
    margin-top: 120px;
    font-size: 10px;
    font-weight: 700;
    line-height: 1.2;
}

.signature-table td,
.signature-table th {
    height: 22px;
}

.v-top {
    vertical-align: top !important;
}

</style>
</head>
<body>
@php
    $details = $submission['details'] ?? [];
    $six = $details['six_ps'] ?? [];

    $parseIds = function ($value) {
        if ($value === null || $value === '') return [];
        if (is_array($value)) return array_map('strval', $value);
        if (is_numeric($value)) return [(string) $value];

        if (is_string($value)) {
            $s = trim($value);

            try {
                $decoded = json_decode($s, true);

                if (is_string($decoded)) {
                    $decodedAgain = json_decode($decoded, true);
                    if (is_array($decodedAgain)) return array_map('strval', $decodedAgain);
                    if ($decodedAgain !== null) return [(string) $decodedAgain];
                    $s = $decoded;
                } elseif (is_array($decoded)) {
                    return array_map('strval', $decoded);
                } elseif ($decoded !== null) {
                    return [(string) $decoded];
                }
            } catch (\Throwable $e) {}

            $s = preg_replace('/^\[|\]$/', '', $s);
            $parts = array_filter(array_map(function ($item) {
                return trim(str_replace('"', '', $item));
            }, explode(',', $s)));

            return array_values($parts);
        }

        return [(string) $value];
    };

    $getTitlesByIds = function ($ids, $list, $key = 'id', $label = 'title') use ($parseIds) {
        $wanted = $parseIds($ids);
        if (!$wanted || !$list) return [];

        return collect($list)
            ->filter(fn($item) => in_array((string) data_get($item, $key), $wanted, true))
            ->map(fn($item) => data_get($item, $label))
            ->filter()
            ->values()
            ->all();
    };

    $selectedPillars = $getTitlesByIds($details['pillars_id'] ?? null, $pillars ?? [], 'pillars_id', 'title');
    $selectedPriorityAreas = $getTitlesByIds($details['pareas_id'] ?? null, $priorityAreas ?? [], 'pareas_id', 'title');
    $selectedSdgs = $getTitlesByIds($details['sdg_ids'] ?? null, $sdgs ?? [], 'sdg_id', 'title');

    $hnrdaTitle = collect($hnrda ?? [])->firstWhere('hnrda_id', (int)($details['hnrda_id'] ?? 0))['title'] ?? '—';
    $hnrdaItemTitle = collect($hnrdaItems ?? [])->firstWhere('hnrda_item_id', (int)($details['hnrda_item_id'] ?? 0))['title'] ?? '—';

    $checkbox = fn($condition) => $condition ? '☑' : '☐';

    $containsTitle = function ($selected, $needles) {
        foreach ($selected as $title) {
            foreach ($needles as $needle) {
                if (stripos((string)$title, (string)$needle) !== false) return true;
            }
        }
        return false;
    };

    $formatDate = function ($date) {
        if (!$date) return '—';
        try {
            return \Carbon\Carbon::parse($date)->format('F d, Y');
        } catch (\Throwable $e) {
            return $date;
        }
    };

    $durationMonths = function ($start, $end) {
        if (!$start || !$end) return '—';

        try {
            $s = \Carbon\Carbon::parse($start);
            $e = \Carbon\Carbon::parse($end);

            return $s->diffInMonths($e);
        } catch (\Throwable $e) {
            return '—';
        }
    };

    $cleanText = function ($value) {
        return str_replace('+', ' ', (string) $value);
    };

    $leaderName = $cleanText(data_get($submission, 'project_leader', ''));

    // try several possible places
    $leaderGender = data_get($submission, 'project_leader_gender')
        ?? data_get($submission, 'gender')
        ?? data_get($details, 'project_leader_gender')
        ?? data_get($details, 'gender')
        ?? data_get($projectTeamMembers, '0.gender')
        ?? '';

    $leaderGender = $cleanText($leaderGender);

    $leaderDisplay = trim($leaderName . ($leaderGender !== '' ? ' / ' . $leaderGender : ''));

    $filledHtml = function ($value) {
    $plain = trim(strip_tags((string)($value ?? '')));
    return $plain !== '' ? $value : '&nbsp;';
};

$hasValue = function ($value) {
    if (is_null($value)) return false;
    return trim(strip_tags((string)$value)) !== '';
};

$markValue = function ($enabled, $value = null) use ($hasValue) {
    return (($enabled ?? 0) || $hasValue($value)) ? '☑' : '☐';
};

$showValue = function ($value) {
    return $value === null || $value === '' ? '' : $value;
};

$budgetRows = collect($projectBudgetRows ?? [])->map(function ($budget, $index) {
    $categories = collect($budget['categories'] ?? []);

    $sumByKeywords = function ($keywords) use ($categories) {
        return $categories
            ->filter(function ($cat) use ($keywords) {
                $title = strtolower((string)($cat['title'] ?? ''));
                foreach ($keywords as $keyword) {
                    if (str_contains($title, strtolower($keyword))) return true;
                }
                return false;
            })
            ->sum(function ($cat) {
                return collect($cat['items'] ?? [])->sum(fn($item) => (float)($item['amount'] ?? 0));
            });
    };

    $ps = $sumByKeywords(['personal service', 'ps']);
    $mooe = $sumByKeywords(['mooe', 'maintenance']);
    $eo = $sumByKeywords(['equipment', 'co', 'capital outlay', 'eo']);

    return [
        'label' => 'Year ' . ($index + 1),
        'ps' => $ps,
        'mooe' => $mooe,
        'eo' => $eo,
        'total' => $ps + $mooe + $eo,
    ];
})->values();

$teamMembers = $projectTeamMembers ?? [];



@endphp

<div class="screen-only">
    <button onclick="window.print()">Print / Save as PDF</button>
</div>

<div class="page">
    <div class="doc-title">
        <div class="small">DOST-GIA Form 4.A.</div>
        <div class="main">DETAILED RESEARCH &amp; DEVELOPMENT PROJECT PROPOSAL</div>
    </div>

    <table class="form-table compact">
        <!-- (1) PROJECT PROFILE -->
        <tr>
            <td class="section-head">(1) PROJECT PROFILE</td>
        </tr>
        <tr>
            <td>
                <div class="inline-field"><span class="field-label">Program Title:</span> {{ data_get($submission, 'program_title', '') }}</div>
                <div class="inline-field"><span class="field-label">Project Title:</span> {{ data_get($submission, 'public_title', '') }}</div>
                <div class="inline-field"><span class="field-label">Project Leader/Sex:</span> {{ $leaderDisplay }}</div>                <div class="inline-field"><span class="field-label">Project Duration (number of months):</span> {{ $durationMonths($details['target_start_date'] ?? null, $details['target_completion_date'] ?? null) }}</div>

                <div class="inline-field indent"><span class="field-label">Project Start Date:</span> {{ $formatDate($details['target_start_date'] ?? null) }}</div>
                <div class="inline-field indent"><span class="field-label">Project End Date:</span> {{ $formatDate($details['target_completion_date'] ?? null) }}</div>

                <div class="inline-field">
                    <span class="field-label">Implementing Agency</span>
                    <span style="font-weight:400;">(Name of University-College-Institute, Department/Organization or Company):</span>
                    {{ data_get($submission, 'implementing_agency_title', '') }}
                </div>

                <div class="inline-field">
                    <span class="field-label">Address/Telephone/Fax/Email</span>
                    <span style="font-weight:400;">(Barangay, Municipality, District, Province, Region):</span>
                    {{ data_get($details, 'other_implementing_agency', '') }}
                </div>

                <br>

                <div class="inline-field question">How would you categorize yourself as a researcher?</div>

                <div class="checkbox-line indent2">☐ First Stage Researcher</div>
                <div class="checkbox-line indent2">☐ Early Career Researcher</div>
                <div class="checkbox-line indent2">☐ Established Researcher</div>
                <div class="checkbox-line indent2">☐ Leading Researcher</div>
            </td>
        </tr>

        <!-- (2) COOPERATING AGENCY / IES -->
        <tr>
            <td class="section-head">
                (2) COOPERATING AGENCY/IES
                <span class="section-note">(Name/s and Address/es)</span>
            </td>
        </tr>
        <tr>
            <td>{{ implode(', ', data_get($details, 'cooperating_agency_titles', [])) ?: '—' }}</td>
        </tr>

        <!-- (3) SITE(S) OF IMPLEMENTATION -->
        <tr>
            <td class="section-head">(3) SITE(S) OF IMPLEMENTATION</td>
        </tr>
        <tr>
            <td style="padding:0;">
                <table class="inner-table compact">
                    <thead>
                        <tr>
                            <th style="width:20%;">IMPLEMENTATION<br>SITES NO.</th>
                            <th>COUNTRY</th>
                            <th>REGION</th>
                            <th>PROVINCE</th>
                            <th>DISTRICT</th>
                            <th>MUNICIPALITY</th>
                            <th>BARANGAY</th>
                        </tr>
                    </thead>
                    <tbody>
                        @for ($i = 0; $i < 3; $i++)
                            @php $site = $sites[$i] ?? null; @endphp
                            <tr>
                                <td class="text-center"><strong>{{ $i + 1 }}.</strong></td>
                                <td>{{ $site['country'] ?? '' }}</td>
                                <td>{{ $site['region'] ?? '' }}</td>
                                <td>{{ $site['province'] ?? '' }}</td>
                                <td>{{ $site['district'] ?? '' }}</td>
                                <td>{{ $site['municipality'] ?? '' }}</td>
                                <td>{{ $site['barangay'] ?? '' }}</td>
                            </tr>
                        @endfor
                    </tbody>
                </table>
            </td>
        </tr>

        <!-- (4) R&D PROGRAM -->
        <tr>
            <td style="padding:0;">
                <table class="inner-table compact">
                    <tr>
                        <td class="section-head" style="width:68%;">(4) R&amp;D PROGRAM</td>
                        <td class="section-head text-center" style="width:16%;">Basic</td>
                        <td class="section-head text-center" style="width:16%;">Applied</td>
                    </tr>
                    <tr>
                        <td>Agriculture, Aquatic and Natural Resources</td>
                        <td class="text-center">{{ $checkbox(stripos($hnrdaTitle, 'Agriculture') !== false && (int)($details['research_type'] ?? 0) === 1) }}</td>
                        <td class="text-center">{{ $checkbox(stripos($hnrdaTitle, 'Agriculture') !== false && (int)($details['research_type'] ?? 0) === 2) }}</td>
                    </tr>
                    <tr>
                        <td>Health</td>
                        <td class="text-center">{{ $checkbox(stripos($hnrdaTitle, 'Health') !== false && (int)($details['research_type'] ?? 0) === 1) }}</td>
                        <td class="text-center">{{ $checkbox(stripos($hnrdaTitle, 'Health') !== false && (int)($details['research_type'] ?? 0) === 2) }}</td>
                    </tr>
                    <tr>
                        <td>Industry, Energy and Emerging Technology</td>
                        <td class="text-center">{{ $checkbox(stripos($hnrdaTitle, 'Industry') !== false && (int)($details['research_type'] ?? 0) === 1) }}</td>
                        <td class="text-center">{{ $checkbox(stripos($hnrdaTitle, 'Industry') !== false && (int)($details['research_type'] ?? 0) === 2) }}</td>
                    </tr>
                    <tr>
                        <td>Disaster Risk Reduction and Climate Change Adaptation</td>
                        <td class="text-center">{{ $checkbox(stripos($hnrdaTitle, 'Disaster') !== false && (int)($details['research_type'] ?? 0) === 1) }}</td>
                        <td class="text-center">{{ $checkbox(stripos($hnrdaTitle, 'Disaster') !== false && (int)($details['research_type'] ?? 0) === 2) }}</td>
                    </tr>
                </table>
            </td>
        </tr>

        <!-- (5) and (6) -->
        <tr>
            <td style="padding:0;">
                <table class="inner-table compact">
                    <tr>
                        <td style="width:45%; vertical-align:top;">
                            <div class="section-head">(5) DOST Pillars Pursued</div>
                            <div class="section-note"><em>(Check all that apply)</em></div>

                            <div class="line-check">_____ Human Wellbeing</div>
                            <div class="line-check">_____ Wealth Creation</div>
                            <div class="line-check">_____ Wealth Protection</div>
                            <div class="line-check">_____ Sustainability</div>
                        </td>
                        <td style="width:55%; vertical-align:top;">
                            <div class="section-head">(6) DOST Thematic Areas Covered <span class="section-note"><em>(Check all that apply)</em></span></div>

                            <div class="line-check">_____ Learning, Education, and Culture</div>
                            <div class="line-check">_____ Health and Wellbeing</div>
                            <div class="line-check">_____ Food and Agriculture</div>
                            <div class="line-check">_____ Industrial Solutions and Competitiveness Development</div>
                            <div class="line-check">_____ Transport and Mobility</div>
                            <div class="line-check">_____ Energy and Utilities System</div>
                            <div class="line-check">_____ Environment &amp; Natural Resources</div>
                            <div class="line-check">_____ Climate, Disaster Resilience, and Human Security</div>
                            <div class="line-check">_____ Governance</div>
                            <div class="line-check">_____ Others (please specify): ________________________</div>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>

        <!-- (7) EXECUTIVE SUMMARY -->
        <tr>
            <td class="section-head">(7) EXECUTIVE SUMMARY</td>
        </tr>
        <tr>
            <td>
                <div class="richtext">{!! data_get($details, 'executive_summary', '—') !!}</div>
            </td>
        </tr>
    </table>
</div>
</html>