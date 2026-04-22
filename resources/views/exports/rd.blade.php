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
.instructions-page {
    width: 194mm;
    margin: 0 auto;
    font-size: 10px;
    line-height: 1.3;
}

.instructions-title {
    text-align: center;
    font-size: 10px;
    font-weight: 700;
    margin-bottom: 10px;
}

.instructions-section-title {
    font-weight: 700;
    margin: 10px 0 4px;
}

.instructions-page p {
    margin: 0 0 6px;
    text-align: justify;
}

/* MAIN NUMBERING: 1, 2, 3 ... */
.instructions-page > ol {
    counter-reset: main-item;
    list-style: none;
    margin: 0;
    padding: 0;
}

.instructions-page > ol > li {
    counter-increment: main-item;
    position: relative;
    margin: 0 0 6px;
    padding-left: 22px;
    text-align: justify;
}

.instructions-page > ol > li::before {
    content: counter(main-item) ".";
    position: absolute;
    left: 0;
    top: 0;
    font-weight: 700;
}

/* NESTED NUMBERING: 10.1, 10.2, 10.3 */
.instructions-page > ol > li > ol {
    counter-reset: sub-item;
    list-style: none;
    margin: 6px 0 0 0;
    padding: 0;
}

.instructions-page > ol > li > ol > li {
    counter-increment: sub-item;
    position: relative;
    margin: 0 0 6px;
    padding-left: 38px;
    text-align: justify;
}

.instructions-page > ol > li > ol > li::before {
    content: counter(main-item) "." counter(sub-item) ".";
    position: absolute;
    left: 0;
    top: 0;
    font-weight: 700;
}

/* for Significance / Theoretical Framework / Social Impact / Economic Impact */
.sub-item {
    margin-left: 38px;
    margin-top: 2px;
    line-height: 1.3;
    text-align: justify;
}
.alpha-list {
    list-style-type: lower-alpha !important;
    margin: 6px 0 0 20px;
    padding-left: 18px;
    counter-reset: none !important;
}

.alpha-list > li {
    position: static !important;
    padding-left: 0 !important;
    margin: 0 0 6px 0;
    text-align: justify;
}

.alpha-list > li::before {
    content: none !important;
}

.roman-list {
    list-style-type: lower-roman !important;
    margin: 4px 0 0 18px;
    padding-left: 18px;
    counter-reset: none !important;
}

.roman-list > li {
    position: static !important;
    padding-left: 0 !important;
    margin: 0 0 4px 0;
    text-align: justify;
}

.roman-list > li::before {
    content: none !important;
}

