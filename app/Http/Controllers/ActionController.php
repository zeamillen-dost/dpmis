<?php

namespace App\Http\Controllers;
use App\Models\Libraries\Agencies;
use App\Models\Libraries\MOOE;
use App\Models\Libraries\MOOEItems;
use App\Models\Libraries\MOOESubcategories;
use App\Models\Libraries\PersonalService;
use App\Models\SubmissionLib;
use App\Models\SubmissionLibItems;
use App\Models\SubmissionStatuses;
use App\Models\Transitions;
use App\Models\Submissions;
use App\Models\APISubmissionTmpLogs;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ActionController extends Controller
{
    public function getStatusForm(Request $request)
    {
        $statusId = $request->query('status_id');

        if (!$statusId) {
            return response()->json(['html' => '<p>No status selected.</p>']);
        }

        // --- Example query, similar to your Joomla model ---
        $fields = DB::table('utxvj_z_ajtechs_transitions as t')
            ->leftJoin('utxvj_pm_statuses as s', 's.status_id', '=', 't.outgoing_status_id')
            ->leftJoin('utxvj_z_ajtechs_forms as form', 'form.form_id', '=', 't.form_id')
            ->leftJoin('utxvj_z_ajtechs_form_fields as ff', 'ff.form_id', '=', 'form.form_id')
            ->leftJoin('utxvj_z_ajtechs_fields as f', 'f.field_id', '=', 'ff.field_id')
            ->select([
                'f.label',
                'f.description',
                'f.name',
                'f.fieldtype_id',
                'f.required',
                'form.title as form_title'
            ])
            ->where('t.outgoing_status_id', $statusId)
            ->get();

        if ($fields->isEmpty()) {
            return response()->json(['html' => '<p>No fields found for this status.</p>']);
        }

        // --- Build HTML output (like retrieveStatusForm did) ---
        $html = '';
        foreach ($fields as $field) {
            $isRequired = $field->required ? 'required' : '';
            $input = "<input type='text' name='{$field->name}' class='form-control border rounded px-2 py-1 w-full' $isRequired />";
            $html .= "
                <div class='mb-3'>
                    <label class='block text-sm font-medium text-gray-700 mb-1'>
                        {$field->label}
                    </label>
                    {$input}
                </div>";
        }

        return response()->json(['html' => $html]);
    }

    public function availableActions($submission_id)
    {
        // 1️⃣ Get current status of this submission
        $submission = Submissions::findOrFail($submission_id);
        $currentStatus = $submission->current_status;

        // 2️⃣ Fetch all transitions where outgoing_status_id = current_status
        $actions = DB::table('utxvj_z_ajtechs_transitions as t')
            ->leftJoin('utxvj_pm_statuses as from_status', 'from_status.status_id', '=', 't.outgoing_status_id')
            ->leftJoin('utxvj_pm_statuses as to_status', 'to_status.status_id', '=', 't.connected_status_id') // ✅ FIXED HERE
            ->select([
                't.transition_id',
                't.title',
                't.description',
                't.role_id',
                't.workflow_id',
                't.form_id',
                't.enabled',
                'from_status.title as from_name',
                'to_status.title as to_name'
            ])
            ->where('t.outgoing_status_id', $currentStatus)
            ->where('t.enabled', 1)
            ->get();

        return response()->json($actions);
    }

    public function saveAction(Request $request)
    {
        $validated = $request->validate([
            'submission_id'  => 'required|integer|exists:utxvj_pm_submissions,submission_id',
            'transition_id'  => 'required|integer|exists:utxvj_z_ajtechs_transitions,transition_id',
            'date_actual'    => 'required|date',
            'agency_id'      => 'nullable|integer',
            'remarks'        => 'nullable|string',
            'notify'         => 'boolean',
        ]);

        $submission = Submissions::find($validated['submission_id']);

        $transition = Transitions::where('transition_id', $validated['transition_id'])->first();

        if (!$transition) {
            return response()->json([
                'ok' => false,
                'message' => 'Transition not found.'
            ], 404);
        }

        // require agency if forwarding to council
        if ((int) $validated['transition_id'] === 79 && empty($validated['agency_id'])) {
            return response()->json([
                'ok' => false,
                'message' => 'Agency/Council is required for forwarding.'
            ], 422);
        }

        DB::beginTransaction();

        try {
            // 1️⃣ Create submission status
            $status = new SubmissionStatuses();
            $status->agency_status_id    = 0;
            $status->submission_id       = $submission->submission_id;
            $status->status_id           = $transition->outgoing_status_id;
            $status->transition_id       = $transition->transition_id;
            $status->date_actual         = $validated['date_actual'];
            $status->remarks             = strip_tags($validated['remarks'] ?? '');
            $status->agency_status_name  = '';
            $status->agency_status_type  = 0;
            $status->evaluation_level    = 0;
            $status->is_closed           = 0;
            $status->is_council_notified = 1;
            $status->agency_created_by   = '';
            $status->user_id             = auth()->id() ?? 0;
            $status->created_at          = now();
            $status->updated_at          = now();
            $status->date_created        = now();
            $status->save();

            // 2️⃣ ALSO insert into API tmp logs when forwarding to council
            if (in_array((int) $validated['transition_id'], [79, 83])) {
                APISubmissionTmpLogs::create([
                    'submission_id' => $submission->submission_id,
                    'agency_id'     => $validated['agency_id'],
                    'sending'       => 0,
                ]);
            }

            // 3️⃣ Update submission current status
            $submission->current_status       = $transition->outgoing_status_id;
            $submission->date_status_modified = now();
            $submission->save();

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();

            \Log::error('saveAction failed', [
                'message' => $e->getMessage(),
                'line' => $e->getLine(),
                'file' => $e->getFile(),
            ]);

            return response()->json([
                'ok' => false,
                'message' => 'Failed to save action.',
                'error' => $e->getMessage(),
            ], 500);
        }

        // 4️⃣ Optional notification
        if (!empty($validated['notify'])) {
            // future notification logic
        }

        // 5️⃣ Forward AFTER db save
        if ((int) $validated['transition_id'] === 79) {
            $agencyId = $validated['agency_id'];
            $remarks  = $validated['remarks'] ?? '';

            return $this->forwardToCouncil($agencyId, $submission->submission_id, $remarks);
        }

        return response()->json([
            'ok' => true,
            'message' => 'Action saved and submission status updated.',
            'submission_status_id' => $status->submission_status_id,
            'transition_id' => $status->transition_id,
            'current_status' => [
                'id' => $submission->currentStatus?->status_id,
                'title' => $submission->currentStatus?->title
            ]
        ]);
    }


    public function getStatuses($id)
    {
        $statuses = SubmissionStatuses::where('submission_id', $id)
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json($statuses);
    }

    public function getHeader($id)
    {
        $submission = Submissions::with('currentStatus')->findOrFail($id);

        return response()->json([
            'submission_id' => $submission->submission_id,
            'status_title' => optional($submission->currentStatus)->title ?? '—',
            'date_status_modified' => $submission->date_status_modified,
            'current_status' => $submission->current_status,
            'legend' => optional($submission->currentStatus)->legend ?? '#f0f0f0', // ✅ add legend
        ]);
    }

    private function buildForwardPayload($submissionId, $agencyId, $remarks)
    {
        $submission = Submissions::with(['user', 'submissionData'])->find($submissionId);

        $componentProjects = $this->getSubmissionComponentProjects($submissionId);

        return [
            'submission_id' => $submission->submission_id,
            'proposal_type' => $submission->proposal_type,
            'agency_id' => $agencyId,
            'remarks' => $remarks,
            'public_title' => $submission->submissionData->public_title ?? null,
            'proposal_code' => $submission->submissionData->proposal_code ?? null,
            'user_name' => $submission->user->name ?? null,
            'component_projects' => $componentProjects,
            'date' => now()->toDateTimeString(),
        ];
    }

    private function getSubmissionComponentProjects($programId)
    {
        return Submissions::where('program_id', $programId)
            ->pluck('submission_id')
            ->toArray();
    }

    public function notifyCouncil($submissionStatusId)
    {
        // Fetch all relevant joined data, similar to Joomla's query
        $status = DB::table('utxvj_pm_submission_statuses as s')
            ->leftJoin('utxvj_pm_submission_data as sd', 'sd.submission_id', '=', 's.submission_id')
            ->leftJoin('utxvj_pm_submissions as ss', 's.submission_id', '=', 'ss.submission_id')
            ->leftJoin('utxvj_pm_call_proposals as cf', 'ss.call_proposal_id', '=', 'cf.call_proposal_id')
            ->leftJoin('utxvj_pm_statuses as st', 's.status_id', '=', 'st.status_id')
            ->leftJoin('users as u', 'u.id', '=', 's.user_id')
            ->selectRaw("
                sd.proposal_code as project_id,
                s.submission_status_id as status_id,
                st.title as status_name,
                CASE 
                    WHEN s.status_id = 50 THEN 14
                    WHEN s.status_id IN (15, 8, 44) THEN 3
                    ELSE 0
                END as status_type,
                s.remarks,
                s.created_at as date_created,
                u.name as created_by,
                5 as evaluation_level,
                1 as is_closed,
                CASE WHEN cf.agency_id = 0 THEN ss.evaluating_agency ELSE cf.agency_id END as agency_id,
                s.submission_id
            ")
            ->where('s.submission_status_id', $submissionStatusId)
            ->first();

        if (!$status) {
            return response()->json([
                'ok' => false,
                'message' => 'Status record not found for council notification.'
            ], 404);
        }

        // Simulate credentials fetch + token (like getCouncilAPI + requestToken)
        $credentials = [
            'agency_id' => $status->agency_id,
            'submission_id' => $status->submission_id,
            'endpoint_name' => 'Status',
            'uri' => "https://dummy.council.gov.ph/api/",
            'endpoint_statuses' => "statuses",
            'token' => "SAMPLE-TOKEN-12345"
        ];

        // Build payload
        $payload = [
            'project_id' => $status->project_id,
            'status_id' => $status->status_id,
            'status_name' => $status->status_name,
            'status_type' => $status->status_type,
            'remarks' => $status->remarks,
            'date_created' => $status->date_created,
            'created_by' => $status->created_by,
            'evaluation_level' => $status->evaluation_level,
            'is_closed' => $status->is_closed,
            'submission_id' => $status->submission_id,
            'agency_id' => $status->agency_id,
        ];

        // 🧾 For now, just show what would be sent to council
        dd([
            'ok' => true,
            'action' => 'notifyCouncil',
            'token_info' => $credentials,
            'payload' => $payload
        ]);
    }

    public function forwardToCouncil($agencyId, $submissionId, $remarks)
    {
        try {
            // 1️⃣ Fetch submission with API config and metadata
            $submission = DB::table('utxvj_pm_submissions as s')
                ->leftJoin('users as u', 'u.id', '=', 's.user_id')
                ->leftJoin('utxvj_pm_submission_data as sd', 'sd.submission_id', '=', 's.submission_id')
                ->leftJoin('utxvj_pm_api as a', 'a.agency_id', '=', DB::raw($agencyId))
                ->select([
                    's.submission_id',
                    's.proposal_type',
                    'sd.proposal_code',
                    'sd.public_title',
                    'sd.pillars_id',
                    'sd.pareas_id',
                    'u.name',
                    'a.*',
                ])
                ->where('s.submission_id', $submissionId)
                ->first();

            if (!$submission) {
                return response()->json(['ok' => false, 'message' => 'No submission found for forwarding.'], 404);
            }

            $data = (array) $submission;
            $token = 'SAMPLE-TOKEN-' . strtoupper(substr(md5(time()), 0, 6));

            // 2️⃣ Determine proposal type
            if (in_array($submission->proposal_type, [1, 3, 5])) {
                // --- PROGRAM ---
                $program = json_decode($this->getAPIProgramData($submissionId, $remarks, $agencyId), true);
                $files = $this->getAPIFilesData($submissionId);
                $componentProjects = [];

                // Component projects (each with project + LIB + files)
                foreach ($this->getSubmissionComponentProjects($submissionId) as $componentId) {
                    $componentProjects[] = [
                        'project' => json_decode($this->getAPIProjectData($componentId, $remarks, $agencyId), true),
                        'files' => $this->getAPIFilesData($componentId),
                        'lib' => $this->getAPILIBData($componentId, 1125),
                    ];
                }

                 return response()->json([
                    'ok' => true,
                    'type' => 'Program',
                    'agency_id' => $agencyId,
                    'token' => $token,
                    'endpoint' => $data['uri'] . $data['endpoint_programs'],
                    'program' => $program,
                    'files' => $files,
                    'component_projects' => $componentProjects,
                ]);
            } else {
                // --- PROJECT ---
                $project = json_decode($this->getAPIProjectData($submissionId, $remarks, $agencyId), true);
                $lib = $this->getAPILIBData($submissionId, 1125);
                $files = $this->getAPIFilesData($submissionId);

                return response()->json([
                    'ok' => true,
                    'type' => 'Project',
                    'agency_id' => $agencyId,
                    'token' => $token,
                    'endpoint' => $data['uri'] . $data['endpoint_projects'],
                    'project' => $project,
                    'lib' => $lib,
                    'files' => $files,
                ]);
            }
        } catch (\Throwable $e) {
            return response()->json([
                'ok' => false,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ], 500);
        }
    }

    private function getAPIFilesData($id)
    {
        return DB::table('utxvj_pm_submission_files as f')
            ->leftJoin('utxvj_pm_submissions as sd', 'sd.submission_id', '=', 'f.submission_id')
            ->leftJoin('utxvj_pm_submission_data as sda', 'sda.submission_id', '=', 'f.submission_id')
            ->leftJoin('utxvj_pm_supplementaries as s', 's.supplementary_id', '=', 'f.upload_type')
            ->select([
                'sda.proposal_code as project_id',
                'sd.proposal_type',
                'f.file_id as doc_id',
                'f.upload_type as document_type_id',
                's.title as document_type',
                'f.title_orig as file_name',
                DB::raw("CONCAT('https://dpmis.dost.gov.ph/images/submissions/', f.submission_id, '/supplementary/', f.title) as file_src"),
                'f.bytes'
            ])
            ->where('f.submission_id', $id)
            ->get();
    }


    private function getAPIProjectData($id, $remarks, $agencyId = 0)
    {
        $submission = DB::table('utxvj_pm_submissions as s')
            ->leftJoin('utxvj_pm_submission_data as sd', 'sd.submission_id', '=', 's.submission_id')
            ->leftJoin('utxvj_pm_call_proposals as c', 'c.call_proposal_id', '=', 's.call_proposal_id')
            ->leftJoin('utxvj_pm_user_data as r', 'r.user_id', '=', 'sd.researcher_id')
            ->leftJoin('utxvj_pm_hnrda as h', 'h.hnrda_id', '=', 'sd.hnrda_id')
            ->leftJoin('utxvj_pm_hnrda_items as hi', 'hi.hnrda_item_id', '=', 'sd.hnrda_item_id')
            ->leftJoin('utxvj_pm_nonrd as nd', 'nd.nonrd_id', '=', 'sd.nonrd_id')
            ->leftJoin('utxvj_pm_sixpsadditional as sa', 'sa.submission_id', '=', 'sd.submission_id')
            ->select([
                's.submission_id',
                's.proposal_type',
                'sd.proposal_code as project_id',
                's.program_id as program_id_temp',
                'sd.public_title as project_title',
                'sd.pillars_id',
                'sd.pareas_id',
                'sd.researcher_id as researcher_id',
                'sd.target_start_date as start_date',
                'sd.target_completion_date as end_date',
                'sd.socioE_ids',
                'sd.research_type',
                DB::raw('COALESCE(h.hnrda_id, "") as hnrda_id'),
                DB::raw('COALESCE(h.title, "") as hnrda_classification'),
                DB::raw('COALESCE(hi.hnrda_item_id, "") as hnrda_item_id'),
                DB::raw('COALESCE(hi.title, "") as hnrda_item'),
                'sd.description',
                'sd.rationale as significance',
                'sd.literature',
                'sd.objectives as general_objective',
                'sd.specific_objectives',
                'sd.methodology',
                'sd.six_p_publication',
                'sd.six_p_patent',
                'sd.six_p_product',
                'sd.six_p_people',
                'sd.six_p_place',
                'sd.six_p_policy',
                'sd.expected_outcome as outcomes',
                'sd.social_impact',
                'sd.economic_impact',
                'sd.beneficiaries as target_beneficiaries',
                'sd.sustainability',
                'sd.limitations',
                'sd.literature_cited',
                'sd.risks_assumptions',
                DB::raw('COALESCE(nd.nonrd_id, "") as nonrd_id'),
                DB::raw('COALESCE(nd.title, "") as nonrd_type'),
                'sd.co_implementing_agency_ids',
                'sd.cooperating_agencies',
                'sd.sdg_ids',
                'sd.gad_score',
                'sd.executive_summary',
                'sd.scientific_framework',
                'sd.proposed_measure',
                'sd.implementing_agency_id',
                'c.call_proposal_id as call_id',
                'c.title as call_name',
                'c.start_date as call_start_date',
                'c.end_date as call_end_date',
                'c.agency_id',
                's.proposal_classification',
                's.reference_id',
                'sd.marketing_commercial_viability',
                'sd.introduction',
                'sd.project_management',
                'sd.startup_background',
                'sd.date_submitted',
                'sd.results_rd_conducted',
                's.revision_id as revision_id'
            ])
            ->where('s.submission_id', $id)
            ->first();

        if (!$submission) {
            return response()->json(['error' => 'not found']);
        }

        $data = (array) $submission;
        $data['submission_id'] = (string) $data['submission_id'];

        // ----- Base fields -----
        $data['remarks'] = $remarks;
        $data['is_dostco_call'] = $data['agency_id'] == 0 ? 1 : 0;

        // ----- Program Code -----
        $data['program_id'] = !empty($data['program_id_temp'])
            ? $this->getAPIProgramCode($data['program_id_temp'])
            : '';

        // ----- Implementing and Cooperating Agencies -----
        $data['implementing_agency'] = !empty($data['co_implementing_agency_ids'])
            ? $this->getAPIAgencies($data['co_implementing_agency_ids'])
            : [];

        $data['cooperating_agency'] = !empty($data['cooperating_agencies'])
            ? $this->getAPIAgencies($data['cooperating_agencies'])
            : [];

        // ----- SDGs, Pillars, Priority Areas, Socio-Economic -----
        $data['sdg'] = !empty($data['sdg_ids']) ? $this->getAPISDG($data['sdg_ids']) : [];
        $data['dostpillars'] = !empty($data['pillars_id']) ? $this->getAPIPillars($data['pillars_id']) : [];
        $data['priority_areas'] = !empty($data['pareas_id']) ? $this->getAPIPAreas($data['pareas_id']) : [];
        $data['socioEconomic'] = !empty($data['socioE_ids']) ? $this->getAPISocioE($data['socioE_ids']) : [];

        // ----- Six P’s (publication, patent, product, people, place, policy) -----
        $data['sixps'] = [
            'publication' => $this->getAPIPublication($id),
            'patent' => $this->getAPIPatent($id),
            'product' => $this->getAPIProduct($id),
            'people' => $this->getAPIPeople($id),
            'place' => $this->getAPIPlace($id),
            'policy' => $this->getAPIPolicy($id),
        ];

        // ----- Technicom -----
        $data['technicom_classification'] = !empty($data['cl_ids'])
            ? $this->getAPIClassTechnicom($data['cl_ids'])
            : [];

        // ----- Additional SixPs summary text -----
        $data['sixp_publication'] = $this->getAPIPubli($id);
        $data['sixp_patent'] = $this->getAPIPat($id);
        $data['sixp_product'] = $this->getAPIProd($id);
        $data['sixp_people'] = $this->getAPIPpl($id);
        $data['sixp_place'] = $this->getAPIPlce($id);
        $data['sixp_policy'] = $this->getAPIPol($id);

        // ----- Lead Agency, Sites, Researcher -----
        $data['lead_implementing_agency'] = $this->getAPIAgencies($data['implementing_agency_id']);
        $data['sites'] = $this->getAPIImplementationSites($data['submission_id']);
        $data['budget_by_site'] = $this->getAPISitesBudget($data['submission_id']);
        $researcher = $this->getAPIResearcher($data['researcher_id'], $data['submission_id']);

        // ✅ Convert sex to string before assigning to payload
        if ($researcher && isset($researcher->sex)) {
            $researcher->sex = (string) $researcher->sex;
        }

        $data['researcher'] = $researcher;
        // ----- Clean up -----
        unset(
            $data['implementing_agency_id'],
            $data['co_implementing_agency_ids'],
            $data['cooperating_agencies'],
            $data['sdg_ids'],
            $data['pillars_id'],
            $data['pareas_id'],
            $data['socioE_ids'],
            $data['program_id_temp'],
            $data['agency_id']
        );

        return json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }



    private function getAPILIBData($submissionId)
    {
        // Preload lookup data once
        $psLookup = PersonalService::pluck('title', 'ps_id')
            ->toArray();

        $mooeLookup = MOOE::pluck('title', 'mooe_id')
            ->toArray();

        $mooeSubcatLookup = MOOESubcategories::pluck('title', 'mooe_subcat_id')
            ->toArray();

        $mooeItemLookup = MOOEItems::pluck('title', 'mooe_item_id')
            ->toArray();

        $agencyLookup = Agencies::select('agency_id', 'title', 'code')
            ->get()
            ->keyBy('agency_id');

        $libs = SubmissionLib::where('submission_id', $submissionId)
            ->get();

        // Preload all LIB items at once
        $items = SubmissionLibItems::whereIn('lib_id', $libs->pluck('lib_id'))
            ->get()
            ->groupBy('lib_id');

        // ✅ Map results efficiently
        return $libs->map(function ($lib) use ($items, $psLookup, $mooeLookup, $mooeSubcatLookup, $mooeItemLookup, $agencyLookup) {
            $libItems = $items[$lib->lib_id] ?? collect();

            $ps = $libItems->where('item', 1)->values()->map(function ($item) use ($agencyLookup, $psLookup) {
                // Determine which agency to use
                $agencyId = ($item->counterpart_agency_id && $item->counterpart_agency_id != 0)
                    ? $item->counterpart_agency_id
                    : $item->agency_id;

                // Lookup
                $agency = $agencyLookup[$agencyId] ?? null;

                // If no agency found or agency_id = 0 → default to DOST-GIA
                if (!$agency || $agencyId == 0) {
                    $agency = (object) [
                        'agency_id' => 0,
                        'title' => 'DOST-GIA',
                        'code' => 'DOST-GIA'
                    ];
                }


                return [
                    'cost_type' => (string) ($item->cost_type ?? '0'),
                    'funding_agency' => [false],
                    'imp_mon_agency' => [],
                    'counterpart_dost' => [
                        'agency_id' => (string) ($agencyId ?? ''),
                        'name' => $agency->title ?? '',
                        'acronym' => $agency->code ?? '',
                    ],
                    'ps_type' => (string) ($item->ps_type ?? '0'),
                    'num_position' => (string) ($item->ps_quantity ?? '0'),
                    'num_duration' => (string) ($item->ps_num_duration ?? '0'),
                    'percent_devoted' => (string) ($item->percent_devoted ?? '0'),
                    'responsibilities' => $item->responsibilities ?? '',
                    'amount' => (string) number_format($item->amount ?? 0, 2, '.', ''),
                    'mode_payment' => 'month',
                    'position' => [
                        'position_id' => (string) ($item->ps_item_id ?? '0'),
                        'year_rate' => (string) date('Y'),
                        'position_name_id' => (string) ($item->ps_item_id ?? '0'),
                        'position_name' => $psLookup[$item->ps_item_id] ?? '',
                        'rate' => (string) number_format($item->amount ?? 0, 2, '.', ''),
                    ],
                ];
            });


            $mooe = $libItems->where('item', 2)->values()->map(function ($item) use ($mooeLookup, $mooeSubcatLookup, $mooeItemLookup, $agencyLookup) {
                $agencyId = ($item->counterpart_agency_id && $item->counterpart_agency_id != 0)
                    ? $item->counterpart_agency_id
                    : $item->agency_id;

                $agency = $agencyLookup[$agencyId] ?? null;

                // ✅ Add this fallback (same as PS/CO)
                if (!$agency || $agencyId == 0) {
                    $agency = (object) [
                        'agency_id' => 0,
                        'title' => 'DOST-GIA',
                        'code' => 'DOST-GIA'
                    ];
                }

                return [
                    'cost_type' => (string) ($item->cost_type ?? '0'),
                    'funding_agency' => [false],
                    'imp_mon_agency' => [],
                    'counterpart_dost' => [
                        'agency_id' => (string) ($agencyId ?? ''),
                        'name' => $agency->title ?? '',
                        'acronym' => $agency->code ?? '',
                    ],
                    'mooe_id' => (string) ($item->mooe_id ?? '0'),
                    'mooe_classification' => $mooeLookup[$item->mooe_id] ?? '',
                    'mooe_subcategory' => $mooeSubcatLookup[$item->mooe_subcat_id] ?? '',
                    'mooe_subcategory_id' => (string) ($item->mooe_subcat_id ?? '0'),
                    'mooe_item_id' => (string) ($item->mooe_item_id ?? '0'),
                    'mooe_item' => $mooeItemLookup[$item->mooe_item_id] ?? '',
                    'uacs_code' => '',
                    'mooe_specification' => $item->mooe_specification ?? '',
                    'amount' => (string) number_format($item->amount ?? 0, 2, '.', ''),
                ];
            });


            $co = $libItems->where('item', 3)->values()->map(function ($item) use ($agencyLookup) {
                $agencyId = ($item->counterpart_agency_id && $item->counterpart_agency_id != 0)
                    ? $item->counterpart_agency_id
                    : $item->agency_id;

                $agency = $agencyLookup[$agencyId] ?? null;

                // ✅ Add this fallback (same as PS/CO)
                if (!$agency || $agencyId == 0) {
                    $agency = (object) [
                        'agency_id' => 0,
                        'title' => 'DOST-GIA',
                        'code' => 'DOST-GIA'
                    ];
                }

                return [
                    'cost_type' => (string) ($item->cost_type ?? '0'),
                    'funding_agency' => [false],
                    'imp_mon_agency' => [],
                    'counterpart_dost' => [
                        'agency_id' => (string) ($agencyId ?? ''),
                        'name' => $agency->title ?? '',
                        'acronym' => $agency->code ?? '',
                    ],
                    'co_quantity' => (string) ($item->co_quantity ?? '0'),
                    'co_amount' => (string) number_format($item->co_amount ?? 0, 2, '.', ''),
                    'co_description' => $item->co_description ?? '',
                    'amount' => (string) number_format($item->amount ?? 0, 2, '.', ''),
                ];
            });


            return [
                'lib_id' => (string) $lib->lib_id,
                'current_funding' => (string) number_format($lib->current_funding ?? 0, 2, '.', ''),
                'saving' => (string) number_format($lib->saving ?? 0, 2, '.', ''),
                'split_fund' => (string) number_format($lib->split_fund ?? 0, 2, '.', ''),
                'within_ceiling' => (string) number_format($lib->within_ceiling ?? 0, 2, '.', ''),
                'above_ceiling' => (string) number_format($lib->above_ceiling ?? 0, 2, '.', ''),
                'status' => (string) ($lib->status ?? '0'),
                'remarks' => $lib->remarks ?? '',
                'lib_revision_id' => (string) ($lib->lib_revision_id ?? '0'),
                'draft_lib_revision_id' => (string) ($lib->draft_lib_revision_id ?? '0'),
                'year' => (string) ($lib->cyear ?? '1'),
                'project_id' => $this->getProjectCodeBySubmission($lib->submission_id),
                'ps' => $ps,
                'mooe' => $mooe,
                'co' => $co,
            ];
        });
    }


    private function getProjectCodeBySubmission($submissionId)
    {
        return DB::table('utxvj_pm_submission_data')
            ->where('submission_id', $submissionId)
            ->value('proposal_code') ?? '';
    }


    private function getAPIProgramData($id, $remarks, $agencyId = 0)
    {
        $program = DB::table('utxvj_pm_submissions as s')
            ->leftJoin('utxvj_pm_submission_data as sd', 'sd.submission_id', '=', 's.submission_id')
            ->leftJoin('utxvj_pm_call_proposals as c', 'c.call_proposal_id', '=', 's.call_proposal_id')
            ->select([
                's.proposal_type',
                'sd.proposal_code as program_id',
                'sd.public_title as program_title',
                'sd.target_start_date as start_date',
                'sd.target_completion_date as end_date',
                'sd.executive_summary',
                'c.call_proposal_id as call_id',
                'c.title as call_name',
                'c.agency_id',
                's.proposal_classification',
                'sd.date_submitted'
            ])
            ->where('s.submission_id', $id)
            ->first();

        if (!$program) return json_encode(['error' => 'not found']);

        $result = (array) $program;
        $result['remarks'] = $remarks;
        $result['is_dostco_call'] = $result['agency_id'] == 0 ? 1 : 0;
        $result['researcher'] = [];
        $result['equipment'] = [];

        return json_encode($result, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    private function getAPIAgencies($ids)
    {
        $idq = trim($ids, ',"');

        return DB::table('utxvj_pm_agencies')
            ->select('agency_id', 'title as name', 'code as acronym')
            ->whereIn('agency_id', explode(',', $idq))
            ->get();
    }

    private function getAPISDG($ids)
    {
        $idq = trim($ids, ',"');

        return DB::table('utxvj_pm_sd_goals')
            ->select('sdg_id', 'title as sdg_title')
            ->whereIn('sdg_id', explode(',', $idq))
            ->get();
    }

    private function getAPISocioE($ids)
    {
        $idq = trim($ids, ',"');

        return DB::table('utxvj_pm_socioeconomic')
            ->select('socioE_id', 'title as socioeconomic_title')
            ->whereIn('socioE_id', explode(',', $idq))
            ->get();
    }

    private function getAPIPillars($ids)
    {
        $idq = trim($ids, ',"');

        return DB::table('utxvj_pm_dost_pillars')
            ->select('pillars_id', 'title as pillars_title')
            ->whereIn('pillars_id', explode(',', $idq))
            ->get();
    }

    private function getAPIPAreas($ids)
    {
        $idq = trim($ids, ',"');

        return DB::table('utxvj_pm_pillarspriorityareas')
            ->select('pareas_id', 'title as pareas_title')
            ->whereIn('pareas_id', explode(',', $idq))
            ->get();
    }

    private function getAPIClassTechnicom($ids)
    {
        $idq = trim($ids, ',"');

        return DB::table('utxvj_pm_classification_technicom')
            ->select('cl_id', 'title')
            ->whereIn('cl_id', explode(',', $idq))
            ->get();
    }

    private function getAPIPublication($id)
    {
        $results1 = DB::table('utxvj_pm_submission_data as sd')
            ->leftJoin('utxvj_pm_sixpsadditional as sa', 'sa.submission_id', '=', 'sd.submission_id')
            ->where('sd.submission_id', $id)
            ->get();

        $results2 = DB::table('utxvj_pm_sixps')
            ->pluck('description', 'sixps_id');

        $publications = [];

        foreach ($results1 as $submission) {
            $sixps = explode('","', trim($submission->six_p_publication, '"'));
            foreach ($sixps as $sixp) {
                $desc = $results2[$sixp] ?? 'No description available';
                $value = match ((int) $sixp) {
                    1 => $submission->pub_isoscopus ?? '',
                    2 => $submission->pub_highimpact ?? '',
                    3 => $submission->pub_industry ?? '',
                    default => ''
                };
                $publications[] = [
                    'six_p_publication' => $sixp,
                    'title' => $desc,
                    'value' => $value
                ];
            }
        }

        return $publications;
    }

    private function getAPIPatent($id)
    {
        $results1 = DB::table('utxvj_pm_submission_data as sd')
            ->leftJoin('utxvj_pm_sixpsadditional as sa', 'sa.submission_id', '=', 'sd.submission_id')
            ->where('sd.submission_id', $id)
            ->get();

        $results2 = DB::table('utxvj_pm_sixps')->pluck('description', 'sixps_id');

        $patents = [];

        foreach ($results1 as $submission) {
            $sixps = explode('","', trim($submission->six_p_patent, '"'));
            foreach ($sixps as $sixp) {
                $desc = $results2[$sixp] ?? 'No description available';
                $value = match ((int) $sixp) {
                    4 => $submission->pat_volume ?? '',
                    5 => $submission->pat_success ?? '',
                    6 => $submission->pat_globalPat ?? '',
                    7 => $submission->pat_um ?? '',
                    8 => $submission->pat_citations ?? '',
                    9 => $submission->pat_percentCited ?? '',
                    10 => $submission->pat_umFiled ?? '',
                    11 => $submission->pat_umGranted ?? '',
                    12 => $submission->pat_ipFiled ?? '',
                    13 => $submission->pat_granted ?? '',
                    default => ''
                };
                $patents[] = [
                    'six_p_patent' => $sixp,
                    'title' => $desc,
                    'value' => $value
                ];
            }
        }

        return $patents;
    }

    private function getAPIProduct($id)
    {
        $results1 = DB::table('utxvj_pm_submission_data as sd')
            ->leftJoin('utxvj_pm_sixpsadditional as sa', 'sa.submission_id', '=', 'sd.submission_id')
            ->where('sd.submission_id', $id)
            ->get();

        $results2 = DB::table('utxvj_pm_sixps')->pluck('description', 'sixps_id');

        $products = [];

        foreach ($results1 as $submission) {
            $sixps = explode('","', trim($submission->six_p_product, '"'));
            foreach ($sixps as $sixp) {
                $desc = $results2[$sixp] ?? 'No description available';
                $value = $submission->{'prod_' . match ((int) $sixp) {
                    16 => 'trl1', 17 => 'trl2', 18 => 'trl3', 19 => 'trl4',
                    20 => 'trl5', 21 => 'trl6', 22 => 'trl7', 23 => 'trl8',
                    24 => 'trl9', 25 => 'investment', 26 => 'rdTechtransfer',
                    27 => 'rdExtension', 28 => 'integrated', 29 => 'canvasDev',
                    30 => 'rdCommercialized', default => 'rdIdeation'
                }} ?? '';

                $products[] = [
                    'six_p_product' => $sixp,
                    'title' => $desc,
                    'value' => $value
                ];
            }
        }

        return $products;
    }

    private function getAPIPeople($id)
    {
        $results1 = DB::table('utxvj_pm_submission_data as sd')
            ->leftJoin('utxvj_pm_sixpsadditional as sa', 'sa.submission_id', '=', 'sd.submission_id')
            ->where('sd.submission_id', $id)
            ->get();

        $results2 = DB::table('utxvj_pm_sixps')->pluck('description', 'sixps_id');

        $people = [];

        foreach ($results1 as $submission) {
            $sixps = explode('","', trim($submission->six_p_people, '"'));
            foreach ($sixps as $sixp) {
                $desc = $results2[$sixp] ?? 'No description available';
                $value = match ((int) $sixp) {
                    31 => $submission->ppl_gradStudies ?? '',
                    32 => $submission->ppl_profDev ?? '',
                    33 => $submission->ppl_policies ?? '',
                    34 => $submission->ppl_stMsmes ?? '',
                    35 => $submission->ppl_stiJobs ?? '',
                    36 => $submission->ppl_stStartups ?? '',
                    37 => $submission->ppl_extension ?? '',
                    default => ''
                };
                $people[] = [
                    'six_p_people' => $sixp,
                    'title' => $desc,
                    'value' => $value
                ];
            }
        }

        return $people;
    }

    private function getAPIPlace($id)
    {
        $results1 = DB::table('utxvj_pm_submission_data as sd')
            ->leftJoin('utxvj_pm_sixpsadditional as sa', 'sa.submission_id', '=', 'sd.submission_id')
            ->where('sd.submission_id', $id)
            ->get();

        $results2 = DB::table('utxvj_pm_sixps')->pluck('description', 'sixps_id');

        $places = [];

        foreach ($results1 as $submission) {
            $sixps = explode('","', trim($submission->six_p_place, '"'));
            foreach ($sixps as $sixp) {
                $desc = $results2[$sixp] ?? 'No description available';
                $value = match ((int) $sixp) {
                    38 => $submission->pp_projects ?? '',
                    39 => $submission->pp_incubatees ?? '',
                    40 => $submission->pp_investment ?? '',
                    41 => $submission->pp_pesoValue ?? '',
                    42 => $submission->pp_privateS ?? '',
                    43 => $submission->pp_industryCollab ?? '',
                    44 => $submission->pp_commCollab ?? '',
                    45 => $submission->pp_grants ?? '',
                    46 => $submission->pp_umCommercialized ?? '',
                    default => ''
                };
                $places[] = [
                    'six_p_place' => $sixp,
                    'title' => $desc,
                    'value' => $value
                ];
            }
        }

        return $places;
    }

    private function getAPIPolicy($id)
    {
        $results1 = DB::table('utxvj_pm_submission_data as sd')
            ->leftJoin('utxvj_pm_sixpsadditional as sa', 'sa.submission_id', '=', 'sd.submission_id')
            ->where('sd.submission_id', $id)
            ->get();

        $results2 = DB::table('utxvj_pm_sixps')->pluck('description', 'sixps_id');

        $policies = [];

        foreach ($results1 as $submission) {
            $sixps = explode('","', trim($submission->six_p_policy, '"'));
            foreach ($sixps as $sixp) {
                $desc = $results2[$sixp] ?? 'No description available';
                $value = ((int) $sixp === 48) ? ($submission->pol_policies ?? '') : '';
                $policies[] = [
                    'six_p_policy' => $sixp,
                    'title' => $desc,
                    'value' => $value
                ];
            }
        }

        return $policies;
    }

    // ----------------- SIX P’s STRING SUMMARY HELPERS -----------------
    private function getAPIPubli($id)
    {
        $rows = DB::table('utxvj_pm_submission_data as sd')
            ->leftJoin('utxvj_pm_sixpsadditional as sa', 'sa.submission_id', '=', 'sd.submission_id')
            ->where('sd.submission_id', $id)
            ->get();

        $descriptions = DB::table('utxvj_pm_sixps')->pluck('description', 'sixps_id');
        $output = '';

        foreach ($rows as $r) {
            $sixps = explode('","', trim($r->six_p_publication, '"'));
            foreach ($sixps as $sixp) {
                $desc = $descriptions[$sixp] ?? 'No description';
                switch ((int)$sixp) {
                    case 1: $output .= "Number of ISI-/SCOPUS-indexed publications: ".($r->pub_isoscopus ?? '')."\n"; break;
                    case 2: $output .= "High impact factor journal publication: ".($r->pub_highimpact ?? '')."\n"; break;
                    case 3: $output .= "Industry Article Citation Impact: ".($r->pub_industry ?? '')."\n"; break;
                }
            }
        }
        return $output;
    }

    private function getAPIPat($id)
    {
        $rows = DB::table('utxvj_pm_submission_data as sd')
            ->leftJoin('utxvj_pm_sixpsadditional as sa', 'sa.submission_id', '=', 'sd.submission_id')
            ->where('sd.submission_id', $id)
            ->get();

        $descriptions = DB::table('utxvj_pm_sixps')->pluck('description', 'sixps_id');
        $output = '';

        foreach ($rows as $r) {
            $sixps = explode('","', trim($r->six_p_patent, '"'));
            foreach ($sixps as $sixp) {
                switch ((int)$sixp) {
                    case 4:  $output .= "Total Patent Volume: ".($r->pat_volume ?? '')."\n"; break;
                    case 5:  $output .= "Total Patent Success: ".($r->pat_success ?? '')."\n"; break;
                    case 6:  $output .= "Number of Global Patents: ".($r->pat_globalPat ?? '')."\n"; break;
                    case 7:  $output .= "Number of Utility Models: ".($r->pat_um ?? '')."\n"; break;
                    case 8:  $output .= "Patent Citations: ".($r->pat_citations ?? '')."\n"; break;
                    case 9:  $output .= "Percent of Patents Cited: ".($r->pat_percentCited ?? '')."\n"; break;
                    case 10: $output .= "Utility Models filed: ".($r->pat_umFiled ?? '')."\n"; break;
                    case 11: $output .= "Utility Models granted: ".($r->pat_umGranted ?? '')."\n"; break;
                    case 12: $output .= "IP Patents filed: ".($r->pat_ipFiled ?? '')."\n"; break;
                    case 13: $output .= "Patents granted: ".($r->pat_granted ?? '')."\n"; break;
                }
            }
        }
        return $output;
    }

    private function getAPIProd($id)
    {
        $rows = DB::table('utxvj_pm_submission_data as sd')
            ->leftJoin('utxvj_pm_sixpsadditional as sa', 'sa.submission_id', '=', 'sd.submission_id')
            ->where('sd.submission_id', $id)
            ->get();

        $output = '';

        foreach ($rows as $r) {
            $sixps = explode('","', trim($r->six_p_product, '"'));
            foreach ($sixps as $sixp) {
                $map = [
                    14 => 'R&D Ideation',
                    16 => 'TRL 1', 17 => 'TRL 2', 18 => 'TRL 3',
                    19 => 'TRL 4', 20 => 'TRL 5', 21 => 'TRL 6',
                    22 => 'TRL 7', 23 => 'TRL 8', 24 => 'TRL 9',
                    25 => 'Investment & Market Readiness',
                    26 => 'Tech Transfer Modalities',
                    27 => 'R&D leading to Extension',
                    28 => 'Integrated Market Information',
                    29 => 'Business Canvas Developed',
                    30 => 'R&D Product Commercialized'
                ];
                $col = match ((int)$sixp) {
                    14 => 'prod_rdIdeation', 16 => 'prod_trl1', 17 => 'prod_trl2', 18 => 'prod_trl3',
                    19 => 'prod_trl4', 20 => 'prod_trl5', 21 => 'prod_trl6', 22 => 'prod_trl7',
                    23 => 'prod_trl8', 24 => 'prod_trl9', 25 => 'prod_investment',
                    26 => 'prod_rdTechtransfer', 27 => 'prod_rdExtension', 28 => 'prod_integrated',
                    29 => 'prod_canvasDev', 30 => 'prod_rdCommercialized', default => null
                };
                if ($col) $output .= "{$map[$sixp]}: ".($r->$col ?? '')."\n";
            }
        }
        return $output;
    }

    private function getAPIPpl($id)
    {
        $rows = DB::table('utxvj_pm_submission_data as sd')
            ->leftJoin('utxvj_pm_sixpsadditional as sa', 'sa.submission_id', '=', 'sd.submission_id')
            ->where('sd.submission_id', $id)
            ->get();

        $output = '';

        foreach ($rows as $r) {
            $sixps = explode('","', trim($r->six_p_people, '"'));
            foreach ($sixps as $sixp) {
                switch ((int)$sixp) {
                    case 31: $output .= "Graduate Studies supported: ".($r->ppl_gradStudies ?? '')."\n"; break;
                    case 32: $output .= "Continuing Professional Development: ".($r->ppl_profDev ?? '')."\n"; break;
                    case 33: $output .= "Policies developed or filed: ".($r->ppl_policies ?? '')."\n"; break;
                    case 34: $output .= "S&T MSMEs assisted: ".($r->ppl_stMsmes ?? '')."\n"; break;
                    case 35: $output .= "STI jobs created: ".($r->ppl_stiJobs ?? '')."\n"; break;
                    case 36: $output .= "S&T startups/enterprises created: ".($r->ppl_stStartups ?? '')."\n"; break;
                    case 37: $output .= "Extension beneficiaries trained: ".($r->ppl_extension ?? '')."\n"; break;
                }
            }
        }
        return $output;
    }

    private function getAPIPlce($id)
    {
        $rows = DB::table('utxvj_pm_submission_data as sd')
            ->leftJoin('utxvj_pm_sixpsadditional as sa', 'sa.submission_id', '=', 'sd.submission_id')
            ->where('sd.submission_id', $id)
            ->get();

        $output = '';

        foreach ($rows as $r) {
            $sixps = explode('","', trim($r->six_p_place, '"'));
            foreach ($sixps as $sixp) {
                switch ((int)$sixp) {
                    case 38: $output .= "Joint industry projects: ".($r->pp_projects ?? '')."\n"; break;
                    case 39: $output .= "Incubatees assisted: ".($r->pp_incubatees ?? '')."\n"; break;
                    case 40: $output .= "Investments/grants: ".($r->pp_investment ?? '')."\n"; break;
                    case 41: $output .= "Peso value of industry research: ".($r->pp_pesoValue ?? '')."\n"; break;
                    case 42: $output .= "Private sector funders: ".($r->pp_privateS ?? '')."\n"; break;
                    case 43: $output .= "Industry collaborators: ".($r->pp_industryCollab ?? '')."\n"; break;
                    case 44: $output .= "Community collaborators: ".($r->pp_commCollab ?? '')."\n"; break;
                    case 45: $output .= "Private sector grants/contracts: ".($r->pp_grants ?? '')."\n"; break;
                    case 46: $output .= "Utility models commercialized: ".($r->pp_umCommercialized ?? '')."\n"; break;
                }
            }
        }
        return $output;
    }

    private function getAPIPol($id)
    {
        $rows = DB::table('utxvj_pm_submission_data as sd')
            ->leftJoin('utxvj_pm_sixpsadditional as sa', 'sa.submission_id', '=', 'sd.submission_id')
            ->where('sd.submission_id', $id)
            ->get();

        $output = '';

        foreach ($rows as $r) {
            $sixps = explode('","', trim($r->six_p_policy, '"'));
            foreach ($sixps as $sixp) {
                if ((int)$sixp === 48) {
                    $output .= "Policies or legislative bills developed: ".($r->pol_policies ?? '')."\n";
                }
            }
        }
        return $output;
    }

    private function getAPIImplementationSites($id)
    {
        return DB::table('utxvj_pm_submission_implementation_sites as i')
            ->leftJoin('utxvj_pm_municipalities as m', 'm.municipality_id', '=', 'i.municipality_id')
            ->leftJoin('utxvj_pm_provinces as p', 'p.province_id', '=', 'm.province_id')
            ->leftJoin('utxvj_pm_regions as r', 'r.region_id', '=', 'm.region_id')
            ->leftJoin('utxvj_pm_countries as c', 'i.country_id', '=', 'c.country_id')
            ->leftJoin('utxvj_pm_barangays as b', 'i.barangay_id', '=', 'b.barangay_id')
            ->where('i.submission_id', $id)
            ->select([
                'i.site_id',
                'i.site as implementation_sites',
                'm.municipality_id',
                'm.title as municipality',
                DB::raw("COALESCE(m.district,'0') as district"),
                'p.province_id',
                'p.title as province',
                'r.region_id',
                'r.title as region',
                'b.barangay_id',
                'b.title as barangay',
                'i.foreign_barangay',
                'i.foreign_municipality',
                'i.foreign_district',
                'i.foreign_province',
                'i.foreign_region',
                'c.country_id',
                'c.title as country'
            ])
            ->get();
    }

    private function getAPISitesBudget($id)
    {
        return DB::table('utxvj_pm_submission_implementation_sites_budget as i')
            ->leftJoin('utxvj_pm_submission_implementation_sites as s', 's.site_id', '=', 'i.site_id')
            ->where('i.submission_id', $id)
            ->orderBy('i.count_year')
            ->select([
                'i.site_budget_id',
                'i.count_year as year',
                's.site_id',
                's.site',
                'i.ps as site_ps',
                'i.mooe as site_mooe',
                'i.co as site_eo',
            ])
            ->get();
    }

    private function getAPIResearcher($researcherIdOrUserId, $submissionId = null)
    {
        // 1️⃣ If researcherIdOrUserId is empty, try to resolve via submission_id
        if (empty($researcherIdOrUserId) && $submissionId) {
            $researcherIdOrUserId = DB::table('utxvj_pm_submissions')
                ->where('submission_id', $submissionId)
                ->value('user_id'); // fallback from submissions table
        }

        // 3️⃣ Fetch researcher details (join to agency, title, user email)
        $researcher = DB::table('utxvj_pm_user_data as r')
            ->leftJoin('utxvj_pm_agencies as a', 'a.agency_id', '=', 'r.institution_id')
            ->leftJoin('users as u', 'u.id', '=', 'r.user_id')
            ->leftJoin('utxvj_pm_user_titles as t', 't.title_id', '=', 'r.title_id')
            ->where('r.user_id', $researcherIdOrUserId)
            ->select([
                'r.dost_researcher_id as researcher_id',
                't.title',
                'r.last_name',
                'r.first_name',
                'r.middle_name',
                'r.suffix_name as suffix',
                'r.gender as sex',
                'a.title as affiliation',
                'a.agency_id as affiliation_id',
                'r.address',
                'r.landline as tel_number',
                DB::raw("'fax_number' as fax_number"),
                'u.email',
                DB::raw("COALESCE(r.nrcp_member, '') as nrcp_member"),
                'r.expertise',
            ])
            ->first();

        return $researcher;
    }



    private function getAPIProgramCode($id)
    {
        return DB::table('utxvj_pm_submission_data')
            ->where('submission_id', $id)
            ->value('proposal_code');
    }













}


