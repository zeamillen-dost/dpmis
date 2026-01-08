{{-- resources/views/pdf/concept-proposal.blade.php --}}
<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <title>Concept Proposal PDF</title>
    <style>
        @page { margin: 18mm 15mm; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 10pt; color: #000; }
        h2, h3, p { margin: 0; padding: 0; }
        .text-center { text-align: center; }
        .font-bold { font-weight: bold; }
        .italic { font-style: italic; }
        .text-sm { font-size: 9pt; }
        .text-xs { font-size: 8pt; }
        .mb-1 { margin-bottom: 4px; }
        .mb-2 { margin-bottom: 8px; }
        .mb-4 { margin-bottom: 16px; }
        .mt-2 { margin-top: 8px; }
        .mt-4 { margin-top: 16px; }
        .mt-6 { margin-top: 24px; }
        .mt-8 { margin-top: 32px; }
        .leading-tight { line-height: 1.15; }
        .leading-relaxed { line-height: 1.45; }
        .text-justify { text-align: justify; }

        table { width: 100%; border-collapse: collapse; table-layout: fixed; }
        td, th { border: 1px solid #000; padding: 5px 6px; vertical-align: top; word-wrap: break-word; white-space: normal; }
        thead th { background: #f2f2f2; }

        /* ✅ IMPORTANT: Do NOT force whole DIV blocks to avoid-break (causes huge white gaps) */
        table, tr, td, th {
        page-break-inside: avoid !important;
        break-inside: avoid !important;
        }

        /* Headings stick with the table below */
        .keep-with-next {
        page-break-after: avoid !important;
        }

        /* Smaller spacing between sections for PDF */
        .pdf-section { margin-top: 14px; }
        .pdf-section-title { margin-bottom: 6px; }

        /* checkbox look in PDF */
        .cb {
        display: inline-block;
        width: 10px;
        height: 10px;
        border: 1px solid #000;
        margin-right: 6px;
        vertical-align: middle;
        position: relative;
        }
        .cb.checked:after {
        content: "✓";
        font-size: 9pt;
        position: absolute;
        top: -3px;
        left: 1px;
        }

        ul { margin: 0; padding-left: 16px; }
        li { margin: 0 0 3px 0; }

        .box { border: 1px solid #000; }
        .box-header { border-bottom: 1px solid #000; padding: 6px 7px; font-weight: bold; }
        .box-body { padding: 10px 12px; }

        .richtext p { margin: 0 0 6px 0; }
        .richtext ul { margin: 0 0 6px 18px; }
        .richtext ol { margin: 0 0 6px 18px; }
        .richtext table { width: 100%; border-collapse: collapse; }
        .richtext td, .richtext th { border: 1px solid #666; padding: 4px 5px; }

        .signature-cell { height: 60px; }
        .gray { color: #444; }
        .small-gray { color: #666; font-size: 8pt; }
        
    </style>
</head>
<body>

@php
    $proposalType = (int) ($concept->proposal_type ?? 0);
    $isProject = in_array($proposalType, [2,4,6,7]);
    $isProgram = in_array($proposalType, [1,3,5]);

    $sliceDate = function($val) {
        if (!$val) return '—';
        try {
            $s = (string) $val;
            return substr($s, 0, 10);
        } catch (\Throwable $e) {
            return '—';
        }
    };

    $monthsBetween = function ($start, $end) {
        if (!$start || !$end) return '—';

        try {
            $s = \Carbon\Carbon::parse($start)->startOfMonth();
            $e = \Carbon\Carbon::parse($end)->startOfMonth();

            // inclusive months (Jan–Dec = 12)
            return $s->diffInMonths($e) + 1;
        } catch (\Throwable $e) {
            return '—';
        }
    };



    $toArray = function($val) {
        if (is_array($val)) return $val;
        if (is_null($val) || $val === '') return [];
        if (is_string($val)) {
            $trim = trim($val);
            if (str_starts_with($trim, '[')) {
                $decoded = json_decode($trim, true);
                return is_array($decoded) ? $decoded : [];
            }
            return array_map('trim', explode(',', $trim));
        }
        return [];
    };

    $pillars = $toArray($concept->pillars_id ?? null);
    $pareas  = $toArray($concept->pareas_id ?? null);

    /*
    |--------------------------------------------------------------------------
    | ✅ SITE NAME LOOKUP MAPS (same idea as your Vue helpers)
    |--------------------------------------------------------------------------
    | You already pass: $countries, $regions, $provinces, $municipalities, $barangays
    | Build: id => title maps so we can show titles instead of IDs.
    */
    $countryMap      = collect($countries ?? [])->pluck('title', 'country_id')->toArray();
    $regionMap       = collect($regions ?? [])->pluck('title', 'region_id')->toArray();
    $provinceMap     = collect($provinces ?? [])->pluck('title', 'province_id')->toArray();
    $municipalityMap = collect($municipalities ?? [])->pluck('title', 'municipality_id')->toArray();
    $barangayMap     = collect($barangays ?? [])->pluck('title', 'barangay_id')->toArray();

    $lookup = function(array $map, $id, $fallbackPrefix) {
        if (!$id) return null;
        return $map[$id] ?? "{$fallbackPrefix} {$id}";
    };

    /*
    |--------------------------------------------------------------------------
    | ✅ FORMAT SITE (PH uses maps, Foreign uses foreign_* fields)
    |--------------------------------------------------------------------------
    */
    $formatSite = function ($site) use ($lookup, $barangayMap, $municipalityMap, $provinceMap, $regionMap, $countryMap) {

        $countryId = (int) (is_array($site) ? ($site['country_id'] ?? 0) : ($site->country_id ?? 0));

        // PH
        if ($countryId === 177) {
            $bid = is_array($site) ? ($site['barangay_id'] ?? null) : ($site->barangay_id ?? null);
            $mid = is_array($site) ? ($site['municipality_id'] ?? null) : ($site->municipality_id ?? null);
            $pid = is_array($site) ? ($site['province_id'] ?? null) : ($site->province_id ?? null);
            $rid = is_array($site) ? ($site['region_id'] ?? null) : ($site->region_id ?? null);
            $cid = is_array($site) ? ($site['country_id'] ?? null) : ($site->country_id ?? null);

            $parts = array_filter([
                $lookup($barangayMap, $bid, 'Brgy'),
                $lookup($municipalityMap, $mid, 'Mun'),
                $lookup($provinceMap, $pid, 'Prov'),
                $lookup($regionMap, $rid, 'Reg'),
                $lookup($countryMap, $cid, 'Country'),
            ]);

            return implode(', ', $parts);
        }

        // Foreign
        $fb = is_array($site) ? ($site['foreign_barangay'] ?? null) : ($site->foreign_barangay ?? null);
        $fm = is_array($site) ? ($site['foreign_municipality'] ?? null) : ($site->foreign_municipality ?? null);
        $fd = is_array($site) ? ($site['foreign_district'] ?? null) : ($site->foreign_district ?? null);
        $fp = is_array($site) ? ($site['foreign_province'] ?? null) : ($site->foreign_province ?? null);
        $fr = is_array($site) ? ($site['foreign_region'] ?? null) : ($site->foreign_region ?? null);

        return implode(', ', array_filter([$fb, $fm, $fd, $fp, $fr]));
    };

    $userProjects = $userInfo['userProjects'] ?? ($userProjects ?? []);
    $userProjectsCount = is_array($userProjects) ? count($userProjects) : 0;

    $peso = function($n) {
        $num = (float) ($n ?? 0);
        return '₱' . number_format($num, 2);
    };

    $todayPH = \Carbon\Carbon::now('Asia/Manila')->format('m/d/Y');
@endphp


{{-- ===== EXPORT INTRO MESSAGE (Project vs Program) ===== --}}
@if($isProject)
    <div class="mb-4 text-sm leading-relaxed text-justify">
        <br><br>
        <h2 class="text-center font-bold leading-tight" style="font-size: 12pt;">PROJECT CONCEPT PROPOSAL</h2>
        <p class="italic text-center mb-4">(To be accomplished by the researcher)</p>
        <p>
            <br>
            Dear Proponent:<br><br>
            Thank you for applying to the DOST-GIA Program. We value your proposal and your time for accomplishing the form and answering the following questions which will possibly take you at least half an hour. Approved projects are the government's investments on you and your institution. Your answers are very important to us as they may indicate your potential contributions to these public investments. We wish you all the best.<br><br>
            Sincerely,<br>
            <strong>DOST</strong>
        </p>
    </div>
@elseif($isProgram)
    <div class="mb-4 text-sm leading-relaxed text-justify">
        <br><br>
        <h2 class="text-center font-bold leading-tight" style="font-size: 12pt;">PROGRAM CONCEPT PROPOSAL</h2>
        <p class="text-center text-sm leading-tight">(For the Whole Program)</p>
        <p class="text-center text-sm leading-tight">(To be accomplished by the researcher)</p>

        <p>
            <br>
            Dear Proponent:<br><br>
            Thank you for applying to the DOST-GIA Program. We value your proposal and your time for accomplishing the form and answering the following questions which will possibly take you at least half an hour. Approved projects are the government's investments on you and your institution. Your answers are very important to us as they may indicate your potential contributions to these public investments in research and development. We wish you all the best.
            <br><br>
            Sincerely,<br>
            <strong>DOST</strong>
        </p>
    </div>
@endif


{{-- ========================= PROJECT (2,4,6,7) ========================= --}}
@if($isProject)

    {{-- I. Concept Proposal Summary --}}
    <div class="avoid-break">
        <h2 class="font-bold keep-with-next pdf-section-title" style="font-size: 12pt;">I. CONCEPT PROJECT PROPOSAL SUMMARY INFORMATION</h2>
        <table>
            <tr>
                <td class="font-bold" style="width: 33%;">1. Project Title</td>
                <td>{{ $concept->public_title ?? '—' }}</td>
            </tr>
            <tr>
                <td class="font-bold">2. Project Duration <span class="italic">(in months)</span></td>
                <td>
                    {{ $monthsBetween(
                        $concept->target_start_date ?? null,
                        $concept->target_completion_date  ?? null
                    ) }} months
                </td>

            </tr>
            <tr>
                <td class="font-bold">3. Estimated Budgetary Requirement</td>
                <td>
                    @if(in_array((int)$concept->proposal_type, [1,3,5]))
                        {{ $peso($totalProgramBudget ?? 0) }}
                    @else
                        {{ $peso($totalEstimatedBudget ?? 0) }}
                    @endif
                </td>
            </tr>
            <tr>
                <td class="font-bold">
                    4. Principal Research Question to be Addressed <span class="italic">(maximum of 100 words)</span>
                </td>
                <td class="richtext">{!! $concept->descriptive_summary ?? '—' !!}</td>
            </tr>
        </table>
    </div>

    {{-- II. Project Leader Profile (ONE TABLE) --}}
    <div class="pdf-section">
        <h2 class="font-bold keep-with-next pdf-section-title" style="font-size: 12pt;">
            II. PROJECT LEADER PROFILE
        </h2>

        <table>
            {{-- Top header row (like the sample) --}}
            <tr>
                <th style="width:20%;">1) Name</th>
                <th style="width:20%;">2) Position</th>
                <th style="width:20%;">3) Organization</th>
                <th style="width:20%;">4) Department/Division</th>
                <th style="width:20%;">5) Contact Details<br><span class="text-xs italic">(telephone number, email)</span></th>
            </tr>

            {{-- Values row --}}
            <tr>
                <td>
                    {{ trim(($concept->user?->userData?->first_name ?? '').' '.($concept->user?->userData?->last_name ?? '')) ?: '—' }}
                </td>
                <td>{{ $concept->user?->userData?->designation ?? '—' }}</td>
                <td>{{ $concept->user?->userData?->institution?->title ?? '—' }}</td>
                <td>{{ $concept->user_department ?? '—' }}</td>
                <td>
                    {{ $concept->user?->userData?->mobile ?? '—' }}<br>
                    {{ $concept->user?->email ?? '—' }}
                </td>
            </tr>

            {{-- Row for item 6 label + number --}}
            <tr>
                <td colspan="4" class="font-bold">
                    6) Other Ongoing Projects Being Handled by the Project Leader:
                </td>
                <td class="text-center">
                    {{ $userProjectsCount ?? 0 }}
                </td>
            </tr>

            {{-- Subheader row for ongoing projects table (still inside SAME outer table) --}}
            <tr>
                <th>Title of the Project</th>
                <th colspan="3">Funding Agency</th>
                <th>Involvement in the Project</th>
            </tr>

            {{-- Rows for ongoing projects --}}
            @php
                $projects = $userProjects ?? [];
                $count = is_array($projects) ? count($projects) : (method_exists($projects,'count') ? $projects->count() : 0);
            @endphp

            @if($count === 0)
                <tr>
                    <td colspan="5" class="text-center italic gray">No ongoing projects found</td>
                </tr>
            @else
                @foreach($projects as $proj)
                    <tr>
                        <td>
                            {{ $proj['title'] ?? ($proj->title ?? '—') }}
                        </td>
                        <td colspan="3">
                            {{ $proj['funding_agency']['title'] ?? ($proj->fundingAgency->title ?? ($proj->funding_agency->title ?? '—')) }}
                        </td>
                        <td>
                            {{ $proj['proponent_role']['title'] ?? ($proj->proponentRole->title ?? ($proj->proponent_role->title ?? '—')) }}
                        </td>
                    </tr>
                @endforeach
            @endif
        </table>
    </div>


    {{-- III. Project Profile --}}
    <div class="pdf-section">
        <h2 class="font-bold keep-with-next pdf-section-title" style="font-size: 12pt;">III. PROJECT PROFILE</h2>

        <table>
        <colgroup>
            <col style="width:33%">
            <col style="width:43%">
            <col style="width:12%">
            <col style="width:12%">
        </colgroup>

        <tr>
            <td class="font-bold">
            1. Cooperating Agency/ies (indicate role/responsibility of cooperating agency)
            </td>
            <td colspan="3">
            {{ $concept->cooperatingAgency?->title ?? '—' }}<br>
            <span class="small-gray italic">Role: ({{ $concept->user_role_responsibility ?? '—' }})</span>
            </td>
        </tr>

        <tr>
            <td class="font-bold">2. Site(s) of Implementation</td>
            <td colspan="3">
            @php
                $sites = $concept->siteOfImplementations ?? collect();
                $base = method_exists($sites, 'first') ? $sites->first() : ($sites[0] ?? null);
                $others = method_exists($sites, 'slice') ? $sites->slice(1) : array_slice((array)$sites, 1);
            @endphp

            @if($base)
                <strong>Base Station:</strong> {{ $formatSite($base) }}<br>
                <strong>Other implementation site(s):</strong>
                @if((method_exists($sites,'count') ? $sites->count() : count((array)$sites)) > 1)
                    <ul>
                        @foreach($others as $s)
                            <li>{{ $formatSite($s) }}</li>
                        @endforeach
                    </ul>
                @else
                    None
                @endif
            @else
                Base Station: —<br>
                Other implementation site(s): —
            @endif

            </td>
        </tr>

        <tr>
            <td class="font-bold">
            3. Type of Project <span class="italic text-xs">(Check one)</span>
            </td>
            <td colspan="3">
            <div style="line-height:1.35;">
                <div><span class="cb {{ in_array('1', $pillars) ? 'checked' : '' }}"></span> Research and Development</div>
                <div><span class="cb {{ in_array('2', $pillars) ? 'checked' : '' }}"></span> R&amp;D Results Utilization</div>
                <div><span class="cb {{ in_array('3', $pillars) ? 'checked' : '' }}"></span> Innovative Human Resource Development</div>
                <div><span class="cb {{ in_array('4', $pillars) ? 'checked' : '' }}"></span> Provision of Quality S&amp;T Service</div>
            </div>
            </td>
        </tr>

        {{-- R&D Program header row --}}
        <tr>
            <td class="font-bold" rowspan="5">4. R&amp;D Program</td>
            <td class="font-bold">&nbsp;</td>
            <td class="font-bold text-center">Basic</td>
            <td class="font-bold text-center">Applied</td>
        </tr>

        @php
            $rdRows = [
            1 => 'a) Agriculture, Aquatic and Natural Resources',
            2 => 'b) Health',
            3 => 'c) Industry, Energy and Emerging Technology',
            4 => 'd) Disaster Risk Reduction and Climate Change Adaptation',
            ];
            $programType = (int) ($concept->program_type ?? 0);
            $programId   = (int) ($concept->program_id ?? 0);
        @endphp

        @foreach($rdRows as $type => $label)
            <tr>
            <td>{{ $label }}</td>
            <td class="text-center">
                <span class="cb {{ ($programType === 1 && $programId === (int)$type) ? 'checked' : '' }}"></span>
            </td>
            <td class="text-center">
                <span class="cb {{ ($programType === 2 && $programId === (int)$type) ? 'checked' : '' }}"></span>
            </td>
            </tr>
        @endforeach
        </table>


        {{-- Pillars + Thematic Areas --}}
        <div class="mt-4">
            <table>
                <tr>
                    <td style="width: 50%;">
                        <h3 class="font-bold mb-1">5. DOST Pillars Pursued <span class="italic text-xs">(Check all that apply)</span></h3>
                        <ul style="list-style:none; padding-left:0;">
                            <li><span class="cb {{ in_array('1', $pillars) ? 'checked' : '' }}"></span> Human Wellbeing</li>
                            <li><span class="cb {{ in_array('2', $pillars) ? 'checked' : '' }}"></span> Wealth Creation</li>
                            <li><span class="cb {{ in_array('3', $pillars) ? 'checked' : '' }}"></span> Wealth Protection</li>
                            <li><span class="cb {{ in_array('4', $pillars) ? 'checked' : '' }}"></span> Sustainability</li>
                        </ul>
                    </td>
                    <td style="width: 50%;">
                        <h3 class="font-bold mb-1">6. DOST Thematic Areas Covered <span class="italic text-xs">(Check all that apply)</span></h3>
                        <ul style="list-style:none; padding-left:0;">
                            <li><span class="cb {{ in_array('1', $pareas) ? 'checked' : '' }}"></span> Learning, Education, and Culture</li>
                            <li><span class="cb {{ in_array('2', $pareas) ? 'checked' : '' }}"></span> Health and Wellbeing</li>
                            <li><span class="cb {{ in_array('3', $pareas) ? 'checked' : '' }}"></span> Food and Agriculture</li>
                            <li><span class="cb {{ in_array('4', $pareas) ? 'checked' : '' }}"></span> Industrial Solutions and Competitiveness Development</li>
                            <li><span class="cb {{ in_array('5', $pareas) ? 'checked' : '' }}"></span> Transport and Mobility</li>
                            <li><span class="cb {{ in_array('6', $pareas) ? 'checked' : '' }}"></span> Energy and Utilities System</li>
                            <li><span class="cb {{ in_array('7', $pareas) ? 'checked' : '' }}"></span> Environment &amp; Natural Resources</li>
                            <li><span class="cb {{ in_array('8', $pareas) ? 'checked' : '' }}"></span> Climate, Disaster Resilience, and Human Security</li>
                            <li><span class="cb {{ in_array('9', $pareas) ? 'checked' : '' }}"></span> Governance</li>
                            <li><span class="cb {{ in_array('Others', $pareas) ? 'checked' : '' }}"></span> Others (please specify)</li>
                        </ul>
                    </td>
                </tr>
            </table>
        </div>

        {{-- Project Summary --}}
        <div class="mt-6 box avoid-break">
            <div class="box-header">(7) Project Summary</div>
            <p class="italic text-xs mb-2">
                (Please briefly describe your proposed project ensuring the clarity of the scientific rationale; the deficit, needs, gaps or problems to be addressed; significance and the solutions/benefits that it will offer; and relevance to the Philippine context. Include basis of problem identification (i.e., roadmap, value chain, industry request, etc.). Explicitly identify the objectives of the project and its target accomplishments and outputs. (Maximum of 1,500 words).)
            </p>
            <div class="box">
                <div class="box-body richtext">{!! $concept->overall_summary ?? '—' !!}</div>
            </div>
        </div>

        {{-- Submitted By --}}
        <div class="mt-8 submitted-container no-split">
            <h3 class="font-bold text-sm mb-1">(8) SUBMITTED BY (Project Leader)</h3>
            <table class="text-sm">
                <tr>
                    <td style="width: 25%;">Signature</td>
                    <td class="signature-cell"></td>
                </tr>
                <tr>
                    <td>Printed Name</td>
                    <td>
                        {{ $concept->user?->userData?->first_name ?? '' }}
                        {{ $concept->user?->userData?->last_name ?? '' }}
                    </td>
                </tr>
                <tr>
                    <td>Designation/Title</td>
                    <td>{{ $concept->user?->userData?->designation ?? '—' }}</td>
                </tr>
                <tr>
                    <td>Date</td>
                    <td>{{ $todayPH }}</td>
                </tr>
            </table>
            <p class="italic text-xs mt-2">
                <strong>Note:</strong> If the project is part of a program, this form should be submitted
                together with the program concept proposal and one (1) curriculum vitae.
                Use A4 size paper, Arial typeface 10 points.
            </p>
        </div>
    </div>

@endif


{{-- ========================= PROGRAM (1,3,5) ========================= --}}
@if($isProgram)

    {{-- I. Concept Program Proposal Summary --}}
    <div class="avoid-break">
        <h2 class="font-bold keep-with-next pdf-section-title" style="font-size: 12pt;">I. CONCEPT PROGRAM PROPOSAL SUMMARY INFORMATION</h2>
        <table>
            <tr>
                <td class="font-bold" style="width: 33%;">1. Full Program Title</td>
                <td>{{ $concept->public_title ?? '—' }}</td>
            </tr>
            <tr>
                <td class="font-bold">2. Program Duration <span class="italic">(in months)</span></td>
                <td>
                    {{ $monthsBetween($concept->target_start_date ?? null, $concept->target_completion_date ?? null) }}
                    {{ $monthsBetween($concept->target_start_date ?? null, $concept->target_completion_date ?? null) == 1 ? 'month' : 'months' }}
                </td>
                </tr>

                <tr>
                <td class="font-bold">3. Estimated Program Amount to be Requested</td>
                <td>{{ $peso($totalProgramBudget ?? 0) }}</td>
            </tr>

            <tr>
                <td class="font-bold">
                    4. Principal Research Question to be Addressed by the Program
                    <span class="italic">(100 words only)</span>
                </td>
                <td class="richtext">{!! $concept->prqa_byProgram ?? '—' !!}</td>
            </tr>
            <tr>
                <td class="font-bold">5. Program Leader</td>
                <td>
                    {{ $concept->user?->userData?->first_name ?? '' }}
                    {{ $concept->user?->userData?->last_name ?? '' }}
                </td>
            </tr>
        </table>
    </div>

    {{-- II. Program Proposal --}}
    <div class="avoid-break">
        <h2 class="font-bold keep-with-next pdf-section-title" style="font-size: 12pt;">II. PROGRAM PROPOSAL</h2>

        <table class="text-sm">
            <thead>
                <tr>
                    <th style="width: 50%; text-align:left;">1. Title of Component Projects</th>
                    <th style="text-align:left;">2. Project Leader / Designation and Institutions</th>
                    <th style="text-align:left;">3. Estimated Amount to be Requested</th>
                </tr>
            </thead>
            <tbody>
                @if(!empty($componentProjects) && count($componentProjects))
                    @foreach($componentProjects as $index => $proj)
                        @php
                            // supports both arrays and objects
                            $title = is_array($proj) ? ($proj['title'] ?? '') : ($proj->title ?? '');
                            $leader = is_array($proj) ? ($proj['leader'] ?? '') : ($proj->leader ?? '');
                            $designation = is_array($proj) ? ($proj['designation'] ?? '') : ($proj->designation ?? '');
                            $institution = is_array($proj) ? ($proj['institution'] ?? '') : ($proj->institution ?? '');
                            $amount = is_array($proj) ? ($proj['amount'] ?? 0) : ($proj->amount ?? 0);
                        @endphp
                        <tr>
                            <td class="italic">
                                Project {{ $index + 1 }}: {{ $title ?: '—' }}
                            </td>
                            <td>
                               <b> {{ $leader ?: '—' }} </b> <br> 
                                {{ $designation ?: '—' }} at <br>
                                {{ $institution ?: '—' }}
                            </td>
                            <td style="text-align:right;">₱{{ number_format((float)$amount, 0) }}</td>
                        </tr>
                    @endforeach
                @else
                    <tr>
                        <td colspan="3" class="text-center italic gray">No component projects available.</td>
                    </tr>
                @endif
            </tbody>
        </table>

        {{-- Program Summary --}}
        <div class="mt-6 box avoid-break">
            <div class="box-header">4. PROGRAM SUMMARY</div>
            <p class="italic text-xs mb-2">
                (Please briefly describe your proposed project ensuring the clarity of the scientific rationale; the deficit, needs, gaps or problems to be addressed; significance and the solutions/benefits that it will offer; and relevance to the Philippine context. Include basis of problem identification (i.e., roadmap, value chain, industry request, etc.). Explicitly identify the objectives of the project and its target accomplishments and outputs. (Maximum of 1,500 words).)
            </p>
            <div class="box-body text-justify leading-relaxed richtext">{!! $concept->overall_summary ?? '—' !!}</div>
        </div>

        {{-- Submitted by --}}
        <div class="mt-8 submitted-container no-split">
            <h3 class="font-bold text-sm mb-1">5. SUBMITTED BY (Program Leader)</h3>
            <table class="text-sm">
                <tr>
                    <td style="width: 25%;">Signature</td>
                    <td class="signature-cell"></td>
                </tr>
                <tr>
                    <td>Printed Name</td>
                    <td>
                        {{ $concept->user?->userData?->first_name ?? '' }}
                        {{ $concept->user?->userData?->last_name ?? '' }}
                    </td>
                </tr>
                <tr>
                    <td>Designation/Title</td>
                    <td>{{ $concept->user?->userData?->designation ?? '—' }}</td>
                </tr>
                <tr>
                    <td>Date</td>
                    <td>{{ $todayPH }}</td>
                </tr>
            </table>

            <p class="italic text-xs mt-2">
                <strong>Note:</strong>Use A4 size paper, Arial typeface 10 points.
            </p>
        </div>
    </div>

@endif

</body>
</html>
