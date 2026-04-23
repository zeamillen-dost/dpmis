<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>{{ data_get($submission, 'proposal_code', 'RD Program') }}</title>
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

        .doc-title {
            text-align: center;
            margin-bottom: 6px;
            line-height: 1.1;
        }

        .doc-title .small {
            font-size: 9px;
        }

        .doc-title .main {
            font-size: 10px;
            font-weight: 700;
        }

        .doc-title .sub {
            font-size: 9px;
            font-weight: 700;
        }

        .doc-title .note {
            font-size: 9px;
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
            margin: 0;
            font-size: 9px;
            line-height: 1.08;
        }

        .indent {
            margin-left: 26px;
        }

        .indent2 {
            margin-left: 40px;
        }

        .text-center {
            text-align: center;
        }

        .text-right {
            text-align: right;
        }

        .richtext {
            min-height: 16px;
        }

        .richtext p {
            margin: 0 0 2px;
        }

        .richtext ul,
        .richtext ol {
            margin: 0 0 2px 14px;
            padding: 0;
        }

        .blank-row td {
            height: 16px;
        }

        .program-section-title {
            font-size: 11px;
            font-weight: 700;
            margin: 0 0 4px 0;
        }

        .small-note {
            font-size: 8px;
            font-weight: 400;
        }

        .program-guidelines {
    width: 194mm;
    margin: 0 auto;
    font-size: 10px;
    line-height: 1.15;
}

.program-guidelines-title {
    text-align: center;
    margin-bottom: 10px;
    line-height: 1.15;
}

.program-guidelines-title .small {
    font-size: 10px;
}

.program-guidelines-title .main {
    font-size: 10px;
    font-weight: 700;
}

.program-guidelines-section {
    font-weight: 700;
    margin: 8px 0 4px 0;
}

.program-guidelines-row {
    display: table;
    width: 100%;
    margin: 0 0 6px 0;
}

.program-guidelines-no {
    display: table-cell;
    width: 22px;
    vertical-align: top;
    font-weight: 700;
}

.program-guidelines-body {
    display: table-cell;
    vertical-align: top;
    text-align: justify;
}

.program-subline {
    margin: 6px 0 0 18px;
    text-align: justify;
}

.program-subline2 {
    margin: 4px 0 0 36px;
    text-align: justify;
}

    </style>
</head>
<body>
@php
    $details = $submission['details'] ?? [];

    $cleanText = function ($value) {
        $value = str_replace('+', ' ', (string) $value);
        $value = preg_replace('/\s+/', ' ', $value);
        return trim($value);
    };

    $filledHtml = function ($value) {
        $plain = trim(strip_tags((string) ($value ?? '')));
        return $plain !== '' ? $value : '&nbsp;';
    };

    $formatDate = function ($date) {
        if (!$date) return '';
        try {
            return \Carbon\Carbon::parse($date)->format('F d, Y');
        } catch (\Throwable $e) {
            return $date;
        }
    };

    $durationMonths = function ($start, $end) {
        if (!$start || !$end) return '';
        try {
            $s = \Carbon\Carbon::parse($start);
            $e = \Carbon\Carbon::parse($end);
            return $s->diffInMonths($e);
        } catch (\Throwable $e) {
            return '';
        }
    };

    $money = function ($value) {
        $num = (float) ($value ?? 0);
        return $num > 0 ? number_format($num, 2) : '';
    };

    $programTitle = $cleanText(data_get($submission, 'public_title', data_get($submission, 'program_title', '')));
    $programLeader = $cleanText(data_get($submission, 'project_leader', ''));

    $leaderGender = data_get($submission, 'project_leader_gender')
        ?? data_get($submission, 'gender')
        ?? data_get($details, 'project_leader_gender')
        ?? data_get($details, 'gender')
        ?? data_get($projectTeamMembers, '0.gender')
        ?? '';

    $leaderGender = $cleanText($leaderGender);
    $leaderDisplay = trim($programLeader . ($leaderGender !== '' ? ' / ' . $leaderGender : ''));

    $implementingAgency = $cleanText(data_get($submission, 'implementing_agency_title', ''));
    $agencyAddress = $cleanText(data_get($details, 'other_implementing_agency', ''));

    $programStartDate = $formatDate(data_get($details, 'target_start_date'));
    $programEndDate = $formatDate(data_get($details, 'target_completion_date'));
    $programDuration = $durationMonths(data_get($details, 'target_start_date'), data_get($details, 'target_completion_date'));

    $componentList = collect($componentProjects ?? [])->map(function ($component) use ($cleanText, $formatDate, $durationMonths) {
        $start = data_get($component, 'target_start_date', data_get($component, 'start_date'));
        $end = data_get($component, 'target_completion_date', data_get($component, 'end_date'));

        return [
            'title' => $cleanText(data_get($component, 'title', data_get($component, 'public_title', ''))),
            'duration' => $durationMonths($start, $end),
            'start_date' => $formatDate($start),
            'end_date' => $formatDate($end),
        ];
    })->values();

    $programBudgetTotal = (float) data_get($libBudgetTotals, 'grand_total', 0);
    $dostFundTotal = (float) data_get($libBudgetTotals, 'dost_total', 0);
    $counterpartFundTotal = (float) data_get($libBudgetTotals, 'counterpart_total', 0);

    $discussionText = data_get($details, 'discussion', data_get($details, 'discussions', ''));
    $gadScore = $cleanText(data_get($details, 'gad_score', ''));
    $fullTimePersonnel = data_get($details, 'full_time_personnel', '');