.footnote {
    margin-top: 6px;
    font-size: 9px;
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

    $normalizeText = function ($value) {
        $value = str_replace('+', ' ', (string) $value);
        $value = preg_replace('/\s+/', ' ', $value);
        return trim($value);
    };

    $containsTitle = function ($selected, $needles) use ($normalizeText) {
        foreach ($selected as $title) {
            $normalizedTitle = strtolower($normalizeText($title));

            foreach ($needles as $needle) {
                $normalizedNeedle = strtolower($normalizeText($needle));

                if (str_contains($normalizedTitle, $normalizedNeedle)) {
                    return true;
                }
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

                            <div class="line-check">{{ $checkbox($containsTitle($selectedPillars, ['Human Wellbeing'])) }} Human Wellbeing</div>
                            <div class="line-check">{{ $checkbox($containsTitle($selectedPillars, ['Wealth Creation'])) }} Wealth Creation</div>
                            <div class="line-check">{{ $checkbox($containsTitle($selectedPillars, ['Wealth Protection'])) }} Wealth Protection</div>
                            <div class="line-check">{{ $checkbox($containsTitle($selectedPillars, ['Sustainability'])) }} Sustainability</div>
                        </td>
                        <td style="width:55%; vertical-align:top;">
                            <div class="section-head">(6) DOST Thematic Areas Covered <span class="section-note"><em>(Check all that apply)</em></span></div>

                            <div class="line-check">{{ $checkbox($containsTitle($selectedPriorityAreas, ['Learning, Education, and Culture'])) }} Learning, Education, and Culture</div>
                            <div class="line-check">{{ $checkbox($containsTitle($selectedPriorityAreas, ['Health and Wellbeing'])) }} Health and Wellbeing</div>
                            <div class="line-check">{{ $checkbox($containsTitle($selectedPriorityAreas, ['Food and Agriculture'])) }} Food and Agriculture</div>
                            <div class="line-check">{{ $checkbox($containsTitle($selectedPriorityAreas, ['Industrial Solutions and Competitiveness Development'])) }} Industrial Solutions and Competitiveness Development</div>
                            <div class="line-check">{{ $checkbox($containsTitle($selectedPriorityAreas, ['Transport and Mobility'])) }} Transport and Mobility</div>
                            <div class="line-check">{{ $checkbox($containsTitle($selectedPriorityAreas, ['Energy and Utilities System'])) }} Energy and Utilities System</div>
                            <div class="line-check">{{ $checkbox($containsTitle($selectedPriorityAreas, ['Environment and Natural Resources', 'Environment'])) }} Environment &amp; Natural Resources</div>
                            <div class="line-check">{{ $checkbox($containsTitle($selectedPriorityAreas, ['Climate', 'Human Security'])) }} Climate, Disaster Resilience, and Human Security</div>
                            <div class="line-check">{{ $checkbox($containsTitle($selectedPriorityAreas, ['Governance'])) }} Governance</div>
                            <div class="line-check">_____ Others (please specify): ________________________</div>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>

       <!-- (7) EXECUTIVE SUMMARY -->
        <tr>
            <td class="section-head">(7) EXECUTIVE SUMMARY <span class="tight-note">(not to exceed 200 words)</span></td>
        </tr>
        <tr>
            <td>
                <div class="richtext">{!! $filledHtml(data_get($details, 'executive_summary')) !!}</div>
            </td>
        </tr>
    </table>
</div>

<div class="page-break"></div>

<div class="page">
    <table class="form-table compact">
        <!-- (8) INTRODUCTION -->
        <tr>
            <td class="section-head">(8) INTRODUCTION</td>
        </tr>
        <tr>
            <td>
                <div class="richtext">{!! $filledHtml(data_get($details, 'introduction')) !!}</div>
            </td>
        </tr>

        <!-- (8.1) -->
        <tr>
            <td class="section-head">(8.1) RATIONALE/SIGNIFICANCE <span class="tight-note">(not to exceed 300 words)</span></td>
        </tr>
        <tr>
            <td>
                <div class="richtext">{!! $filledHtml(data_get($details, 'rationale')) !!}</div>
            </td>
        </tr>

        <!-- (8.2) -->
        <tr>
            <td class="section-head">(8.2) SCIENTIFIC BASIS/THEORETICAL FRAMEWORK</td>
        </tr>
        <tr>
            <td>
                <div class="richtext">{!! $filledHtml(data_get($details, 'scientific_framework')) !!}</div>
            </td>
        </tr>

        <!-- (8.3) -->
        <tr>
            <td class="section-head">(8.3) OBJECTIVES</td>
        </tr>
        <tr>
            <td>
                <div class="inline-field"><span class="field-label">General:</span></div>
                <div class="richtext indent">{!! $filledHtml(data_get($details, 'objectives')) !!}</div>

                <div class="inline-field"><span class="field-label">Specific:</span></div>
                <div class="richtext indent">{!! $filledHtml(data_get($details, 'specific_objectives')) !!}</div>
            </td>
        </tr>

        <!-- (9) -->
        <tr>
            <td class="section-head">(9) REVIEW OF LITERATURE</td>
        </tr>
        <tr>
            <td>
                <div class="richtext">{!! $filledHtml(data_get($details, 'literature')) !!}</div>
            </td>
        </tr>

        <!-- (10) -->
        <tr>
            <td class="section-head">(10) METHODOLOGY</td>
        </tr>
        <tr>
            <td>
                <div class="richtext">{!! $filledHtml(data_get($details, 'methodology')) !!}</div>
            </td>
        </tr>

        <!-- (11) -->
        <tr>
            <td class="section-head">(11) TECHNOLOGY ROADMAP <span class="tight-note">(if applicable) (use the attached sheet)</span></td>
        </tr>
        <tr>
            <td>
                <div class="blank-box"></div>
            </td>
        </tr>

        <!-- (12) -->
        <tr>
            <td class="section-head">(12) EXPECTED OUTPUTS (6Ps)</td>
        </tr>
        <tr>
            <td style="padding:0;">
                <table class="inner-table compact">
                    <tr>
                        <td class="category-cell" style="width:20%;">Publications</td>
                        <td style="width:30%;" class="v-top">
                            <div class="line-check">{{ $markValue($six['pub_isoscopus_enabled'] ?? 0, $six['pub_isoscopus'] ?? null) }} Number of ISI- and/or SCOPUS-indexed publications @if($showValue($six['pub_isoscopus'] ?? null) !== '') : {{ $six['pub_isoscopus'] }} @endif</div>
                            <div class="line-check">{{ $markValue($six['pub_highimpact_enabled'] ?? 0, $six['pub_highimpact'] ?? null) }} High impact factor journal publication @if($showValue($six['pub_highimpact'] ?? null) !== '') : {{ $six['pub_highimpact'] }} @endif</div>
                            <div class="line-check">{{ $markValue($six['pub_industry_enabled'] ?? 0, $six['pub_industry'] ?? null) }} Industry Article Citation Impact @if($showValue($six['pub_industry'] ?? null) !== '') : {{ $six['pub_industry'] }} @endif</div>
                        </td>

                        <td class="category-cell" style="width:20%;">People Services</td>
                        <td style="width:30%;" class="v-top">
                            <div class="line-check">{{ $markValue($six['ppl_gradStudies_enabled'] ?? 0, $six['ppl_gradStudies'] ?? null) }} Number of faculty provided support for graduate studies (MS/PhD) @if($showValue($six['ppl_gradStudies'] ?? null) !== '') : {{ $six['ppl_gradStudies'] }} @endif</div>
                            <div class="line-check">{{ $markValue($six['ppl_profDev_enabled'] ?? 0, $six['ppl_profDev'] ?? null) }} Number of faculty/research staff provided support for continuing professional development @if($showValue($six['ppl_profDev'] ?? null) !== '') : {{ $six['ppl_profDev'] }} @endif</div>
                            <div class="line-check">{{ $markValue($six['ppl_policies_enabled'] ?? 0, $six['ppl_policies'] ?? null) }} Number of policies, policy recommendations, local and national legislative bills developed, filed, and passed @if($showValue($six['ppl_policies'] ?? null) !== '') : {{ $six['ppl_policies'] }} @endif</div>
                            <div class="line-check">{{ $markValue($six['ppl_stMsmes_enabled'] ?? 0, $six['ppl_stMsmes'] ?? null) }} Number of S&amp;T MSMEs assisted through skills transfer + Peso Value of S&amp;T SMEs assisted @if($showValue($six['ppl_stMsmes'] ?? null) !== '') : {{ $six['ppl_stMsmes'] }} @endif</div>
                            <div class="line-check">{{ $markValue($six['ppl_stiJobs_enabled'] ?? 0, $six['ppl_stiJobs'] ?? null) }} Number of STI jobs created @if($showValue($six['ppl_stiJobs'] ?? null) !== '') : {{ $six['ppl_stiJobs'] }} @endif</div>
                            <div class="line-check">{{ $markValue($six['ppl_stStartups_enabled'] ?? 0, $six['ppl_stStartups'] ?? null) }} Number of S&amp;T startups or enterprises created @if($showValue($six['ppl_stStartups'] ?? null) !== '') : {{ $six['ppl_stStartups'] }} @endif</div>
                            <div class="line-check">{{ $markValue($six['ppl_extension_enabled'] ?? 0, $six['ppl_extension'] ?? null) }} Number of extension beneficiaries trained, and extension materials produced @if($showValue($six['ppl_extension'] ?? null) !== '') : {{ $six['ppl_extension'] }} @endif</div>
                        </td>
                    </tr>

                    <tr>
                        <td class="category-cell">Patents</td>
                        <td class="v-top">
                            <div class="line-check">{{ $markValue($six['pat_volume_enabled'] ?? 0, $six['pat_volume'] ?? null) }} Total Patent Volume @if($showValue($six['pat_volume'] ?? null) !== '') : {{ $six['pat_volume'] }} @endif</div>
                            <div class="line-check">{{ $markValue($six['pat_success_enabled'] ?? 0, $six['pat_success'] ?? null) }} Total Patent Success @if($showValue($six['pat_success'] ?? null) !== '') : {{ $six['pat_success'] }} @endif</div>
                            <div class="line-check">{{ $markValue($six['pat_globalPat_enabled'] ?? 0, $six['pat_globalPat'] ?? null) }} Number of Global Patents @if($showValue($six['pat_globalPat'] ?? null) !== '') : {{ $six['pat_globalPat'] }} @endif</div>
                            <div class="line-check">{{ $markValue($six['pat_um_enabled'] ?? 0, $six['pat_um'] ?? null) }} Number of utility models (filed and granted) @if($showValue($six['pat_um'] ?? null) !== '') : {{ $six['pat_um'] }} @endif</div>
                            <div class="line-check">{{ $markValue($six['pat_citations_enabled'] ?? 0, $six['pat_citations'] ?? null) }} Patent Citations @if($showValue($six['pat_citations'] ?? null) !== '') : {{ $six['pat_citations'] }} @endif</div>
                            <div class="line-check">{{ $markValue($six['pat_percentCited_enabled'] ?? 0, $six['pat_percentCited'] ?? null) }} Percent of Patents Cited @if($showValue($six['pat_percentCited'] ?? null) !== '') : {{ $six['pat_percentCited'] }} @endif</div>
                            <div class="line-check">{{ $markValue($six['pat_umFiled_enabled'] ?? 0, $six['pat_umFiled'] ?? null) }} Number Utility Models filed @if($showValue($six['pat_umFiled'] ?? null) !== '') : {{ $six['pat_umFiled'] }} @endif</div>
                            <div class="line-check">{{ $markValue($six['pat_umGranted_enabled'] ?? 0, $six['pat_umGranted'] ?? null) }} Number of Utility Models granted @if($showValue($six['pat_umGranted'] ?? null) !== '') : {{ $six['pat_umGranted'] }} @endif</div>
                            <div class="line-check">{{ $markValue($six['pat_ipFiled_enabled'] ?? 0, $six['pat_ipFiled'] ?? null) }} Number IP Patents filed @if($showValue($six['pat_ipFiled'] ?? null) !== '') : {{ $six['pat_ipFiled'] }} @endif</div>
                            <div class="line-check">{{ $markValue($six['pat_granted_enabled'] ?? 0, $six['pat_granted'] ?? null) }} Number of Patents granted @if($showValue($six['pat_granted'] ?? null) !== '') : {{ $six['pat_granted'] }} @endif</div>
                        </td>

                        <td class="category-cell">Places/Partnerships</td>
                        <td class="v-top">
                            <div class="line-check">{{ $markValue($six['pp_projects_enabled'] ?? 0, $six['pp_projects'] ?? null) }} Number of projects conducted jointly with industry @if($showValue($six['pp_projects'] ?? null) !== '') : {{ $six['pp_projects'] }} @endif</div>
                            <div class="line-check">{{ $markValue($six['pp_incubatees_enabled'] ?? 0, $six['pp_incubatees'] ?? null) }} Number of incubatees assisted by Technology Business Incubators @if($showValue($six['pp_incubatees'] ?? null) !== '') : {{ $six['pp_incubatees'] }} @endif</div>
                            <div class="line-check">{{ $markValue($six['pp_investment_enabled'] ?? 0, $six['pp_investment'] ?? null) }} Total investments or grants received by the startups under the Technology Business Incubators @if($showValue($six['pp_investment'] ?? null) !== '') : {{ $six['pp_investment'] }} @endif</div>
                            <div class="line-check">{{ $markValue($six['pp_pesoValue_enabled'] ?? 0, $six['pp_pesoValue'] ?? null) }} Total Peso Value of industry-sponsored research expenditures @if($showValue($six['pp_pesoValue'] ?? null) !== '') : {{ $six['pp_pesoValue'] }} @endif</div>
                            <div class="line-check">{{ $markValue($six['pp_privateS_enabled'] ?? 0, $six['pp_privateS'] ?? null) }} Number of individual private sector entities funding research grants and contracts @if($showValue($six['pp_privateS'] ?? null) !== '') : {{ $six['pp_privateS'] }} @endif</div>
                            <div class="line-check">{{ $markValue($six['pp_industryCollab_enabled'] ?? 0, $six['pp_industryCollab'] ?? null) }} Number of industry collaborators @if($showValue($six['pp_industryCollab'] ?? null) !== '') : {{ $six['pp_industryCollab'] }} @endif</div>
                            <div class="line-check">{{ $markValue($six['pp_commCollab_enabled'] ?? 0, $six['pp_commCollab'] ?? null) }} Number of community-based collaborators @if($showValue($six['pp_commCollab'] ?? null) !== '') : {{ $six['pp_commCollab'] }} @endif</div>
                            <div class="line-check">{{ $markValue($six['pp_grants_enabled'] ?? 0, $six['pp_grants'] ?? null) }} Number of grants, contracts and sub-agreements from private sector entities @if($showValue($six['pp_grants'] ?? null) !== '') : {{ $six['pp_grants'] }} @endif</div>
                            <div class="line-check">{{ $markValue($six['pp_umCommercialized_enabled'] ?? 0, $six['pp_umCommercialized'] ?? null) }} Number of utility models commercialized/adopted by communities, LGUs, independent enterprises @if($showValue($six['pp_umCommercialized'] ?? null) !== '') : {{ $six['pp_umCommercialized'] }} @endif</div>
                        </td>
                    </tr>

                    <tr>
                        <td class="category-cell">Products/Processes</td>
                        <td class="v-top">
                            <div class="line-check">{{ $markValue($six['prod_rdIdeation_enabled'] ?? 0, $six['prod_rdIdeation'] ?? null) }} R&amp;D Ideation informed by industry, consumer, community, or market needs @if($showValue($six['prod_rdIdeation'] ?? null) !== '') : {!! $six['prod_rdIdeation'] !!} @endif</div>
                            <div class="line-check">
                                {{ $markValue(
                                    ($six['prod_trl1_enabled'] ?? 0) || ($six['prod_trl2_enabled'] ?? 0) || ($six['prod_trl3_enabled'] ?? 0) || ($six['prod_trl4_enabled'] ?? 0) || ($six['prod_trl5_enabled'] ?? 0) || ($six['prod_trl6_enabled'] ?? 0) || ($six['prod_trl7_enabled'] ?? 0) || ($six['prod_trl8_enabled'] ?? 0) || ($six['prod_trl9_enabled'] ?? 0),
                                    ($six['prod_trl1'] ?? null) ?? ($six['prod_trl2'] ?? null)
                                ) }}
                                Technology Readiness / TRL
                                @php
                                    $trlValues = [];
                                    for ($t = 1; $t <= 9; $t++) {
                                        if (!empty($six['prod_trl' . $t])) {
                                            $trlValues[] = 'TRL ' . $t . ': ' . $six['prod_trl' . $t];
                                        }
                                    }
                                @endphp
                                @if(count($trlValues)) : {{ implode(', ', $trlValues) }} @endif
                            </div>
                            <div class="line-check">{{ $markValue($six['prod_rdTechtransfer_enabled'] ?? 0, $six['prod_rdTechtransfer'] ?? null) }} R&amp;D leading to technology transfer @if($showValue($six['prod_rdTechtransfer'] ?? null) !== '') : {{ $six['prod_rdTechtransfer'] }} @endif</div>
                            <div class="line-check">{{ $markValue($six['prod_rdExtension_enabled'] ?? 0, $six['prod_rdExtension'] ?? null) }} R&amp;D leading to extension / diffusion / skills transfer @if($showValue($six['prod_rdExtension'] ?? null) !== '') : {{ $six['prod_rdExtension'] }} @endif</div>
                            <div class="line-check">{{ $markValue($six['prod_integrated_enabled'] ?? 0, $six['prod_integrated'] ?? null) }} Integrated and used market/customer/user/trade/system requirement information in the R&amp;D @if($showValue($six['prod_integrated'] ?? null) !== '') : {{ $six['prod_integrated'] }} @endif</div>
                            <div class="line-check">{{ $markValue($six['prod_canvasDev_enabled'] ?? 0, $six['prod_canvasDev'] ?? null) }} Business canvas developed @if($showValue($six['prod_canvasDev'] ?? null) !== '') : {{ $six['prod_canvasDev'] }} @endif</div>
                            <div class="line-check">{{ $markValue($six['prod_rdCommercialized_enabled'] ?? 0, $six['prod_rdCommercialized'] ?? null) }} R&amp;D product is commercialized @if($showValue($six['prod_rdCommercialized'] ?? null) !== '') : {{ $six['prod_rdCommercialized'] }} @endif</div>
                        </td>

                        <td class="category-cell">Policies</td>
                        <td class="v-top">
                            <div class="line-check">{{ $markValue($six['pol_policies_enabled'] ?? 0, $six['pol_policies'] ?? null) }} Number of policies, policy recommendations, local and national legislative bills developed, filed, and passed @if($showValue($six['pol_policies'] ?? null) !== '') : {{ $six['pol_policies'] }} @endif</div>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>

        <!-- (13) -->
        <tr>
            <td class="section-head">(13) TARGET BENEFICIARIES</td>
        </tr>
        <tr>
            <td>
                <div class="richtext">{!! $filledHtml(data_get($details, 'beneficiaries')) !!}</div>
            </td>
        </tr>

        <!-- (14) -->
        <tr>
            <td class="section-head">(14) SUSTAINABILITY PLAN</td>
        </tr>
        <tr>
            <td>
                <div class="richtext">{!! $filledHtml(data_get($details, 'sustainability')) !!}</div>
            </td>
        </tr>
    </table>
</div>

<div class="page-break"></div>

<div class="page">
    <table class="form-table compact">
        <!-- (15) -->
        <tr>
            <td class="section-head">(15) GENDER AND DEVELOPMENT (GAD) SCORE <span class="tight-note">(refer to the attached GAD checklist)</span></td>
        </tr>
        <tr>
            <td>{{ data_get($details, 'gad_score', '—') }}</td>
        </tr>

        <!-- (16) -->
        <tr>
            <td class="section-head">(16) LIMITATIONS OF THE PROJECT</td>
        </tr>
        <tr>
            <td>
                <div class="richtext">{!! $filledHtml(data_get($details, 'limitations')) !!}</div>
            </td>
        </tr>

        <!-- (17) -->
        <tr>
            <td class="section-head">(17) LIST OF RISKS AND ASSUMPTIONS RISK MANAGEMENT PLAN <span class="tight-note">(List possible risks and assumptions in attaining target outputs/objectives.)</span></td>
        </tr>
        <tr>
            <td>
                <div class="richtext">{!! $filledHtml(data_get($details, 'risks_assumptions')) !!}</div>
            </td>
        </tr>

        <!-- (18) -->
        <tr>
            <td class="section-head">(18) LITERATURE CITED</td>
        </tr>
        <tr>
            <td>
                <div class="richtext">{!! $filledHtml(data_get($details, 'literature_cited')) !!}</div>
            </td>
        </tr>

        <!-- (19) -->
        <tr>
            <td class="section-head">(19) PERSONNEL REQUIREMENT</td>
        </tr>
        <tr>
            <td style="padding:0;">
                <table class="inner-table compact">
                    <tr>
                        <th style="width:45%;">Position</th>
                        <th style="width:20%;">Percent Time Devoted to the Project</th>
                        <th style="width:35%;">Responsibilities</th>
                    </tr>
                    @forelse($teamMembers as $member)
                        <tr>
                            <td>{{ str_replace('+', ' ', $member['name'] ?? '—') }}</td>
                            <td></td>
                            <td>{{ str_replace('+', ' ', ($member['role'] ?? ($member['expertise'] ?? '—'))) }}</td>
                        </tr>
                    @empty
                        @for($i = 0; $i < 3; $i++)
                            <tr>
                                <td>&nbsp;</td>
                                <td></td>
                                <td></td>
                            </tr>
                        @endfor
                    @endforelse
                </table>
            </td>
        </tr>

        <!-- (20) -->
        <tr>
            <td class="section-head">(20) BUDGET BY IMPLEMENTING AGENCY</td>
        </tr>
        <tr>
            <td style="padding:0;">
                <table class="inner-table compact">
                    <tr>
                        <th style="width:50%;">IMPLEMENTING AGENCY</th>
                        <th style="width:15%;">PS</th>
                        <th style="width:8%;">MOOE</th>
                        <th style="width:6%;">EO</th>
                        <th style="width:21%;">Total</th>
                    </tr>
                    @forelse($budgetRows as $row)
                        <tr>
                            <td>{{ $row['label'] }}</td>
                            <td class="text-center">{{ number_format($row['ps'], 2) }}</td>
                            <td class="text-center">{{ number_format($row['mooe'], 2) }}</td>
                            <td class="text-center">{{ number_format($row['eo'], 2) }}</td>
                            <td class="text-center">{{ number_format($row['total'], 2) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td>Year 1</td>
                            <td></td>
                            <td></td>
                            <td></td>
                            <td></td>
                        </tr>
                        <tr>
                            <td>Year 2</td>
                            <td></td>
                            <td></td>
                            <td></td>
                            <td></td>
                        </tr>
                        <tr>
                            <td>Year n</td>
                            <td></td>
                            <td></td>
                            <td></td>
                            <td></td>
                        </tr>
                    @endforelse
                    <tr>
                        <td class="text-center"><strong>TOTAL</strong></td>
                        <td colspan="3"></td>
                        <td class="text-center"><strong>{{ number_format((float) data_get($libBudgetTotals, 'grand_total', 0), 2) }}</strong></td>
                    </tr>
                </table>
            </td>
        </tr>

        <!-- (21) -->
        <tr>
            <td class="section-head">(21) OTHER ONGOING PROJECTS BEING HANDLED BY THE PROJECT LEADER: ____ <span class="tight-note">(number)</span></td>
        </tr>
        <tr>
            <td style="padding:0;">
                <table class="inner-table compact">
                    <tr>
                        <th style="width:55%;">Title of the Project</th>
                        <th style="width:15%;">Funding Agency</th>
                        <th style="width:30%;">Involvement in the Project</th>
                    </tr>
                    @for($i = 0; $i < 4; $i++)
                        <tr>
                            <td>&nbsp;</td>
                            <td></td>
                            <td></td>
                        </tr>
                    @endfor
                </table>
            </td>
        </tr>

        <!-- (22) -->
        <tr>
            <td class="section-head">(22) OTHER SUPPORTING DOCUMENTS <span class="tight-note">(Please refer to page 2 for the additional necessary documents.)</span></td>
        </tr>
    </table>

    <div class="certification">
        I hereby certify the truth of the foregoing and have no pending financial and/or technical obligations from the DOST and its attached Agencies. I further certify that the programs/projects being handled is within the prescribed number as stipulated in the DOST-GIA Guidelines. Any willful omission/false statement shall be a basis of disapproval and cancellation of the project.
    </div>

    <table class="form-table compact signature-table" style="margin-top:10px;">
        <tr>
            <th style="width:18%;"></th>
            <th style="width:37%;">SUBMITTED BY (Project Leader)</th>
            <th style="width:45%;">ENDORSED BY (Head of the Agency)</th>
        </tr>
        <tr>
            <td>Signature</td>
            <td></td>
            <td></td>
        </tr>
        <tr>
            <td>Printed Name</td>
            <td>{{ $leaderName }}</td>
            <td></td>
        </tr>
        <tr>
            <td>Designation/Title</td>
            <td></td>
            <td></td>
        </tr>
        <tr>
            <td>Date</td>
            <td></td>
            <td></td>
        </tr>
    </table>

    <div class="footer-note">Note: See guidelines/definitions at the back</div>

    <div class="footer-title">
        DOST Form 4.A. (for Basic/Applied Research)<br>
        DETAILED R &amp; D PROJECT PROPOSAL
    </div>
    <div class="page-break"></div>

<div class="instructions-page">
    <div class="instructions-title">
        DOST Form 4.A. (for Basic/Applied Research)<br>
        DETAILED R &amp; D PROJECT PROPOSAL
    </div>

    <div class="instructions-section-title">I. General Instruction:</div>
    <p>
        Submit through the DOST Project Management Information System (DPMIS),
        http://dpmisv2.dost.gov.ph, the detailed R&amp;D proposal for the component project together with the detailed proposal of the whole Program, project workplan, line-item budget (LIB), 1-page curriculum vitae of the Project Leader, and Certificate of Incorporation or DTI Registration (if applicable) and other applicable supporting documents required under item II.23 below. Also, submit four (4) copies of the proposal together with its supporting documents. Use Arial font, 11 font size.
    </p>

    <div class="instructions-section-title">II. Operational Definition of Terms:</div>
    <ol>
        <li>
            <strong>Title</strong> - the identification of the Program and the component projects.
            <br><br>
            <strong>Project</strong> - refers to the basic unit in the investigation of specific S&amp;T problem/s with predetermined objective/s to be accomplished within a specific time frame.
            <br><br>
            <strong>Project Leader</strong> - refers to a project’s principal researcher/implementer.
            <br><br>
            <strong>Project Duration</strong> - refers to the grant period or timeframe that covers the approved start and completion dates of the project, and the number of months the project will be implemented.
            <br><br>
            <strong>Implementing Agency</strong> - the primary organization involved in the execution of a program/project which can be a public or private entity.
        </li>

        <li><strong>Cooperating Agency/ies</strong> - refers to the agency/ies that support/s the project by participating in its implementation as collaborator, co-grantor, committed adopter of resulting technology, or potential investor in technology development or through other similar means.</li>

        <li><strong>Site/s of Implementation</strong> - location/s where the project will be conducted. Indicate the barangay, municipality, district, province, region, and country.</li>

        <li><strong>Researcher Category</strong> – refer to Annex A for definition.</li>

        <li>
            <strong>Type of Research</strong> - indicates whether the project is basic or applied in a specific sector.
            <br><br>
            <strong>Basic research</strong> - is an experimental or theoretical work undertaken primarily to acquire new knowledge of the underlying foundations of phenomena and observable facts, without any particular or specific application or use in view.
            <br><br>
            <strong>Applied research</strong> - is an investigation undertaken in order to utilize data/information gathered from fundamental/basic researches or to acquire new knowledge directed primarily towards a specific practical aim or objective with direct benefit to society.
        </li>

        <li><strong>DOST Pillar and DOST Strategic Program</strong> – refer to Annex B for the DOST Strategic Plan.</li>

        <li><strong>R&amp;D Priority Areas</strong> - refer to Annex C for the definitions and sub R&amp;D categories.</li>

        <li>
            <strong>R&amp;D Priority Area and Program</strong> - based on the Harmonized National R&amp;D Agenda 2017-2022, indicates which R&amp;D agenda the project can be categorized in: Agriculture, Aquaculture and Natural Resources; Health; Industry, Energy, and Emerging Technology; Disaster Risk Reduction and Climate Change Adaptation; and Basic Research. Indicate also the specific Commodity/Sector, whether crops, livestock, forestry, agricultural resources or socio-economics; fisheries or aquatic resources; biotechnical, pharmaceutical, or health services; biotechnology, information technology, material science, photonics or space technology; industry, energy, utilities or infrastructure.

            <strong>Sustainable Development Goal (SDG) Addressed</strong> - indicates which among the 17 SDGs adopted by the United Nations Members States are addressed by the project
        </li>

        <li><strong>Executive Summary</strong> - briefly discusses what the whole proposal is about.</li>

        <li>
            <strong>Introduction</strong> - a formally written declaration of the project and its idea and context to explain the goals and objectives to be reached and other relevant information that explains the need for the project and aims to describe the amount of work planned for implementation; refers to a simple explanation or depiction of the project that can be used as communication material.

            <ol>
                <li>
                    <strong>Rationale</strong> - brief analysis of the problems identified related to the project
                    <div class="sub-item">
                        <strong>Significance</strong> - refers to the alignment to national S&amp;T priorities, strategic relevance to national development and sensitivity to Philippine political context, culture, tradition and gender and development.
                    </div>
                </li>

                <li>
                    <strong>Scientific Basis</strong> - other scientific findings, conclusions or assumptions used as justification for the research
                    <div class="sub-item">
                        <strong>Theoretical Framework</strong> - the structure that summarizes concepts and theories that serve as basis for the data analysis and interpretation of the research data.
                    </div>
                </li>

                <li>
                    <strong>Objectives</strong> - statements of the general and specific purposes to address the problem areas of the project.
                </li>
            </ol>
        </li>

        <li><strong>Review of Literature</strong> - refers to the following: (a) related researches that have been conducted, state-of-the-art or current technologies from which the project will take off; (b) scientific/technical merit; (c) results of related research conducted by the same Project Leader, if any; (d) Prior Art Search, and; (e) other relevant materials.  </li>

        <li><strong>Methodology</strong> - discusses the following: (a) variables or parameters to be measured and evaluated or analyzed; (b) treatments to be used and their layout; (c) experimental procedures and design; (d) statistical analysis; (e) evaluation method and observations to be made, strategies for implementation (Conceptual/Analytical framework).  </li>

        <li><strong>Technology Roadmap</strong> (if applicable) - a visual document that communicates the plan for technology.  It is a flexible planning technique to support strategic and long-range planning by matching short- and long-term goals to specific technology solutions.</li>

        <li><strong>Expected Outputs (6Ps)</strong> - deliverables of the project based on the 6Ps metrics (Publication, Patent/Intellectual Property, Product, People Service, Place and Partnership, and Policy). Refer to Annex D for the list and definition of terms for each indicator.</li>

        <li>
            <strong>Potential Outcomes</strong>
            <div class="sub-item">
                <strong>Social Impact</strong> - refers to the effect or influence of the project to the reinforcement of social ties and building of local communities.
            </div>
            <div class="sub-item">
                <strong>Economic Impact</strong> - refers to the effect or influence of the project to the commercialization of its products and services, improvement of the competitiveness of the private sector, and local, regional, and national economic development.
            </div>
        </li>

        <li><strong>Target Beneficiaries</strong> - refers to groups/persons who will be positively affected by the conduct of the project.</li>

        <li><strong>Sustainability Plan</strong> - refers to the continuity of the project or how it shall be operated amidst financial, social, and environmental risks.</li>

        <li><strong>Gender and Development (GAD) Score</strong> - - refers to the result of accomplishing GAD checklists (for project monitoring and evaluation/project management and implementation) to highlight the contribution of the project in the achievement of the objectives of Republic Act 7192, “Women in Development and Nation Building Act,” interpreted as gender-responsive, gender-sensitive, has promising GAD concepts, or GAD is invisible.</li>

        <li><strong>Limitations of the Project</strong> - refer to restrictions or constraints in the conduct of the project.</li>

        <li><strong>Risk</strong> - refers to an uncertain event or condition that has a negative effect on the project. <strong>Assumption</strong> - refers to an event or circumstance that will lead to the success of the project.</li>

        <li><strong>Literature Cited</strong> - an alphabetical list of reference materials reviewed. Use standard citation format.</li>

        <li><strong>Personnel Requirement</strong> - details on the position of personnel to be involved in the project, percent time devoted, and responsibilities.</li>

        <li><strong>Budget by Implementing Agency</strong> - personnel services (PS), maintenance and other operating expenses (MOOE), and equipment outlay (EO) requirement of the project by implementing agency for Year 1 and for the whole duration of the project. Please refer to the DOST-GIA Guidelines for the details (Section IV.C.2 of DOST Memorandum Circular (M.C.) 003, s. 2025).
        <strong>a.	PS</strong> - total requirement for wages, salaries, honoraria, additional hire and other personnel benefits.
        <strong>b.	MOOE</strong> - total requirement for supplies and materials, travel expenses, communication, and other services.
        <strong>c.	CO</strong> - total requirement for facilities and equipment needed by the Program.
    
        </li>

        <li><strong>Other Ongoing Projects Being Handled by the Project Leader</strong> - - list of ongoing projects being handled by the Project Leader funded by the DOST-GIA Program and other sources, and the accompanying responsibilities relevant to the project.</li>

        <li>
            <strong>Other Supporting Documents Required</strong> -
            (as stated in Section IV.C of DOST M.C. No. 003, Series of 2025 – Guidelines for the Grants-In-Aid (GIA) Program of the Department of Science and Technology (DOST) and its Agencies):

            <ol class="alpha-list">
                <li>
                    Detailed breakdown of the required fund assistance to indicate the counterpart of the proponent and other fund sources including letter/s of commitment from the implementing, collaborating and coordinating agency/entity/ies;<sup>1</sup>
                </li>
                <li>
                    A counterpart fund, in kind and/or in cash, shall be required from the implementing agency/entity as one of the application requirements. All projects must have a minimum of 15% counterpart contribution except for projects involving public good;<sup>1</sup>
                </li>
                <li>
                    Curriculum Vitae or Personal Data Sheet (PDS) of Project Leader and other co-researchers/implementers. The service record may be requested if needed;<sup>1</sup>
                </li>
                <li>
                    Clearance from the DOST or the Funding Agency (e.g., DOST Councils) on previously funded completed projects handled by the Project Leader;<sup>1</sup>
                </li>
                <li>
                    Approval from the institution’s ethics review board for research involving human subjects or in the case of animal subjects, approval from the Bureau of Animal Industry (BAI) (for PCAARRD- and PCHRD-monitored projects);
                </li>
                <li>
                    Clearance from the DOST Biosafety Committee (DOST-BC) shall be required for research proposals involving the use of GMOs under contained use (i.e., experiments done in laboratories, screen house, greenhouse). For projects other than contained use, they shall be referred to the appropriate agency. The DOST Sectoral Councils, after determination as to whether or not the proposal has biosafety implications, shall endorse the same to the DOST-BC in accordance with the prescribed format under Annex 3 of the Philippine Biosafety Guidelines for Contained Use of Genetically Modified Organisms (Series of 2014) (if applicable); and
                </li>
                <li>
                    For private non-profit/non-government/people’s organizations and startups:
                    <ol class="roman-list">
                        <li>
                            Up-to-date Securities and Exchange Commission (SEC) registration, or Department of Trade and Industry (DTI) registration, or Cooperative Development Authority (CDA) registration certificate, or other authenticated copy of latest Articles of Cooperation and other related legal documents;
                        </li>
                        <li>Co-signers Statement (if applicable);</li>
                        <li>Copy of latest Income Tax Return;</li>
                        <li>Mayor’s permit where the business is located;</li>
                        <li>
                            Audited Financial Statements for the past three (3) years preceding the date of project implementation or, in the case of those with operation of less than 3 years, for the years in operation and proof of previous implementation of similar projects (or in the case of startups, at least for one (1) year);
                        </li>
                        <li>
                            Document showing that NGO/PO has equity to 20 percent of the total project cost, which shall be in the form of labor, land for the project site, facilities, equipment and the like, to be used in the project;
                        </li>
                        <li>Disclosure of other related business, if any;</li>
                        <li>
                            List and/or photographs of similar projects previously completed, if any, indicating the source of funds for implementation;
                        </li>
                        <li>
                            Sworn affidavit of secretary of the NGO/PO that none of its incorporators, organizers, directors, or officers is an agent of or related by consanguinity or affinity up to the fourth civil degree to the official of the agency authorized to process and/or approve the proposed MOA and release of funds;
                        </li>
                    </ol>
                </li>
                <li>
                    For CSOs, compliance to regulations as required by the General Appropriations Act (GAA) pertaining to fund transfers to Civil Society Organizations (CSOs); and
                </li>
                <li>
                    For foundations, DOST certification as accredited by the Science and Technology Foundation Unit.
                </li>
            </ol>

            <div class="footnote"><sup>1</sup> required of all proposals</div>
        </li>
    </ol>
</div>
<div class="page-break"></div>

<div class="page">
    <div style="margin: 24px 0 10px 50px; font-size: 10px; font-weight: 700;">
        III. Criteria for Evaluation:
    </div>

    <div style="margin: 0 0 12px 90px; font-size: 10px; font-weight: 700;">
        A.&nbsp;&nbsp; Criteria for Evaluating Proposals
    </div>

     <table class="form-table compact" style="width: 78%; margin-left: 50px; margin-bottom: 16px;">
        <tr>
            <th style="width: 28%;">Criterion</th>
            <th>Definition</th>
        </tr>
        <tr>
            <td>Relevance or Significance</td>
            <td>
                Aligned to national S&amp;T priorities, strategic relevance to national development and
                sensitivity to Philippine political context, culture, tradition and gender and development
            </td>
        </tr>
        <tr>
            <td>Technical / Scientific Merit</td>
            <td>
                Sound scientific basis to generate new knowledge or apply existing knowledge in an innovative manner
            </td>
        </tr>
        <tr>
            <td>Budget Appropriateness</td>
            <td>
                The proposed budget is commensurate to the proposed work plan and deliverables.
            </td>
        </tr>
        <tr>
            <td>Competence of Proponent</td>
            <td>
                Proponent’s expertise is relevant to the proposal and with proven competence to implement,
                manage and complete R&amp;D programs/projects within the approved duration and budget.
            </td>
        </tr>
    </table>

     <div style="margin: 0 0 12px 90px; font-size: 10px; font-weight: 700;">
        B.&nbsp;&nbsp; Governing Council / Board and EXECOM’s Evaluation Criteria
    </div>

     <table class="form-table compact" style="width: 78%; margin-left: 50px; margin-bottom: 16px;">
        <tr>
            <th style="width: 30%;">Criteria</th>
            <th style="width: 60%;">Indicators</th>
            <th style="width: 10%;">Raw<br>Score</th>
        </tr>

        <tr>
            <td rowspan="4" style="vertical-align: top;">A. Soundness of Proposal<br>(20%)</td>
            <td>R&amp;D addresses relevant sectoral need (applicable to pressing concern)</td>
            <td class="text-center">5</td>
        </tr>
        <tr>
            <td>Solution provided is most effective (compared to other proposed solutions)</td>
            <td class="text-center">5</td>
        </tr>
        <tr>
            <td>Proposed budget is reasonable (project is not expensive vis-a-vis output)</td>
            <td class="text-center">5</td>
        </tr>
        <tr>
            <td>Work plan is doable in a given timeframe</td>
            <td class="text-center">5</td>
        </tr>

        <tr>
            <td rowspan="4" style="vertical-align: top;">B. Suitability of Output<br>(30%)</td>
            <td>R&amp;D output is cost-effective (cost is competitive in relation to new or existing products or process)</td>
            <td class="text-center">5</td>
        </tr>
        <tr>
            <td>Has identified partners to adopt the technology (with letter of support from the head of the company)</td>
            <td class="text-center">5</td>
        </tr>
        <tr>
            <td>Output can be commercialized (through an existing manufacturer, spin-off or start-up company)</td>
            <td class="text-center">5</td>
        </tr>
        <tr>
            <td>R&amp;D utilization is timely (output should not be overtaken by other solutions)</td>
            <td class="text-center">5</td>
        </tr>

        <tr>
            <td rowspan="4" style="vertical-align: top;">C. Significance of Outcome<br>(30%)</td>
            <td>Economic: increase in productivity, increase in income, new jobs generated, high return of investment (ROI)</td>
            <td class="text-center">5</td>
        </tr>
        <tr>
            <td>Social: working partnerships established, training opportunities provided, policies adopted, increased access to basic services (i.e., food, health, education); political, cultural, gender sensitivity and inclusivity</td>
            <td class="text-center">5</td>
        </tr>
        <tr>
            <td>Environment: enhanced environmental health standards, no adverse effect to the environment</td>
            <td class="text-center">5</td>
        </tr>
        <tr>
            <td>Sustainability: sustainability mechanisms established in terms of institutional, financial and human resources capability (submission of a new proposal to sustain a completed or ongoing proposal does not constitute sustainability of the project)</td>
            <td class="text-center">5</td>
        </tr>

        <tr>
            <td rowspan="4" style="vertical-align: top;">D. Competence of Proponent<br>(20%)</td>
            <td>Proponent's expertise aligned with the proposal</td>
            <td class="text-center">5</td>
        </tr>
        <tr>
            <td>Collaboration with relevant agencies and/or industry partners</td>
            <td class="text-center">5</td>
        </tr>
        <tr>
            <td>Thorough understanding of the proposal's deliverables</td>
            <td class="text-center">5</td>
        </tr>
        <tr>
            <td>DOST has good experience with the proponent</td>
            <td class="text-center">5</td>
        </tr>
    </table>
    <div style="width: 78%; margin: 10px 0 0 50px; text-align: right; font-size: 10px; font-weight: 700;">
        C.&nbsp;&nbsp; Additional Criteria on Gender and Development (GAD)
    </div>
</div>
</div>
</body>
</html>