$partTimePersonnel = data_get($details, 'part_time_personnel', '');

$totalPersonnel = ($fullTimePersonnel !== '' || $partTimePersonnel !== '')
    ? ((int) $fullTimePersonnel + (int) $partTimePersonnel)
    : '';

$programEquipments = collect($programEquipments ?? data_get($details, 'program_equipments', []))->values();

$ongoingPrograms = collect($ongoingPrograms ?? data_get($details, 'ongoing_programs', []))->values();



@endphp

<div class="screen-only">
    <button onclick="window.print()">Print / Save as PDF</button>
</div>

<div class="page">
    <div class="doc-title">
        <div class="small">DOST-GIA Form 3</div>
        <div class="main">DETAILED RESEARCH &amp; DEVELOPMENT PROGRAM PROPOSAL</div>
        <div class="sub">(For the Whole Program)</div>
        <div class="note">(To be accomplished by the researcher)</div>
    </div>

    <table class="form-table compact">
        <tr>
            <td>
                <div class="program-section-title">(1) PROGRAM PROFILE</div>

                <div class="inline-field">Program Title: {{ $programTitle }}</div>
                <div class="inline-field">Program Leader/Sex: {{ $leaderDisplay }}</div>
                <div class="inline-field">Program Duration (number of months): {{ $programDuration }}</div>
                <div class="inline-field indent">Program Start Date: {{ $programStartDate }}</div>
                <div class="inline-field indent">Program End Date: {{ $programEndDate }}</div>

                <div class="inline-field">
                    Implementing Agency
                    <span class="section-note">(Name of University-College-Institute, Department/Organization or Company):</span>
                    {{ $implementingAgency }}
                </div>

                <div class="inline-field">
                    Address/Telephone/Fax/Email
                    <span class="section-note">(Barangay, Municipality, District, Province, Region):</span>
                    {{ $agencyAddress }}
                </div>

                <table class="inner-table compact" style="margin-top:4px;">
                    <thead>
                        <tr>
                            <th style="width:48%;">Title of Component Projects:</th>
                            <th style="width:22%;">Project Duration<br>(number of months):</th>
                            <th style="width:15%;">Project<br>Start Date:</th>
                            <th style="width:15%;">Project<br>End Date:</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($componentList as $index => $component)
                            <tr>
                                <td>{{ ($index + 1) . '. ' . ($component['title'] ?: '') }}</td>
                                <td class="text-center">{{ $component['duration'] }}</td>
                                <td class="text-center">{{ $component['start_date'] }}</td>
                                <td class="text-center">{{ $component['end_date'] }}</td>
                            </tr>
                        @empty
                            <tr class="blank-row">
                                <td>1.</td>
                                <td></td>
                                <td></td>
                                <td></td>
                            </tr>
                            <tr class="blank-row">
                                <td>2.</td>
                                <td></td>
                                <td></td>
                                <td></td>
                            </tr>
                            <tr class="blank-row">
                                <td>n.</td>
                                <td></td>
                                <td></td>
                                <td></td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </td>
        </tr>

        <tr>
            <td>
                <div class="program-section-title">
                    (2) PROGRAM SUMMARY
                    <span class="small-note">(Not to exceed two (2) pages)</span>
                </div>

                <div class="inline-field">Objectives of the Program:</div>
                <div class="inline-field indent">General</div>
                <div class="richtext indent2">{!! $filledHtml(data_get($details, 'objectives')) !!}</div>

                <div class="inline-field indent">Specific</div>
                <div class="richtext indent2">{!! $filledHtml(data_get($details, 'specific_objectives')) !!}</div>

                <div class="inline-field" style="margin-top:6px;">
                    Significance/Impact to knowledge advancement and to the society:
                </div>
                <div class="richtext indent">{!! $filledHtml(data_get($details, 'rationale')) !!}</div>

                <div class="inline-field" style="margin-top:6px;">Methodology:</div>
                <div class="richtext indent">{!! $filledHtml(data_get($details, 'methodology')) !!}</div>

                <div class="inline-field" style="margin-top:6px;">
                    Conceptual Framework (how the projects are interrelated)
                </div>
                <div class="richtext indent">{!! $filledHtml(data_get($details, 'scientific_framework')) !!}</div>

                <div class="inline-field" style="margin-top:6px;">
                    Discussion of possible complementation or utilization of related DOST-GIA funded Programs/projects previously handled by the same Program Leader (if any)
                </div>
                <div class="richtext indent">{!! $filledHtml($discussionText) !!}</div>

                <div class="inline-field" style="margin-top:6px;">
                    Gender Sensitivity/Responsiveness [based on the Harmonized Gender and Development Guidelines (HGDG)]. See attached GAD Checklist. Indicate the GAD score of component projects.
                </div>
                <div class="richtext indent">
                    {!! $filledHtml($gadScore !== '' ? 'GAD Score: ' . e($gadScore) : '') !!}
                </div>
            </td>
        </tr>

        <tr>
            <td>
                <div class="program-section-title">
                    (3) BUDGET SUMMARY FOR THE WHOLE PROGRAM
                    <span class="small-note">(include Counterpart Funds)</span>
                </div>

                <div class="inline-field"><strong>Total Budget:</strong></div>
                <table class="inner-table compact" style="margin-top:2px;">
                    <tr>
                        <th style="width:22%;">SOURCE OF FUND</th>
                        <th style="width:18%;">PS</th>
                        <th style="width:18%;">MOOE</th>
                        <th style="width:18%;">EO</th>
                        <th style="width:24%;">TOTAL</th>
                    </tr>
                    <tr>
                        <td class="text-center">DOST</td>
                        <td></td>
                        <td></td>
                        <td></td>
                        <td class="text-center">{{ $money($dostFundTotal) }}</td>
                    </tr>
                    <tr>
                        <td class="text-center">Counterpart Fund</td>
                        <td></td>
                        <td></td>
                        <td></td>
                        <td class="text-center">{{ $money($counterpartFundTotal) }}</td>
                    </tr>
                    <tr>
                        <td class="text-center"><strong>Total</strong></td>
                        <td></td>
                        <td></td>
                        <td></td>
                        <td class="text-center"><strong>{{ $money($programBudgetTotal) }}</strong></td>
                    </tr>
                </table>

                <div class="inline-field" style="margin-top:8px;"><strong>Y1 Budget:</strong></div>
                <table class="inner-table compact" style="margin-top:2px;">
                    <tr>
                        <th style="width:22%;">SOURCE OF FUND</th>
                        <th style="width:18%;">PS</th>
                        <th style="width:18%;">MOOE</th>
                        <th style="width:18%;">EO</th>
                        <th style="width:24%;">TOTAL</th>
                    </tr>
                    <tr>
                        <td class="text-center">DOST</td>
                        <td></td>
                        <td></td>
                        <td></td>
                        <td></td>
                    </tr>
                    <tr>
                        <td class="text-center">Counterpart Fund</td>
                        <td></td>
                        <td></td>
                        <td></td>
                        <td></td>
                    </tr>
                    <tr>
                        <td class="text-center"><strong>Total</strong></td>
                        <td></td>
                        <td></td>
                        <td></td>
                        <td></td>
                    </tr>
                </table>

                <div class="inline-field" style="margin-top:8px;"><strong>Yn Budget:</strong></div>
                <table class="inner-table compact" style="margin-top:2px;">
                    <tr>
                        <th style="width:22%;">SOURCE OF FUND</th>
                        <th style="width:18%;">PS</th>
                        <th style="width:18%;">MOOE</th>
                        <th style="width:18%;">EO</th>
                        <th style="width:24%;">TOTAL</th>
                    </tr>
                    <tr>
                        <td class="text-center">DOST</td>
                        <td></td>
                        <td></td>
                        <td></td>
                        <td></td>
                    </tr>
                    <tr>
                        <td class="text-center">Counterpart Fund</td>
                        <td></td>
                        <td></td>
                        <td></td>
                        <td></td>
                    </tr>
                    <tr>
                        <td class="text-center"><strong>Total</strong></td>
                        <td></td>
                        <td></td>
                        <td></td>
                        <td></td>
                    </tr>
                </table>
            </td>
        </tr>

                <!-- (4) NUMBER OF PERSONNEL REQUIREMENT -->
        <tr>
            <td>
                <div class="program-section-title">
                    (4) NUMBER OF PERSONNEL REQUIREMENT
                </div>

                <table class="inner-table compact">
                    <tr>
                        <th style="width:33.33%;">Full-time</th>
                        <th style="width:33.33%;">Part-Time</th>
                        <th style="width:33.33%;">Total</th>
                    </tr>
                    <tr>
                        <td class="text-center">{{ $fullTimePersonnel }}</td>
                        <td class="text-center">{{ $partTimePersonnel }}</td>
                        <td class="text-center">{{ $totalPersonnel }}</td>
                    </tr>
                </table>
            </td>
        </tr>

        <!-- (5) SUMMARY OF EQUIPMENT RELEVANT TO THE PROGRAM -->
        <tr>
            <td>
                <div class="program-section-title">
                    (5) SUMMARY OF EQUIPMENT RELEVANT TO THE PROGRAM
                    <span class="small-note">(include equipment as provided in the program line-item budget)</span>
                </div>

                <table class="inner-table compact">
                    <tr>
                        <th style="width:18%;">Name of Equipment</th>
                        <th style="width:18%;">Existing Equipment in the Implementing Agency (number)</th>
                        <th style="width:16%;">Existing Equipment from Other Collaborating Agency/ies (Local and Abroad) (number)</th>
                        <th style="width:16%;">To Be Purchased (number)</th>
                        <th style="width:32%;">Justification for the Purchase</th>
                    </tr>

                    @forelse($programEquipments as $equipment)
                        <tr>
                            <td>{{ $cleanText(data_get($equipment, 'equipment_name', data_get($equipment, 'name', ''))) }}</td>
                            <td class="text-center">{{ data_get($equipment, 'existing_implementing', data_get($equipment, 'existing_implementing_agency', '')) }}</td>
                            <td class="text-center">{{ data_get($equipment, 'existing_other', data_get($equipment, 'existing_other_agencies', '')) }}</td>
                            <td class="text-center">{{ data_get($equipment, 'to_be_purchased', data_get($equipment, 'purchase_qty', '')) }}</td>
                            <td>{{ $cleanText(data_get($equipment, 'justification', '')) }}</td>
                        </tr>
                    @empty
                        @for($i = 0; $i < 4; $i++)
                            <tr>
                                <td>&nbsp;</td>
                                <td></td>
                                <td></td>
                                <td></td>
                                <td></td>
                            </tr>
                        @endfor
                    @endforelse
                </table>
            </td>
        </tr>

        <!-- (6) OTHER ONGOING PROGRAMS -->
        <tr>
            <td>
                <div class="program-section-title">
                    (6) OTHER ONGOING PROGRAMS BEING HANDLED BY THE PROGRAM LEADER: ____ 
                    <span class="small-note">(number)</span>
                </div>

                <table class="inner-table compact">
                    <tr>
                        <th style="width:38%;">Title of the Program</th>
                        <th style="width:20%;">Implementation Period (mm/dd/yy)</th>
                        <th style="width:18%;">Funding Agency</th>
                        <th style="width:24%;">Involvement in the Program</th>
                    </tr>

                    @forelse($ongoingPrograms as $program)
                        <tr>
                            <td>{{ $cleanText(data_get($program, 'title', data_get($program, 'program_title', ''))) }}</td>
                            <td class="text-center">
                                {{ $cleanText(data_get($program, 'implementation_period', '')) }}
                            </td>
                            <td>{{ $cleanText(data_get($program, 'funding_agency', '')) }}</td>
                            <td>{{ $cleanText(data_get($program, 'involvement', '')) }}</td>
                        </tr>
                    @empty
                        @for($i = 0; $i < 2; $i++)
                            <tr>
                                <td>&nbsp;</td>
                                <td></td>
                                <td></td>
                                <td></td>
                            </tr>
                        @endfor
                    @endforelse
                </table>
            </td>
        </tr>

        <!-- CERTIFICATION + SIGNATURE -->
        <tr>
            <td style="padding:8px 6px 2px 6px; border-bottom:none;">
                <div class="certification" style="margin-top:0;">
                    I hereby certify the truth of the foregoing and have no pending financial and/or technical obligations from the DOST and its attached Agencies. I further certify that the programs/projects being handled is within the prescribed number as stipulated in the DOST-GIA Guidelines. Any willful omission/false statement shall be a basis of disapproval and cancellation of the Program.
                </div>
            </td>
        </tr>

        <tr>
            <td style="border-top:none;">
                <table class="inner-table compact signature-table">
                    <tr>
                        <th style="width:18%;">(7)</th>
                        <th style="width:37%;">SUBMITTED BY (Program Leader)</th>
                        <th style="width:45%;">ENDORSED BY (Head of the Agency)</th>
                    </tr>
                    <tr>
                        <td>Signature</td>
                        <td></td>
                        <td></td>
                    </tr>
                    <tr>
                        <td>Printed Name</td>
                        <td>{{ $programLeader }}</td>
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

                <div class="footer-note">Note: See guidelines/definitions at the back.</div>
            </td>
        </tr>
    </table>
</div>


<!-- <div class="page-break"></div> -->

<div class="page">
<div class="page-break"></div>

<div class="program-guidelines">
    <div class="program-guidelines-title">
        <div class="small">DOST-GIA Form 3</div>
        <div class="main">DETAILED R &amp; D PROGRAM PROPOSAL</div>
    </div>

    <div class="program-guidelines-section">
        I. General Instruction:
        <span style="font-weight:400;">
            Submit through the DOST Project Management Information System (DPMIS),
            <u>http://dpmis.dost.gov.ph</u>, the detailed R&amp;D proposal for the whole Program
            together with the detailed proposal of the component projects and a 1-page curriculum vitae
            of the Program Leader. Also, submit four (4) copies of the proposal together with its
            supporting documents. Use Arial font, 11 font size.
        </span>
    </div>

    <div class="program-guidelines-section">II. Operational Definition of Terms:</div>

    <div class="program-guidelines-row">
        <div class="program-guidelines-no">1.</div>
        <div class="program-guidelines-body">
            <strong>Program</strong>- refers to a group of interrelated or complementing S&amp;T projects that
            require an interdisciplinary or multidisciplinary approach to meet established goal(s) within a
            specific time frame.

            <div class="program-subline">
                <strong>Title</strong>- the identification of the Program and the component projects.
            </div>

            <div class="program-subline">
                <strong>Program Leader</strong>- refers to the person who plans, organizes and supervises the
                overall activities of a program and is a Project Leader of at least one (1) of the projects
                under a program.
            </div>

            <div class="program-subline">
                <strong>Program/Project Duration</strong>- refers to the grant period or timeframe that covers
                the approved start and completion dates of the program/project, and the number of months the
                program/project will be implemented.
            </div>

            <div class="program-subline">
                <strong>Implementing Agency</strong>- the primary organization involved in the execution of a
                program/project which can be a public or private entity
            </div>

            <div class="program-subline">
                <strong>Project</strong>- refers to the basic unit in the investigation of specific S&amp;T
                problem/s with predetermined objective(s) to be accomplished within a specific time frame.
            </div>
        </div>
    </div>

    <div class="program-guidelines-row">
        <div class="program-guidelines-no">2.</div>
        <div class="program-guidelines-body">
            <strong>Program Summary</strong>- brief overview of the Program, include discussions on the
            objectives, significance/impact of the study to the advancement of knowledge and to the society,
            methodology, and results of related Programs/projects previously handled by the same Program Leader,
            if any.
        </div>
    </div>

    <div class="program-guidelines-row">
        <div class="program-guidelines-no">3.</div>
        <div class="program-guidelines-body">
            <strong>Budget Summary</strong>- personnel services (PS), maintenance and other operating expenses
            (MOOE), and equipment outlay (EO) requirement of the whole program by source (including counterpart
            funds) for Year 1 and for the whole duration of the Program. Please refer to the DOST-GIA Guidelines
            for the details (Section IX.B of DOST Administrative Order (A.O.) 011, s. 2020).

            <div class="program-subline">
                <strong>a. PS</strong>- total requirement for wages, salaries, honoraria, additional hire and other personnel benefits.
            </div>

            <div class="program-subline">
                <strong>b. MOOE</strong>- total requirement for supplies and materials, travel expenses, communication, and other services.
            </div>

            <div class="program-subline">
                <strong>c. EO</strong>- total requirement for facilities and equipment needed by the Program.
                Include existing equipment that are critical project components from other collaborating agencies/ies.
            </div>
        </div>
    </div>

    <div class="program-guidelines-row">
        <div class="program-guidelines-no">4.</div>
        <div class="program-guidelines-body">
            <strong>Number of Personnel Requirement</strong>- number of full time and part time personnel to
            be involved in the Program.
        </div>
    </div>

    <div class="program-guidelines-row">
        <div class="program-guidelines-no">5.</div>
        <div class="program-guidelines-body">
            <strong>Equipment Relevant to the Program</strong>- existing equipment in the agency to be used in
            the Program and additional units to be purchased, if needed, and new equipment. Include equipment
            as provided in the program line-item budget.
        </div>
    </div>

    <div class="program-guidelines-row">
        <div class="program-guidelines-no">6.</div>
        <div class="program-guidelines-body">
            <strong>Other Ongoing Programs Being Handled by the Program Leader</strong>- list of ongoing
            Programs/projects being handled by the Program Leader funded by the DOST-GIA Program and other
            sources, and the accompanying responsibilities relevant to the Program/project.
        </div>
    </div>

    <div class="program-guidelines-row">
        <div class="program-guidelines-no">7.</div>
        <div class="program-guidelines-body">
            <strong>Endorsed By</strong>- Head of the Agency or authorized representative who recommends the Program.
        </div>
    </div>
</div>
</body>
</html>
</body>
</html>
