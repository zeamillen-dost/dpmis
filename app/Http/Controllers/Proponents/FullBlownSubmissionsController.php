<?php

namespace App\Http\Controllers\Proponents;
use App\Models\SubmissionDataAuditTrail;
use App\Models\SubmissionLibItemsAuditTrails;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Validator;
use App\Http\Controllers\Controller;
use App\Models\ConceptFile;
use App\Models\Libraries\MOOE;
use App\Models\Libraries\MOOEItems;
use App\Models\Libraries\MOOESubcategories;
use App\Models\Libraries\Supplementaries;
use App\Models\SiteOfImplementation;
use App\Models\SubmissionFiles;
use App\Models\SubmissionLibItems;
use App\Models\SubmissionStatuses;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB; 

use App\Models\Libraries\HNRDA;
use App\Models\Libraries\HNRDAItems;
use App\Models\Libraries\SDG;
use App\Models\Libraries\DostPillars;
use App\Models\Libraries\PriorityAreas;
use App\Models\Libraries\Socioeconomic;
use App\Models\Libraries\Portfolio;
use App\Models\Libraries\Agencies;
use App\Models\Libraries\Barangay;
use App\Models\Libraries\Municipality;
use App\Models\Libraries\Province;
use App\Models\Libraries\Region;
use App\Models\Libraries\Country;
use App\Models\CallProposals;
use App\Models\Submissions;
use App\Models\SubmissionData;
use App\Models\SubmissionSixPs;
use App\Models\SubmissionProponents;
use App\Models\Logs;
use App\Models\User;
use App\Models\UserData;
use App\Models\SubmissionLib;
use Carbon\Carbon;
use App\Models\Libraries\PersonalService;
use App\Models\Libraries\PersonalServiceItems;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use App\Models\UserRoles;
use App\Models\Libraries\ProponentRoles; 
use App\Models\ConceptProposal;
use App\Models\Transitions;
use App\Models\Libraries\Seniors;
use App\Models\Libraries\ResearchGrantTypes;
use Illuminate\Support\Facades\Mail;
use App\Mail\StatusNotificationMail;
use App\Models\EmailTemplate;
use App\Models\Libraries\SixPsAdditional;
use App\Models\SubmissionProgramEquipments;
use Illuminate\Validation\Rule;
use App\Models\FtmProgress;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;



class FullBlownSubmissionsController extends Controller
{
    //
    public function index(){
        $user = Auth::user()->load('roles');
    
        if (!$user->hasRole(['Proponent'])) {} 
        else if($user->hasRole('Project Monitoring Staff (NRCP)')){} 
        else if($user->hasRole('Project Monitoring Staff (PCIEERD)')){}
        else if($user->hasRole('Project Monitoring Staff (PCHRD)')){}
        else if($user->hasRole('Project Monitoring Staff (PCAARRD)')){}
        else if($user->hasRole('Proponent')){} 
        else{
            return redirect()->route('access.denied');
        }

        return Inertia::render('Submissions/FullBlownList', [
            'user' => $user
        ]);
    }

    public function fetchFullBlownList(Request $request){
        $user = Auth::user()->load('roles');
        
        $search = $request->input('search');
        $sortBy = $request->input('sortBy', 'submission_id');
        $sortDir = $request->input('sortDir', 'desc');
        $limit = $request->input('limit', 10); // default 10 per page

        $query = Submissions::with(
            "submissionData.implementingAgency.region",
            "program.submissionData", 
            "currentStatus", 
            "statuses", 
            "lib", 
            "files",
            "cfp",
            "teams",
            "projectLead"
        );

        // Search by title
        if (!empty($search)) {
            $query->whereHas('submissionData', function ($q) use ($search) {
                $q->where('public_title', 'like', '%' . $search . '%');
            });
        }
        $query->orderBy($sortBy, $sortDir);
        $submissions = $query->paginate($limit);

        if ($user->hasRole('Administrator')) {
            //Get all Submissions

        } else if($user->hasRole('Project Monitoring Staff (NRCP)'))
        {

        } else if($user->hasRole('Project Monitoring Staff (PCIEERD)'))
        {

        }else if($user->hasRole('Project Monitoring Staff (PCHRD)'))
        {

        }else if($user->hasRole('Project Monitoring Staff (PCAARRD)'))
        {

        }else if($user->hasRole('Proponent'))
        {             
            $query->where('user_id', $user->id);
        } else{
            return redirect()->route('access.denied');
        }

        $query->orderBy($sortBy, $sortDir);
        $submissions = $query->paginate($limit);

        return response()->json($submissions);
    }

    //Display
    public function create(Request $request, $submissionId = null){

        $step = $request->query('step', 1);
        $submission = null;
        if ($submissionId) {
            $submission = Submissions::with([
                'submissionData',
                'conceptProposal.callProposal',
                'conceptProposal.cooperatingAgency',
                'conceptProposal.siteOfImplementations',
            ])->find($submissionId);
        }

        $hnrda = HNRDA::all();
        $hnrdaItems = HNRDAItems::all();
        $sdg = SDG::all();
        $dostPillars = DostPillars::all();
        $priorityAreas = PriorityAreas::all();
        $socioeconomic = Socioeconomic::all();
        $portfolio = Portfolio::all();
        $agencies = Agencies::where("is_deleted",0)->get();
        $barangay = Barangay::all();
        $municipality = Municipality::all();
        $province = Province::all();
        $region = Region::all();
        $country = Country::all();
        $personnelServices = PersonalService::all();
        $personnelItemS = PersonalServiceItems::all();

        $cfp = CallProposals::select('title', 'call_proposal_id')
            ->where('enabled', 1)
            ->where('start_date', '<=', now())
            ->where('end_date', '>=', now())
            ->orderBy('call_proposal_id', 'desc')
            ->get();

        $psTypes = PersonalService::where('enabled', 1)
            ->orderBy('title')
            ->get(['ps_id', 'title', 'ps_type']); // keep ps_type (0=Salary, 1=Honoraria)

        $psPositions = PersonalServiceItems::query()
            ->join('utxvj_pm_personal_services as s', 's.ps_id', '=', 'utxvj_pm_personal_service_items.ps_id')
            ->where('utxvj_pm_personal_service_items.enabled', 1)
            ->orderBy('s.title')
            ->orderBy('utxvj_pm_personal_service_items.salary_grade')
            ->get([
                'utxvj_pm_personal_service_items.ps_item_id',
                'utxvj_pm_personal_service_items.ps_id',
                'utxvj_pm_personal_service_items.salary_grade',
                'utxvj_pm_personal_service_items.salary',
                'utxvj_pm_personal_service_items.mode_payment',
                'utxvj_pm_personal_service_items.year_rate',
                's.title as service_title',
                's.ps_type', // propagate 0/1 to the client so you can filter by PS type
            ])
            ->map(function ($row) {
                // Example label: “Research Assistant – SG 12”
                $row->label = trim($row->service_title . ' – SG ' . $row->salary_grade);
                return $row;
            })
            ->values();
        
            $mooe = MOOE::query()
                ->where('enabled', 1)
                ->orderBy('title')
                ->get(['mooe_id','title'])
                ->values();                
            $mooeSubcategories = MOOESubcategories::query()
                ->where('enabled', 1)
                ->orderBy('title')
                ->get(['mooe_subcat_id','mooe_id','title'])
                ->values();               

            $mooeItems = MOOEItems::query()
                ->where('enabled', 1)
                ->orderBy('title')
                ->get(['mooe_item_id','mooe_id','mooe_subcat_id','title','uacs_code'])
                ->values();                
              

        // Pass the data to the Inertia view
        return Inertia::render('Submissions/FullBlown', [
            'submission_id' => $submissionId ?? 0,
            'submission_progress'  => $step,   
            'submission' => $submission,
            'hnrda' => $hnrda,
            'hnrdaItems' => $hnrdaItems,
            'sdg' => $sdg,
            'dostPillars' => $dostPillars,
            'priorityAreas' => $priorityAreas,
            'socioeconomic' => $socioeconomic,
            'portfolio' => $portfolio,
            'agencies' => $agencies,
            'barangay' => $barangay,
            'municipality' => $municipality,
            'province' => $province,
            'region' => $region,
            'country' => $country,
            'cfp' => $cfp,
            'psTypes'     => $psTypes,
            'psPositions' => $psPositions,
            'mooe'            => $mooe,
            'mooeSubcategories'=> $mooeSubcategories,
            'mooeItems'       => $mooeItems,
        ]);
    }

    //Add New Submission
    public function store(Request $request)
    {
        $validated = $request->validate([
            'call_proposal_id' => 'nullable|integer',
            'proposal_type' => 'required|integer',
            'proposal_classification' => 'required|integer',
            'backlog' => 'nullable|integer',
        ]);
    
        $user_id = Auth::user()->id;
        $division_id = Auth::user()->division_id ?? 0;
        $submission_progress = 2;
        $now = now();

        $data = [
            'proposal_type' => $validated['proposal_type'],
            'proposal_classification' => $validated['proposal_classification'],
            'call_proposal_id' => $validated['call_proposal_id'],
            'backlog' => $validated['backlog'] ?? 0,
            'submission_progress' => $submission_progress,
            'last_modified' => $now,
            'user_id' => $user_id,
            'division_id' => $division_id,
            'agency_id' => 0,
            'reference_id' => 0,
            'api_status' => 0,
            'evaluating_agency' => 0,
            'pm_id' => 0,
            'voucher_code' => "",
            'revision_id' => 0,
            'draft_revision_id' => 0,
            'division_id' => 0,
        ];
      
        DB::beginTransaction();
        try {
            $submission = Submissions::create($data);
            SubmissionData::create([
                'submission_id' => $submission->submission_id,
                'public_title' => 'Untitled',
                'socioE_ids' => '',
                'portfolio_ids' => '',
                'scientific_title' => '',
                // 'description' => '',
                'methodology' => '',
                'co_implementing_agency_ids' => '',
                'monitoring_agency_ids' => '',
                'evaluating_agency_ids' => '',
                'proponent_agency_ids' => '',
                'prexc_id' => 0,
                'dost_outcome_id' => 0,
                'sdg_ids' => 0,
                'pdp_id' => 0,
                'pdp_item_id' => 0,
                'hnrda_id' => 0,
                'hnrda_item_id' => 0,
                'social_impact' => '',
                'economic_impact' => '',
                'nonrd_id' => 0,
                'researcher_id' => 0,
                'risks_assumptions' => '',
                'discussion' => '',
                'gad_score' => 0,
                'executive_summary' => '',
                'scientific_framework' => '',
                'proposed_measure' => '',
                'function_id' => 0,
                'marketing_commercial_viability' => '',
                'introduction' => '',
                'project_management' => '',
                'startup_background' => '',
                'results_rd_conducted' => '',
                'cl_ids' => '',
                'revision_id' => 0,
            ]);

            //TODO: Log Action
    
            DB::commit();
            return response()->json(['submission_id' => $submission->submission_id], 201);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['error' => 'Failed to create submission.', 'details' => $e->getMessage()], 500);
        }
    }
    

    //Display details page
    public function show(string $id){
    
    }


    public function revise($id)
    {
        // Just reuse your existing edit() logic
        return $this->edit($id);
    }

    public function edit(string $id){
        $hnrda = HNRDA::all();
        $hnrdaItems = HNRDAItems::all();
        $sdg = SDG::all();
        $dostPillars = DostPillars::all();
        $priorityAreas = PriorityAreas::all();
        $socioeconomic = Socioeconomic::all();
        $portfolio = Portfolio::all();
        $agencies = Agencies::where("is_deleted",0)->get();
        $barangay = Barangay::all();
        $municipality = Municipality::all();
        $province = Province::all();
        $region = Region::all();
        $country = Country::all();


        $submission = Submissions::select('submission_id','submission_progress')->findOrFail($id);
        $forcedStep = request()->get('force_step');
        $cfp = CallProposals::select('title', 'call_proposal_id')
            ->where('enabled', 1)
            ->where('start_date', '<=', now())
            ->where('end_date', '>=', now())
            ->orderBy('call_proposal_id', 'desc')
            ->get();
        
        $psTypes = PersonalService::where('enabled', 1)
            ->orderBy('title')
            ->get(['ps_id', 'title', 'ps_type']); // keep ps_type (0=Salary, 1=Honoraria)

        $psPositions = PersonalServiceItems::query()
            ->join('utxvj_pm_personal_services as s', 's.ps_id', '=', 'utxvj_pm_personal_service_items.ps_id')
            ->where('utxvj_pm_personal_service_items.enabled', 1)
            ->orderBy('s.title')
            ->orderBy('utxvj_pm_personal_service_items.salary_grade')
            ->get([
                'utxvj_pm_personal_service_items.ps_item_id',
                'utxvj_pm_personal_service_items.ps_id',
                'utxvj_pm_personal_service_items.salary_grade',
                'utxvj_pm_personal_service_items.salary',
                'utxvj_pm_personal_service_items.mode_payment',
                'utxvj_pm_personal_service_items.year_rate',
                's.title as service_title',
                's.ps_type', // propagate 0/1 to the client so you can filter by PS type
            ])
            ->map(function ($row) {
                // Example label: “Research Assistant – SG 12”
                $row->label = trim($row->service_title . ' – SG ' . $row->salary_grade);
                return $row;
            })
            ->values();

            $mooe = MOOE::query()
                ->where('enabled', 1)
                ->orderBy('title')
                ->get(['mooe_id','title'])
                ->values();                
            $mooeSubcategories = MOOESubcategories::query()
                ->where('enabled', 1)
                ->orderBy('title')
                ->get(['mooe_subcat_id','mooe_id','title'])
                ->values();               

            $mooeItems = MOOEItems::query()
                ->where('enabled', 1)
                ->orderBy('title')
                ->get(['mooe_item_id','mooe_id','mooe_subcat_id','title','uacs_code'])
                ->values();                

            if($submission){
                // Pass the data to the Inertia view
                return Inertia::render('Submissions/FullBlown', [
                    'submission_id' => $submission->submission_id,
                    'submission_progress' => $forcedStep ?? $submission->submission_progress,
                    'hnrda' => $hnrda,
                    'hnrdaItems' => $hnrdaItems,
                    'sdg' => $sdg,
                    'dostPillars' => $dostPillars,
                    'priorityAreas' => $priorityAreas,
                    'socioeconomic' => $socioeconomic,
                    'portfolio' => $portfolio,
                    'agencies' => $agencies,
                    'barangay' => $barangay,
                    'municipality' => $municipality,
                    'province' => $province,
                    'region' => $region,
                    'country' => $country,
                    'cfp' => $cfp,
                    'psTypes'     => $psTypes,
                    'psPositions' => $psPositions,
                    'mooe'            => $mooe,
                    'mooeSubcategories'=> $mooeSubcategories,
                    'mooeItems'       => $mooeItems,
                ]);
            }else{
                return redirect()->route('access.denied');
            }
    
    }

    public function getStep1($id)
    {
        $submission = Submissions::select(
            'concept_id',
            'call_proposal_id',
            'proposal_type',
            'proposal_classification'
        )->with(['callProposal', 'conceptProposal'])->findOrFail($id);

        return response()->json([
            // match your Pinia store keys:
            'concept_proposal'       => $submission->concept_id,
            'concept_title'          => $submission->conceptProposal?->public_title ?? null,
            'call_proposal_id'      => $submission->call_proposal_id,
            'call_proposal_title'    => $submission->callProposal?->title,
            'proposal_type'          => $submission->proposal_type,
            'proposal_classification'=> $submission->proposal_classification,
        ]);
    }




    public function getStep2b($id)
    {
        $submissionData = SubmissionData::with([
            'submission',
            'sixPs',
            'programEquipments',
              'submission.implementationSites',
        ])->where('submission_id', $id)->firstOrFail();

        return response()->json($submissionData);
    }

    

    

    public function getStep3($id)
    {
        // 1. Get all LIB data
        $submissionLib = SubmissionLib::with(
            'submission',
            'counterPartFunds.agency',
            'items.counterpartAgency'
        )->where('submission_id', $id)->get();

        // 2. Get related FTM progress rows for this submission
        $progressRows = FtmProgress::where('submission_id', $id)
            ->where('is_deleted', 0)
            ->get()
            ->keyBy('lib_id');

        // 3. Attach projectYear into each LIB row
        $submissionLib->transform(function ($lib) use ($progressRows) {
            $progress = $progressRows->get($lib->lib_id);

            $lib->projectYear = $progress?->projectYear;
            $lib->progress_id = $progress?->progress_id;

            return $lib;
        });

        // 4. Get the related submission data
        $submissionData = SubmissionData::where('submission_id', $id)->first();

        // 5. Build implementing agencies manually
        $implementingAgencies = [];

        if ($submissionData) {
            $main = $submissionData->mainImplementingAgency;
            $co = $submissionData->coImplementingAgencies();

            $implementingAgencies = $main
                ? $co->prepend($main)->values()
                : $co->values();
        }

        // 6. Return combined response
        return response()->json([
            'lib' => $submissionLib,
            'implementing_agencies' => $implementingAgencies
        ]);
    }

    public function getStep6($submission_id)
    {
        $rows = SubmissionFiles::where('submission_id', (int) $submission_id)
            ->orderByDesc('date_uploaded')
            ->get();

        $files = $rows->map(function ($f) {
            $dir  = "submission_files/submission_{$f->submission_id}";
            $path = "{$dir}/{$f->title}";

            $publicUrl = null;
            if (Storage::disk('public')->exists($path)) {
                $base = rtrim(config('filesystems.disks.public.url', asset('storage')), '/');
                $publicUrl = $base . '/' . ltrim($path, '/');
            }

            return [
                'file_id'        => $f->file_id,
                'submission_id'  => $f->submission_id,
                'title'          => $f->title,
                'title_orig'     => $f->title_orig,
                'type'           => $f->type,
                'size'           => (int) $f->size,
                'date_uploaded'  => $f->date_uploaded,
                'upload_type'    => $f->upload_type,
                'public_url'     => $publicUrl,
            ];
        })->values();

        return response()->json($files);
    }

    public function update(Request $request, string $id)
    {
        $step = $request->input('step');
        DB::beginTransaction();
        try {
            switch ($step) {
                case 1:
                    $this->saveStep1($request, $id);
                    break;
                case 2:
                    $this->saveStep2($request, $id);
                    break;
                case 3:
                    $this->saveStep3($request, $id);
                    break;
                case 4:
                    $this->saveStep4($request, $id);
                    break;
                case 7:
                    $this->saveStep7($request, $id);
                    break;

                default:
                    return response()->json(['error' => 'Invalid step'], 422);
            }
            DB::commit();
            return response()->json(['message' => "Step $step saved successfully."], 200);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'error' => 'Failed to save step.',
                'details' => $e->getMessage()
            ], 500);
        }
    }

    private function saveStep1(Request $request, $id)
    {
        // accept either concept_id or concept_proposal from frontend (and convert "" to null)
        $concept = $request->input('concept_id');

        if ($concept === null) {
            $concept = $request->input('concept_proposal');
        }

        $request->merge([
            'concept_id' => ($concept === '' || $concept === null) ? null : $concept,
        ]);

        $validated = $request->validate([
            'concept_id' => 'nullable|integer|exists:utxvj_pm_submissions_conceptproposal,concept_id',
            'proposal_type' => 'required|integer',
            'proposal_classification' => 'required|integer',
            'call_proposal_id' => 'required|integer|exists:utxvj_pm_call_proposals,call_proposal_id',
            'backlog' => 'nullable|integer',
        ]);

        $callProposal = CallProposals::where('call_proposal_id', $validated['call_proposal_id'])
            ->firstOrFail();

        /*
            CFP Classification:
            1 = Regular Call
            2 = Solicited Call
            3 = Directed Call

            Normal rule:
            Regular Call requires concept_id.

            Exception 1:
            MECO-TECO is Regular in DB but should behave like Solicited/Directed.
            Therefore, concept_id is NOT required.

            Exception 2:
            MES and AMPD are Solicited in DB but should behave like Regular Call.
            Therefore, concept_id IS required.
        */

        $cfpClassification = (int) ($callProposal->cfp_classification ?? 0);

        $cfpCode = strtoupper(trim($callProposal->code ?? ''));
        $cfpTitle = strtoupper(trim($callProposal->title ?? ''));

        // ✅ Regular in DB, but should behave like Solicited/Directed
        $isMecoTeco =
            $cfpCode === 'MECO-TECO' ||
            str_contains($cfpTitle, 'MECO-TECO');

        // ✅ Solicited in DB, but should behave like Regular Call
        $isRegularFlowSolicited =
            in_array($cfpCode, ['MES', 'AMPD'], true) ||
            str_contains($cfpTitle, 'METALS AND ENGIN') ||
            str_contains($cfpTitle, 'PH-LITHUANIA');

        $requiresConceptProposal =
            (
                $cfpClassification === 1 &&
                !$isMecoTeco
            )
            ||
            $isRegularFlowSolicited;

        if ($requiresConceptProposal && empty($validated['concept_id'])) {
            return response()->json([
                'message' => 'This Call for Proposal requires a Concept Proposal.',
                'errors' => [
                    'concept_id' => ['This Call for Proposal requires a Concept Proposal.'],
                ],
            ], 422);
        }

        /*
            Since MECO-TECO follows Directed/Solicited process,
            force proposal_classification to Directed Proposal only if no concept.
        */
        if ($isMecoTeco && empty($validated['concept_id'])) {
            $validated['proposal_classification'] = 3;
        }

        $submission = Submissions::findOrFail($id);

        $submission->update([
            'concept_id' => $validated['concept_id'],
            'proposal_type' => $validated['proposal_type'],
            'proposal_classification' => $validated['proposal_classification'],
            'call_proposal_id' => $validated['call_proposal_id'],
            'backlog' => $validated['backlog'] ?? 0,
            'submission_progress' => 2,
            'last_modified' => now(),
        ]);
    }


        private function saveStep2(Request $request, $id)
        {

            $validated = $request->validate([
                'concept_id' => 'nullable|integer',
                'proposal_type' => 'nullable|integer',
                'revision_id' => 'nullable|integer',
                'proposal_code' => 'nullable|string|max:255',
                'public_title' => 'required|string',
                'scientific_title' => 'nullable|string|max:255',
                'implementing_agency_id' => 'nullable|integer',
                'co_implementing_agency_ids' => 'nullable|string',
                'cooperating_agencies' => 'nullable|string',
                'research_type' => 'nullable|integer',
                'hnrda_id' => 'nullable|integer',
                'hnrda_item_id' => 'nullable|integer',
                'sdg_ids' => 'nullable|string',
                'pillars_id' => 'nullable|integer',
                'pareas_id' => 'nullable|integer',
                'socioE_ids' => 'nullable|string',
                'portfolio_ids' => 'nullable|string',
                'executive_summary' => 'nullable|string',
                'introduction' => 'nullable|string',
                'rationale' => 'nullable|string',
                'scientific_framework' => 'nullable|string',
                'objectives' => 'nullable|string',
                'specific_objectives' => 'nullable|string',
                'literature' => 'nullable|string',
                'methodology' => 'nullable|string',
                'six_p_publication' => 'nullable|string',
                'six_p_patent' => 'nullable|string',
                'six_p_product' => 'nullable|string',
                'six_p_people' => 'nullable|string',
                'six_p_place' => 'nullable|string',
                'six_p_policy' => 'nullable|string',
                'expected_outcome' => 'nullable|string',
                'social_impact' => 'nullable|string',
                'economic_impact' => 'nullable|string',
                'beneficiaries' => 'nullable|string',
                'sustainability' => 'nullable|string',
                'gad_score' => 'nullable|numeric',
                'limitations' => 'nullable|string',
                'risks_assumptions' => 'nullable|string',
                'literature_cited' => 'nullable|string',
                'project_management' => 'nullable|string',
                'startup_background' => 'nullable|string',
                'duration' => 'nullable|integer',
                'target_start_date' => 'nullable|date',
                'target_completion_date' => 'nullable|date',
                'multi_year' => 'nullable|integer',
                'project_year' => 'nullable|integer',
                'program' => 'nullable|integer',
                'first_project_id' => 'nullable|integer',
                'monitoring_agency_ids' => 'nullable|string',
                'evaluating_agency_ids' => 'nullable|string',
                'proponent_agency_ids' => 'nullable|string',
                'other_implementing_agency' => 'nullable|integer',
                'cl_ids' => 'nullable|string',
                'region_id' => 'nullable|integer',
                'province_id' => 'nullable|integer',
                'municipality_id' => 'nullable|integer',
                'barangay_id' => 'nullable|integer',
                'nationwide' => 'nullable|integer',
                'region_ids' => 'nullable|string',
                'province_ids' => 'nullable|string',
                'municipality_ids' => 'nullable|string',
                'multi_country' => 'nullable|integer',
                'countries' => 'nullable|string',
                'discussion' => 'nullable|string',
                'nonrd_id' => 'nullable|integer',
                'researcher_id' => 'nullable|integer',
                'marketing_commercial_viability' => 'nullable|string',
                'proposed_measure' => 'nullable|string',
                'results_rd_conducted' => 'nullable|string',
                'prexc_id' => 'nullable|integer',
                'dost_outcome_id' => 'nullable|integer',
                'pdp_id' => 'nullable|integer',
                'pdp_item_id' => 'nullable|integer',
                'function_id' => 'nullable|integer',
                'six_ps' => 'nullable|array',
                'six_ps_ids' => 'nullable|array', // <-- added
                'six_ps_values' => 'nullable|array', // <-- added
                'submission' => 'nullable|array',
                'sites_of_implementation' => 'nullable|array',
                'sites_of_implementation.*.country_id' => 'nullable|integer',
                'sites_of_implementation.*.region_id' => 'nullable|integer',
                'sites_of_implementation.*.province_id' => 'nullable|integer',
                'sites_of_implementation.*.municipality_id' => 'nullable|integer',
                'sites_of_implementation.*.barangay_id' => 'nullable|integer',
                'sites_of_implementation.*.foreign_region' => 'nullable|string',
                'sites_of_implementation.*.foreign_province' => 'nullable|string',
                'sites_of_implementation.*.foreign_municipality' => 'nullable|string',
                'sites_of_implementation.*.foreign_barangay' => 'nullable|string',
                'sites_of_implementation.*.foreign_district' => 'nullable|string',
                'program_equipments' => 'nullable|array',
                'program_equipments.*.equipment_name' => 'nullable|string',
                'program_equipments.*.num_existing_equipment' => 'nullable|integer',
                'program_equipments.*.num_existing_equipment_collaborating' => 'nullable|integer',
                'program_equipments.*.num_to_purchased' => 'nullable|integer',
                'program_equipments.*.justification' => 'nullable|string',
            ]);
            // Ensure submission has concept_id carried from Step 1
            $submission = Submissions::find($id);
            $validated['researcher_id'] = $submission?->user_id ?? auth()->id();
            if ($submission && empty($submission->concept_id)) {
                $conceptId = $validated['concept_id']
                    ?? data_get($validated, 'submission.concept_id')
                    ?? null;

                if ($conceptId) {
                    $submission->concept_id = $conceptId;
                    $submission->save();
                    \Log::info("🔗 Step 2: concept_id {$conceptId} attached to submission {$id}");
                }
            }

            // Save submission data
            $submissionData = SubmissionData::updateOrCreate(
                ['submission_id' => $id],
                [
                    'revision_id' => $validated['revision_id'] ?? 0,
                    'proposal_code' => $validated['proposal_code'] ?? "",
                    'public_title' => $validated['public_title'],
                    'scientific_title' => $validated['scientific_title'] ?? "",
                    'implementing_agency_id' => $validated['implementing_agency_id'] ?? null,
                    'co_implementing_agency_ids' => $validated['co_implementing_agency_ids'] ?? "",
                    'cooperating_agencies' => $validated['cooperating_agencies'] ?? "",
                    'research_type' => isset($validated['research_type']) && $validated['research_type'] !== ''
                        ? (int)$validated['research_type'] : null,
                    'hnrda_id' => $validated['hnrda_id'] ?? null,
                    'hnrda_item_id' => $validated['hnrda_item_id'] ?? null,
                    'sdg_ids' => $validated['sdg_ids'] ?? "",
                    'pillars_id' => $validated['pillars_id'] ?? null,
                    'pareas_id' => $validated['pareas_id'] ?? null,
                    'socioE_ids' => $validated['socioE_ids'] ?? "",
                    'portfolio_ids' => $validated['portfolio_ids'] ?? "",
                    'executive_summary' => $validated['executive_summary'] ?? "",
                    'introduction' => $validated['introduction'] ?? "",
                    'rationale' => $validated['rationale'] ?? "",
                    'scientific_framework' => $validated['scientific_framework'] ?? "",
                    'objectives' => $validated['objectives'] ?? "",
                    'specific_objectives' => $validated['specific_objectives'] ?? "",
                    'literature' => $validated['literature'] ?? "",
                    'methodology' => $validated['methodology'] ?? "",
                    'expected_outcome' => $validated['expected_outcome'] ?? "",
                    'social_impact' => $validated['social_impact'] ?? "",
                    'economic_impact' => $validated['economic_impact'] ?? "",
                    'beneficiaries' => $validated['beneficiaries'] ?? "",
                    'sustainability' => $validated['sustainability'] ?? "",
                    'gad_score' => $validated['gad_score'] ?? "",
                    'limitations' => $validated['limitations'] ?? "",
                    'risks_assumptions' => $validated['risks_assumptions'] ?? "",
                    'literature_cited' => $validated['literature_cited'] ?? "",
                    'project_management' => $validated['project_management'] ?? "",
                    'startup_background' => $validated['startup_background'] ?? "",
                    'duration' => $validated['duration'] !== '' ? $validated['duration'] : null,
                    'target_start_date' => $validated['target_start_date'] ?? "",
                    'target_completion_date' => $validated['target_completion_date'] ?? "",
                    'multi_year' => $validated['multi_year'] !== '' ? $validated['multi_year'] : null,
                    'project_year' => $validated['project_year'] !== '' ? $validated['project_year'] : null,
                    'program' => $validated['program'] !== '' ? $validated['program'] : null,
                    'first_project_id' => $validated['first_project_id'] ?? null,
                    'monitoring_agency_ids' => $validated['monitoring_agency_ids'] ?? "",
                    'evaluating_agency_ids' => $validated['evaluating_agency_ids'] ?? "",
                    'proponent_agency_ids' => $validated['proponent_agency_ids'] ?? "",
                    'other_implementing_agency' => $validated['other_implementing_agency'] ?? "",
                    'cl_ids' => $validated['cl_ids'] ?? "",
                    'region_id' => $validated['region_id'] ?? null,
                    'province_id' => $validated['province_id'] ?? null,
                    'municipality_id' => $validated['municipality_id'] ?? null,
                    'barangay_id' => $validated['barangay_id'] ?? null,
                    'nationwide' => $validated['nationwide'] !== '' ? $validated['nationwide'] : null,
                    'region_ids' => $validated['region_ids'] ?? "",
                    'province_ids' => $validated['province_ids'] ?? "",
                    'municipality_ids' => $validated['municipality_ids'] ?? "",
                    'multi_country' => $validated['multi_country'] !== '' ? $validated['multi_country'] : null,
                    'countries' => $validated['countries'] ?? "",
                    'discussion' => $validated['discussion'] ?? "",
                    'nonrd_id' => $validated['nonrd_id'] ?? null,
                    'researcher_id' => $validated['researcher_id'] ?? null,
                    'proposed_measure' => $validated['proposed_measure'] ?? "",
                    'marketing_commercial_viability' => $validated['marketing_commercial_viability'] ?? "",
                    'results_rd_conducted' => $validated['results_rd_conducted'] ?? "",
                    'prexc_id' => $validated['prexc_id'] ?? null,
                    'dost_outcome_id' => $validated['dost_outcome_id'] ?? null,
                    'pdp_id' => $validated['pdp_id'] ?? null,
                    'pdp_item_id' => $validated['pdp_item_id'] ?? 0,
                    'function_id' => $validated['function_id'] ?? 0,
                ]
            );

            // ✅ SAVE 6Ps IDs into submission_data
            if (!empty($validated['six_ps_ids']) && is_array($validated['six_ps_ids'])) {
                $sixPsString = '"' . implode('","', $validated['six_ps_ids']) . '"';
                $submissionData->update(['six_p_publication' => $sixPsString]);
            // \Log::info("✅ Saved six_ps_ids {$sixPsString} into submission_data for submission {$id}");
            }

            if (!empty($validated['six_ps']) && is_array($validated['six_ps'])) {
                $sixPsData = $validated['six_ps'];

                // Convert booleans to 1/0 and normalize timestamps
                foreach ($sixPsData as $key => $value) {
                    if (str_ends_with($key, '_enabled')) {
                        $sixPsData[$key] = filter_var($value, FILTER_VALIDATE_BOOLEAN) ? 1 : 0;
                    }
                }
                foreach (['created_at', 'updated_at'] as $timeField) {
                    if (!empty($sixPsData[$timeField])) {
                        try {
                            $sixPsData[$timeField] = Carbon::parse($sixPsData[$timeField])->format('Y-m-d H:i:s');
                        } catch (\Exception $e) {
                            unset($sixPsData[$timeField]);
                        }
                    } else {
                        $sixPsData[$timeField] = now()->format('Y-m-d H:i:s');
                    }
                }

                // Save to sixpsadditional table
                $sixPsData['submission_id'] = $id;
                SixPsAdditional::updateOrCreate(['submission_id' => $id], $sixPsData);
            // \Log::info("✅ Saved SixPsAdditional for submission {$id}");

                // ---- 🧠 Map enabled IDs to submission_data ----
                
                $sixPsMapping = [
                    'six_p_publication' => [
                        'pub_isoscopus_enabled' => 1,
                        'pub_highimpact_enabled' => 2,
                        'pub_industry_enabled' => 3,
                    ],
                    'six_p_patent' => [
                        'pat_volume_enabled' => 4,
                        'pat_success_enabled' => 5,
                        'pat_globalPat_enabled' => 6,
                        'pat_um_enabled' => 7,
                        'pat_citations_enabled' => 8,
                        'pat_percentCited_enabled' => 9,
                        'pat_umFiled_enabled' => 10,
                        'pat_umGranted_enabled' => 11,
                        'pat_ipFiled_enabled' => 12,
                        'pat_granted_enabled' => 13,
                    ],
                    'six_p_product' => [
                        'prod_rdIdeation_enabled' => 14,
                        'prod_techReadiness_enabled' => 15,
                        'prod_trl1_enabled' => 16,
                        'prod_trl2_enabled' => 17,
                        'prod_trl3_enabled' => 18,
                        'prod_trl4_enabled' => 19,
                        'prod_trl5_enabled' => 20,
                        'prod_trl6_enabled' => 21,
                        'prod_trl7_enabled' => 22,
                        'prod_trl8_enabled' => 23,
                        'prod_trl9_enabled' => 24,
                        'prod_investment_enabled' => 25,
                        'prod_rdTechtransfer_enabled' => 26,
                        'prod_rdExtension_enabled' => 27,
                        'prod_integrated_enabled' => 28,
                        'prod_canvasDev_enabled' => 29,
                        'prod_rdCommercialized_enabled' => 30,
                    ],
                    'six_p_people' => [
                        'ppl_gradStudies_enabled' => 31,
                        'ppl_profDev_enabled' => 32,
                        'ppl_policies_enabled' => 33,
                        'ppl_stMsmes_enabled' => 34,
                        'ppl_stiJobs_enabled' => 35,
                        'ppl_stStartups_enabled' => 36,
                        'ppl_extension_enabled' => 37,
                    ],
                    'six_p_place' => [
                        'pp_projects_enabled' => 38,
                        'pp_incubatees_enabled' => 39,
                        'pp_investment_enabled' => 40,
                        'pp_pesoValue_enabled' => 41,
                        'pp_privateS_enabled' => 42,
                        'pp_industryCollab_enabled' => 43,
                        'pp_commCollab_enabled' => 44,
                        'pp_grants_enabled' => 45,
                        'pp_umCommercialized_enabled' => 46,
                    ],
                    'six_p_policy' => [
                        'pol_policies_enabled' => 48,
                    ],
                ];

                $updateData = [];
                foreach ($sixPsMapping as $column => $mapping) {
                    $enabledIds = [];
                    foreach ($mapping as $key => $sixpsId) {
                        if (!empty($sixPsData[$key]) && (int)$sixPsData[$key] === 1) {
                            $enabledIds[] = $sixpsId;
                        }
                    }
                    // Save as JSON-like string: "1","2","3"
                    $updateData[$column] = !empty($enabledIds)
                        ? '"' . implode('","', $enabledIds) . '"'
                        : null;
                }
                SubmissionData::where('submission_id', $id)->update($updateData);
            }




            // ✅ Save old six_ps data (still kept for backward compatibility)
            if (!empty($validated['six_ps'])) {
                SubmissionSixPs::updateOrCreate(['submission_id' => $id], $validated['six_ps']);
            }

            // Continue with existing logic below 👇
            Submissions::where('submission_id', $id)->update([
                'submission_progress' => 3,
                'last_modified' => now(),
            ]);

            if (!empty($validated['sites_of_implementation'])) {

                $submissionId = (int) $id;

                $conceptId =
                    data_get($validated, 'submission.concept_id')
                    ?? data_get($validated, 'concept_id')
                    ?? Submissions::where('submission_id', $submissionId)->value('concept_id')
                    ?? null;

                // ✅ normalize payload ("" -> null, ints -> int)
                $sites = collect($validated['sites_of_implementation'])
                    ->map(function ($s) {
                        $toInt = fn($v) => ($v === '' || $v === null) ? null : (int) $v;
                        $toStr = fn($v) => ($v === '' || $v === null) ? null : trim((string) $v);

                        return [
                            'country_id'           => $toInt($s['country_id'] ?? null),
                            'region_id'            => $toInt($s['region_id'] ?? null),
                            'province_id'          => $toInt($s['province_id'] ?? null),
                            'municipality_id'      => $toInt($s['municipality_id'] ?? null),
                            'barangay_id'          => $toInt($s['barangay_id'] ?? null),
                            'foreign_region'       => $toStr($s['foreign_region'] ?? null),
                            'foreign_province'     => $toStr($s['foreign_province'] ?? null),
                            'foreign_municipality' => $toStr($s['foreign_municipality'] ?? null),
                            'foreign_barangay'     => $toStr($s['foreign_barangay'] ?? null),
                            'foreign_district'     => $toStr($s['foreign_district'] ?? null),
                        ];
                    })
                    // ✅ dedupe within payload itself
                    ->unique(function ($s) {
                        return implode('|', [
                            $s['country_id'], $s['region_id'], $s['province_id'], $s['municipality_id'], $s['barangay_id'],
                            $s['foreign_region'], $s['foreign_province'], $s['foreign_municipality'], $s['foreign_barangay'], $s['foreign_district'],
                        ]);
                    })
                    ->values();

                // ------------------------------------------------------------
                // ✅ A) If conceptId exists: attach existing concept site rows to submission
                // ------------------------------------------------------------
                if ($conceptId) {

                    // 1) Link ALL concept sites (even if user didn't send them back) to the submission
                    //    This is exactly what you asked: "if from concept, just update it"
                    SiteOfImplementation::where('concept_id', $conceptId)
                        ->where(function ($q) use ($submissionId) {
                            $q->whereNull('submission_id')
                            ->orWhere('submission_id', 0)
                            ->orWhere('submission_id', $submissionId);
                        })
                        ->update(['submission_id' => $submissionId]);

                    // 2) Now insert ONLY new sites (the ones not existing in concept AND not existing in submission)
                    foreach ($sites as $site) {

                        $existsInConcept = SiteOfImplementation::where('concept_id', $conceptId)
                            ->where('country_id', $site['country_id'])
                            ->where('region_id', $site['region_id'])
                            ->where('province_id', $site['province_id'])
                            ->where('municipality_id', $site['municipality_id'])
                            ->where('barangay_id', $site['barangay_id'])
                            ->where('foreign_region', $site['foreign_region'])
                            ->where('foreign_province', $site['foreign_province'])
                            ->where('foreign_municipality', $site['foreign_municipality'])
                            ->where('foreign_barangay', $site['foreign_barangay'])
                            ->where('foreign_district', $site['foreign_district'])
                            ->exists();

                        if ($existsInConcept) {
                            // already a concept site → DO NOT create new row
                            continue;
                        }

                        $existsInSubmission = SiteOfImplementation::where('submission_id', $submissionId)
                            ->where('country_id', $site['country_id'])
                            ->where('region_id', $site['region_id'])
                            ->where('province_id', $site['province_id'])
                            ->where('municipality_id', $site['municipality_id'])
                            ->where('barangay_id', $site['barangay_id'])
                            ->where('foreign_region', $site['foreign_region'])
                            ->where('foreign_province', $site['foreign_province'])
                            ->where('foreign_municipality', $site['foreign_municipality'])
                            ->where('foreign_barangay', $site['foreign_barangay'])
                            ->where('foreign_district', $site['foreign_district'])
                            ->exists();

                        if ($existsInSubmission) {
                            continue;
                        }

                        // ✅ insert as "new site added in fullblown"
                        SiteOfImplementation::create([
                            'concept_id'           => $conceptId,
                            'submission_id'        => $submissionId,
                            'country_id'           => $site['country_id'],
                            'region_id'            => $site['region_id'],
                            'province_id'          => $site['province_id'],
                            'municipality_id'      => $site['municipality_id'],
                            'barangay_id'          => $site['barangay_id'],
                            'foreign_region'       => $site['foreign_region'],
                            'foreign_province'     => $site['foreign_province'],
                            'foreign_municipality' => $site['foreign_municipality'],
                            'foreign_barangay'     => $site['foreign_barangay'],
                            'foreign_district'     => $site['foreign_district'],
                        ]);
                    }

                } else {
                    // ------------------------------------------------------------
                    // ✅ B) No conceptId: submission-only behavior
                    // ------------------------------------------------------------
                    foreach ($sites as $site) {
                        $exists = SiteOfImplementation::where('submission_id', $submissionId)
                            ->where('country_id', $site['country_id'])
                            ->where('region_id', $site['region_id'])
                            ->where('province_id', $site['province_id'])
                            ->where('municipality_id', $site['municipality_id'])
                            ->where('barangay_id', $site['barangay_id'])
                            ->where('foreign_region', $site['foreign_region'])
                            ->where('foreign_province', $site['foreign_province'])
                            ->where('foreign_municipality', $site['foreign_municipality'])
                            ->where('foreign_barangay', $site['foreign_barangay'])
                            ->where('foreign_district', $site['foreign_district'])
                            ->exists();

                        if (!$exists) {
                            SiteOfImplementation::create([
                                'concept_id'           => null,
                                'submission_id'        => $submissionId,
                                'country_id'           => $site['country_id'],
                                'region_id'            => $site['region_id'],
                                'province_id'          => $site['province_id'],
                                'municipality_id'      => $site['municipality_id'],
                                'barangay_id'          => $site['barangay_id'],
                                'foreign_region'       => $site['foreign_region'],
                                'foreign_province'     => $site['foreign_province'],
                                'foreign_municipality' => $site['foreign_municipality'],
                                'foreign_barangay'     => $site['foreign_barangay'],
                                'foreign_district'     => $site['foreign_district'],
                            ]);
                        }
                    }
                }
            }




            // Save Proponent Leader
        $proposalType = $validated['proposal_type']
                ?? data_get($validated, 'submission.proposal_type')
                ?? Submissions::where('submission_id', $id)->value('proposal_type');

            if (!empty($validated['researcher_id']) && (int)$validated['researcher_id'] > 0) {
                $this->saveProponentLeader($id, (int)$proposalType, (int)$validated['researcher_id']);
            }

            if (!empty($validated['program_equipments'])) {
                // Delete previous equipment records
                SubmissionProgramEquipments::where('submission_id', $id)->delete();

                foreach ($validated['program_equipments'] as $equipment) {
                SubmissionProgramEquipments::create([
                        'submission_id' => $id,
                        'equipment_name' => $equipment['equipment_name'] ?? '',
                        'num_existing_equipment' => $equipment['num_existing_equipment'] ?? 0,
                        'num_existing_equipment_collaborating' => $equipment['num_existing_equipment_collaborating'] ?? 0,
                        'num_to_purchased' => $equipment['num_to_purchased'] ?? 0,
                        'justification' => $equipment['justification'] ?? '',
                    ]);
                }
            }
            
            //Create LIB
            $this->createLIB($id, $validated['target_start_date'], $validated['target_completion_date']);
            $this->createFTMProgress($id);


            $submission = Submissions::find($id);
            if ($submission && $submission->concept_id) {
                ConceptProposal::where('concept_id', $submission->concept_id)
                    ->update(['submission_id' => $submission->submission_id]);
            // \Log::info("✅ Linked concept_id {$submission->concept_id} with submission_id {$submission->submission_id} during Step 2");
            }



            return response()->json(['message' => 'Step 2 data saved successfully.']);
        }

        public function saveComponentProject(Request $request)
        {
            // 🚨 Failsafe: submission_id == reference_id → reject immediately
            if (
                $request->filled('submission_id') &&
                $request->filled('reference_id') &&
                (int)$request->submission_id === (int)$request->reference_id
            ) {
                return response()->json([
                    'error' => 'Cannot overwrite the Program submission. submission_id matches reference_id.',
                ], 400);
            }

            // ✅ IMPORTANT: component projects MUST always have reference_id (program submission_id)
            // (even if concept_id is present)
            $isStandalone = !$request->filled('reference_id') || (int)$request->reference_id <= 0;

            $validated = $request->validate([
                'concept_id' => ['nullable','integer'],

                // ✅ reference_id REQUIRED for component projects (program submission_id)
                'reference_id' => [
                    Rule::requiredIf(!$isStandalone),
                    'nullable',
                    'integer',
                ],

                // NOTE: keep your validations as-is
                'public_title' => 'required|string|max:255',
                'scientific_title' => 'nullable|string|max:255',
                'implementing_agency_id' => 'nullable|integer',
                'co_implementing_agency_ids' => 'nullable|string',
                'cooperating_agencies' => 'nullable|string',
                'research_type' => 'nullable|integer',
                'hnrda_id' => 'nullable|integer',
                'hnrda_item_id' => 'nullable|integer',
                'sdg_ids' => 'nullable|string',
                'pillars_id' => 'nullable|integer',
                'pareas_id' => 'nullable|integer',
                'socioE_ids' => 'nullable|string',
                'portfolio_ids' => 'nullable|string',
                'executive_summary' => 'nullable|string',
                'introduction' => 'nullable|string',
                'rationale' => 'nullable|string',
                'scientific_framework' => 'nullable|string',
                'objectives' => 'nullable|string',
                'specific_objectives' => 'nullable|string',
                'literature' => 'nullable|string',
                'methodology' => 'nullable|string',
                'six_p_publication' => 'nullable|string',
                'six_p_patent' => 'nullable|string',
                'six_p_product' => 'nullable|string',
                'six_p_people' => 'nullable|string',
                'six_p_place' => 'nullable|string',
                'six_p_policy' => 'nullable|string',
                'expected_outcome' => 'nullable|string',
                'social_impact' => 'nullable|string',
                'economic_impact' => 'nullable|string',
                'beneficiaries' => 'nullable|string',
                'sustainability' => 'nullable|string',
                'gad_score' => 'nullable|numeric',
                'limitations' => 'nullable|string',
                'risks_assumptions' => 'nullable|string',
                'literature_cited' => 'nullable|string',
                'project_management' => 'nullable|string',
                'startup_background' => 'nullable|string',
                'duration' => 'nullable|integer',
                'target_start_date' => 'nullable|date',
                'target_completion_date' => 'nullable|date',
                'multi_year' => 'nullable|integer',
                'project_year' => 'nullable|integer',
                'program' => 'nullable|integer',
                'first_project_id' => 'nullable|integer',
                'monitoring_agency_ids' => 'nullable|string',
                'evaluating_agency_ids' => 'nullable|string',
                'proponent_agency_ids' => 'nullable|string',
                'other_implementing_agency' => 'nullable|integer',
                'cl_ids' => 'nullable|string',
                'region_id' => 'nullable|integer',
                'province_id' => 'nullable|integer',
                'municipality_id' => 'nullable|integer',
                'barangay_id' => 'nullable|integer',
                'nationwide' => 'nullable|integer',
                'region_ids' => 'nullable|string',
                'province_ids' => 'nullable|string',
                'municipality_ids' => 'nullable|string',
                'multi_country' => 'nullable|integer',
                'countries' => 'nullable|string',
                'discussion' => 'nullable|string',
                'nonrd_id' => 'nullable|integer',
                'researcher_id' => 'nullable|integer',
                'marketing_commercial_viability' => 'nullable|string',
                'proposed_measure' => 'nullable|string',
                'results_rd_conducted' => 'nullable|string',
                'prexc_id' => 'nullable|integer',
                'dost_outcome_id' => 'nullable|integer',
                'pdp_id' => 'nullable|integer',
                'pdp_item_id' => 'nullable|integer',
                'function_id' => 'nullable|integer',
                'sites_of_implementation' => 'nullable|array',
                'sites_of_implementation.*.country_id' => 'nullable|integer',
                'sites_of_implementation.*.region_id' => 'nullable|integer',
                'sites_of_implementation.*.province_id' => 'nullable|integer',
                'sites_of_implementation.*.municipality_id' => 'nullable|integer',
                'sites_of_implementation.*.barangay_id' => 'nullable|integer',
                'sites_of_implementation.*.foreign_region' => 'nullable|string',
                'sites_of_implementation.*.foreign_province' => 'nullable|string',
                'sites_of_implementation.*.foreign_municipality' => 'nullable|string',
                'sites_of_implementation.*.foreign_barangay' => 'nullable|string',
                'sites_of_implementation.*.foreign_district' => 'nullable|string',
                'six_ps' => 'nullable|array',
            ]);

            $conceptId = $validated['concept_id'] ?? null;
            $componentSubmissionId = $request->input('submission_id');
            $programSubmissionId = (int) ($request->input('reference_id') ?? 0);

            // ✅ helper: map Program type -> Component type (your rules)
            $mapProgramToComponentType = function (int $type): int {
                return match ($type) {
                    1 => 2,
                    3 => 4,
                    5 => 6,
                    7 => 8,
                    default => $type,
                };
            };

            $concept = null;
            $evaluatingAgencyId = 0;
            $callProposalId = 0;
            $proposalClassification = 0;
            $derivedProposalType = 0;

            // ✅ If this is a component (has reference_id), ALWAYS inherit from Program submission
            $program = null;
            if ($programSubmissionId > 0) {
                $program = Submissions::find($programSubmissionId);

                if (!$program) {
                    return response()->json([
                        'error' => 'Program submission not found (reference_id invalid).',
                    ], 422);
                }

                $callProposalId = (int) ($program->call_proposal_id ?? 0);
                $proposalClassification = (int) ($program->proposal_classification ?? 0);
                $evaluatingAgencyId = (int) ($program->evaluating_agency ?? 0);

                // ✅ enforce mapping based on PROGRAM proposal_type
                $derivedProposalType = $mapProgramToComponentType((int) ($program->proposal_type ?? 0));

                // (optional) if you want evaluating agency to always match CFP agency:
                if ($callProposalId > 0) {
                    $callProposal = CallProposals::find($callProposalId);
                    $evaluatingAgencyId = (int) ($callProposal?->agency_id ?? $evaluatingAgencyId);
                }
            }

            // Keep your concept logic (but it should NOT override program inheritance)
            if ($conceptId) {
                $conceptId = (int) $conceptId;
                $concept = ConceptProposal::findOrFail($conceptId);

                // If program data is missing for some reason, fallback to concept
                if ($programSubmissionId <= 0) {
                    $callProposalId = (int) ($concept->call_proposal_id ?? 0);
                    $proposalClassification = (int) ($concept->proposal_classification ?? 0);

                    $callProposal = CallProposals::find($callProposalId);
                    $evaluatingAgencyId = (int) ($callProposal?->agency_id ?? 0);

                    $derivedProposalType = match((int)$concept->proposal_type) {
                        1 => 2, 3 => 4, 5 => 6, 7 => 8, default => (int)$concept->proposal_type,
                    };
                }
            }

            // Standalone fallback (if you really allow it)
            if ($programSubmissionId <= 0 && !$conceptId) {
                $derivedProposalType = (int) ($validated['proposal_type'] ?? 0);
            }

            // 2) Load or create component submission
            $submission = null;

            if ($componentSubmissionId) {
                $submission = Submissions::find($componentSubmissionId);

                // 🛑 Block if this is pointing to the Program
                if ($submission && $submission->submission_id == $programSubmissionId) {
                    \Log::warning('[BLOCKED - EXISTING MATCH] Editing Program submission as component.', [
                        'concept_id' => $conceptId ?: 0,
                        'submission_id' => $submission->submission_id,
                        'reference_id' => $submission->reference_id,
                        'incoming_reference_id' => $programSubmissionId,
                    ]);

                    return response()->json([
                        'error' => 'Submission ID is pointing to the Program submission. Aborting.',
                    ], 400);
                }
            }

            if ($submission) {
                \Log::info('[SUBMISSION UPDATE]', [
                    'submission_id' => $submission->submission_id,
                    'reference_id'  => $submission->reference_id,
                    'concept_id'    => $conceptId,
                    'public_title'  => $validated['public_title'],
                ]);
            } else {
                \Log::info('[SUBMISSION NEW]', [
                    'concept_id'    => $conceptId,
                    'reference_id'  => $programSubmissionId,
                    'public_title'  => $validated['public_title'],
                ]);
            }

            // If no valid submission found, attempt to create
            if (!$submission) {
                $existingQuery = Submissions::query()
                    ->where('reference_id', $programSubmissionId);

                if ($conceptId) {
                    $existingQuery->where('concept_id', $conceptId);
                } else {
                    $existingQuery->where('agency_id', $validated['implementing_agency_id'] ?? 0)
                        ->whereHas('submissionData', function($q) use ($validated){
                            $q->where('public_title', $validated['public_title']);
                        });
                }

                $existing = $existingQuery->first();

                if ($existing && $existing->submission_id == $programSubmissionId) {
                    \Log::warning('[BLOCKED - EXISTING CREATED MATCH] Would overwrite program submission.', [
                        'concept_id' => $conceptId ?: 0,
                        'submission_id' => $existing->submission_id,
                        'reference_id' => $existing->reference_id,
                    ]);

                    return response()->json([
                        'error' => 'This request would overwrite the Program submission. Aborting.',
                    ], 400);
                }

                // ✅ Safe to create new submission
                $submission = new Submissions();
                $submission->concept_id   = $conceptId;
                $submission->reference_id = $programSubmissionId;
                $submission->user_id      = $request->input('user_id') ?? auth()->id();
            }

            // ✅ ALWAYS enforce inherited values on BOTH create + update
            $submission->reference_id            = $programSubmissionId;
            $submission->proposal_type           = (int) ($derivedProposalType ?: 0);
            $submission->call_proposal_id        = (int) ($callProposalId ?? 0);
            $submission->proposal_classification = (int) ($proposalClassification ?? 0);
            $submission->evaluating_agency       = (int) ($evaluatingAgencyId ?? 0);

            // 3) Update submission fields
            $submission->agency_id            = $validated['implementing_agency_id'] ?? 0;
            $submission->api_status           = 0;
            $submission->pm_id                = 0;
            $submission->voucher_code         = '';
            $submission->revision_id          = 0;
            $submission->draft_revision_id    = 0;
            $submission->current_status       = 1;
            $submission->submission_progress  = 3;
            $submission->current_round        = 1;
            $submission->last_modified        = now();
            $submission->save();

            $submissionId = $submission->submission_id;
                $leaderUserId = $submission?->user_id ?? auth()->id();
                if (empty($validated['researcher_id']) || (int)$validated['researcher_id'] === 0) {
            $validated['researcher_id'] = $leaderUserId;
        }
            // 4) Save submission_data
            SubmissionData::updateOrCreate(
                ['submission_id' => $submissionId],
                [
                    'submission_id' => $submissionId,
                    'revision_id' => $validated['revision_id'] ?? 0,
                    'proposal_code' => $validated['proposal_code'] ?? "",
                    'public_title' => $validated['public_title'],
                    'scientific_title' => $validated['scientific_title'] ?? "",
                    // 'description' => $validated['description'] ?? "",
                    'implementing_agency_id' => $validated['implementing_agency_id'] ?? null,
                    'co_implementing_agency_ids' => $validated['co_implementing_agency_ids'] ?? "",
                    'cooperating_agencies' => $validated['cooperating_agencies'] ?? "",
                    'research_type' => $validated['research_type'] ?? 0,
                    'hnrda_id' => $validated['hnrda_id'] ?? 0,
                    'hnrda_item_id' => $validated['hnrda_item_id'] ?? 0,
                    'sdg_ids' => $validated['sdg_ids'] ?? 0,
                    'pillars_id' => $validated['pillars_id'] ?? null,
                    'pareas_id' => $validated['pareas_id'] ?? null,
                    'socioE_ids' => $validated['socioE_ids'] ?? 0,
                    'portfolio_ids' => $validated['portfolio_ids'] ?? 0,
                    'executive_summary' => $validated['executive_summary'] ?? "",
                    'introduction' => $validated['introduction'] ?? "",
                    'rationale' => $validated['rationale'] ?? "",
                    'scientific_framework' => $validated['scientific_framework'] ?? "",
                    'objectives' => $validated['objectives'] ?? "",
                    'specific_objectives' => $validated['specific_objectives'] ?? "",
                    'literature' => $validated['literature'] ?? "",
                    'methodology' => $validated['methodology'] ?? "",
                    'six_p_publication' => $validated['six_p_publication'] ?? "",
                    'six_p_patent' => $validated['six_p_patent'] ?? "",
                    'six_p_product' => $validated['six_p_product'] ?? "",
                    'six_p_people' => $validated['six_p_people'] ?? "",
                    'six_p_place' => $validated['six_p_place'] ?? "",
                    'six_p_policy' => $validated['six_p_policy'] ?? "",
                    'expected_outcome' => $validated['expected_outcome'] ?? "",
                    'social_impact' => $validated['social_impact'] ?? "",
                    'economic_impact' => $validated['economic_impact'] ?? "",
                    'beneficiaries' => $validated['beneficiaries'] ?? "",
                    'sustainability' => $validated['sustainability'] ?? "",
                    'gad_score' => $validated['gad_score'] ?? "",
                    'limitations' => $validated['limitations'] ?? "",
                    'risks_assumptions' => $validated['risks_assumptions'] ?? "",
                    'literature_cited' => $validated['literature_cited'] ?? "",
                    'project_management' => $validated['project_management'] ?? "",
                    'startup_background' => $validated['startup_background'] ?? "",
                    'duration' => $validated['duration'] !== '' ? $validated['duration'] : null,
                    'target_start_date' => !empty($validated['target_start_date']) ? $validated['target_start_date'] : null,
                    'target_completion_date' => !empty($validated['target_completion_date']) ? $validated['target_completion_date'] : null,
                    'multi_year' => $validated['multi_year'] !== '' ? $validated['multi_year'] : null,
                    'project_year' => $validated['project_year'] !== '' ? $validated['project_year'] : null,
                    'program' => $validated['program'] !== '' ? $validated['program'] : null,
                    'first_project_id' => $validated['first_project_id'] ?? null,
                    'monitoring_agency_ids' => $validated['monitoring_agency_ids'] ?? "",
                    'evaluating_agency_ids' => $validated['evaluating_agency_ids'] ?? "",
                    'proponent_agency_ids' => $validated['proponent_agency_ids'] ?? "",
                    'other_implementing_agency' => $validated['other_implementing_agency'] ?? "",
                    'cl_ids' => $validated['cl_ids'] ?? "",
                    'region_id' => $validated['region_id'] ?? null,
                    'province_id' => $validated['province_id'] ?? null,
                    'municipality_id' => $validated['municipality_id'] ?? null,
                    'barangay_id' => $validated['barangay_id'] ?? null,
                    'nationwide' => $validated['nationwide'] !== '' ? $validated['nationwide'] : null,
                    'region_ids' => $validated['region_ids'] ?? "",
                    'province_ids' => $validated['province_ids'] ?? "",
                    'municipality_ids' => $validated['municipality_ids'] ?? "",
                    'multi_country' => $validated['multi_country'] !== '' ? $validated['multi_country'] : null,
                    'countries' => $validated['countries'] ?? "",
                    'discussion' => $validated['discussion'] ?? "",
                    'nonrd_id' => $validated['nonrd_id'] ?? null,
                    'researcher_id' => $validated['researcher_id'] ?? null,
                    'proposed_measure' => $validated['proposed_measure'] ?? "",
                    'marketing_commercial_viability' => $validated['marketing_commercial_viability'] ?? "",
                    'results_rd_conducted' => $validated['results_rd_conducted'] ?? "",
                    'prexc_id' => $validated['prexc_id'] ?? null,
                    'dost_outcome_id' => $validated['dost_outcome_id'] ?? null,
                    'pdp_id' => $validated['pdp_id'] ?? null,
                    'pdp_item_id' => $validated['pdp_item_id'] ?? 0,
                    'function_id' => $validated['function_id'] ?? 0,
                    // 'date_submitted' => now(),
                ]
            );

        //Save SixPs Additional
            // ✅ Save SixPs (same logic as saveStep2)
                    $sixpsPayload = $request->input('six_ps') ?? null;

                    if (is_array($sixpsPayload)) {
                        $sixPsData = $sixpsPayload;

                        // Convert booleans to 1/0
                        foreach ($sixPsData as $key => $value) {
                            if (str_ends_with($key, '_enabled')) {
                                $sixPsData[$key] = filter_var($value, FILTER_VALIDATE_BOOLEAN) ? 1 : 0;
                            }
                        }

                        // Normalize timestamps
                        foreach (['created_at', 'updated_at'] as $timeField) {
                            if (!empty($sixPsData[$timeField])) {
                                try {
                                    $sixPsData[$timeField] = Carbon::parse($sixPsData[$timeField])
                                        ->format('Y-m-d H:i:s');
                                } catch (\Exception $e) {
                                    unset($sixPsData[$timeField]);
                                }
                            } else {
                                $sixPsData[$timeField] = now()->format('Y-m-d H:i:s');
                            }
                        }

                        // ✅ Ensure submission_id is included
                        $sixPsData['submission_id'] = $submissionId;

                        // ✅ Save to utxvj_pm_sixpsadditional
                        SixPsAdditional::updateOrCreate(
                            ['submission_id' => $submissionId],
                            $sixPsData
                        );
                       // \Log::info("[SIXPS SAVED ✅] submission_id={$submissionId}");

                        // ---- 🧠 Map enabled IDs to submission_data ----
                        $sixPsMapping = [
                            'six_p_publication' => [
                                'pub_isoscopus_enabled' => 1,
                                'pub_highimpact_enabled' => 2,
                                'pub_industry_enabled' => 3,
                            ],
                            'six_p_patent' => [
                                'pat_volume_enabled' => 4,
                                'pat_success_enabled' => 5,
                                'pat_globalPat_enabled' => 6,
                                'pat_um_enabled' => 7,
                                'pat_citations_enabled' => 8,
                                'pat_percentCited_enabled' => 9,
                                'pat_umFiled_enabled' => 10,
                                'pat_umGranted_enabled' => 11,
                                'pat_ipFiled_enabled' => 12,
                                'pat_granted_enabled' => 13,
                            ],
                            'six_p_product' => [
                                'prod_rdIdeation_enabled' => 14,
                                'prod_techReadiness_enabled' => 15,
                                'prod_trl1_enabled' => 16,
                                'prod_trl2_enabled' => 17,
                                'prod_trl3_enabled' => 18,
                                'prod_trl4_enabled' => 19,
                                'prod_trl5_enabled' => 20,
                                'prod_trl6_enabled' => 21,
                                'prod_trl7_enabled' => 22,
                                'prod_trl8_enabled' => 23,
                                'prod_trl9_enabled' => 24,
                                'prod_investment_enabled' => 25,
                                'prod_rdTechtransfer_enabled' => 26,
                                'prod_rdExtension_enabled' => 27,
                                'prod_integrated_enabled' => 28,
                                'prod_canvasDev_enabled' => 29,
                                'prod_rdCommercialized_enabled' => 30,
                            ],
                            'six_p_people' => [
                                'ppl_gradStudies_enabled' => 31,
                                'ppl_profDev_enabled' => 32,
                                'ppl_policies_enabled' => 33,
                                'ppl_stMsmes_enabled' => 34,
                                'ppl_stiJobs_enabled' => 35,
                                'ppl_stStartups_enabled' => 36,
                                'ppl_extension_enabled' => 37,
                            ],
                            'six_p_place' => [
                                'pp_projects_enabled' => 38,
                                'pp_incubatees_enabled' => 39,
                                'pp_investment_enabled' => 40,
                                'pp_pesoValue_enabled' => 41,
                                'pp_privateS_enabled' => 42,
                                'pp_industryCollab_enabled' => 43,
                                'pp_commCollab_enabled' => 44,
                                'pp_grants_enabled' => 45,
                                'pp_umCommercialized_enabled' => 46,
                            ],
                            'six_p_policy' => [
                                'pol_policies_enabled' => 48,
                            ],
                        ];

                        $updateData = [];
                        foreach ($sixPsMapping as $column => $mapping) {
                            $enabledIds = [];
                            foreach ($mapping as $key => $sixpsId) {
                                if (!empty($sixPsData[$key]) && (int)$sixPsData[$key] === 1) {
                                    $enabledIds[] = $sixpsId;
                                }
                            }
                            $updateData[$column] = !empty($enabledIds)
                                ? '"' . implode('","', $enabledIds) . '"'
                                : null;
                        }

                        SubmissionData::where('submission_id', $submissionId)->update($updateData);
                    }

        // 5) Sites of implementation
        $sites = $validated['sites_of_implementation'] ?? [];
        if (is_array($sites)) {
            SiteOfImplementation::where('submission_id', $submissionId)->delete();
            foreach ($sites as $site) {
                if (!($site['country_id'] ?? null)) continue;
                SiteOfImplementation::create([
                    'concept_id'        => $conceptId,
                    'submission_id'     => $submissionId,
                    'country_id'        => $site['country_id'] ?? null,
                    'region_id'         => $site['region_id'] ?? null,
                    'province_id'       => $site['province_id'] ?? null,
                    'municipality_id'   => $site['municipality_id'] ?? null,
                    'barangay_id'       => $site['barangay_id'] ?? null,
                    'foreign_region'    => $site['foreign_region'] ?? null,
                    'foreign_province'  => $site['foreign_province'] ?? null,
                    'foreign_municipality'=> $site['foreign_municipality'] ?? null,
                    'foreign_barangay'  => $site['foreign_barangay'] ?? null,
                    'foreign_district'  => $site['foreign_district'] ?? null,
                ]);
            }
        }

        // 6) LIB rows
        $this->createLIB(
            $submissionId,
            $validated['target_start_date'] ?? null,
            $validated['target_completion_date'] ?? null
        );
        $libRows = SubmissionLib::where('submission_id', $submissionId)->orderBy('cyear')->get();
        if ($libRows->isEmpty()) {
            $this->createLIB($submissionId, $validated['target_start_date'], $validated['target_completion_date']);
            $libRows = SubmissionLib::where('submission_id', $submissionId)->orderBy('cyear')->get();
        }

        // 7) Link concept → submission (only if not yet linked)
    if ($concept && !$concept->submission_id && $programSubmissionId != $submissionId) {
        // \Log::info('[LINK] Attaching submission_id to component concept', [
        //     'concept_id' => $concept->concept_id,
        //     'new_submission_id' => $submissionId,
        // ]);
        $concept->submission_id = $submissionId;
        $concept->save();
    }

try {
    $componentLeaderId = $submission->user_id;

    if ($componentLeaderId) {
        // Crosscheck from user_data table
        $userData = UserData::where('user_id', $componentLeaderId)->first();
        $userAccount = User::where('id', $componentLeaderId)->first();

        if ($userData && $userAccount) {
            $existingProponent = DB::table('utxvj_pm_submission_proponents')
                ->where('submission_id', $submissionId)
                ->where('email', $userAccount->email)
                ->first();

            if (!$existingProponent) {
                DB::table('utxvj_pm_submission_proponents')->insert([
                    'submission_id'     => $submissionId,
                    'researcher_id'     => $userData->dost_researcher_id ?? 0,
                    'first_name'        => $userData->first_name ?? '',
                    'middle_name'       => $userData->middle_name ?? '',
                    'last_name'         => $userData->last_name ?? '',
                    'suffix_name'       => $userData->suffix_name ?? '',
                    'gender'            => $userData->gender ?? '',
                    'email'             => $userAccount->email ?? '',
                    'landline'          => $userData->landline ?? '',
                    'mobile'            => $userData->mobile ?? '',
                    'institution_id'    => $userData->institution_id ?? 0,
                     'fax' => $userData->fax ?? 0,
                    'other_institution' => $userData->institution_other ?? '',
                    'expertise'         => $userData->expertise ?? '',
                    'role_id'           => 2, // Project Leader
                    'title_id'          => $userData->title_id ?? 0,
                    'created_at'        => now(),
                    'updated_at'        => now(),
                ]);

              //  \Log::info("[SYNCED PROPONENT ✅] Cross-checked user_data for user_id={$componentLeaderId}, added {$userAccount->email}");
            } else {
               // \Log::info("[PROPONENT EXISTS] {$userAccount->email} already linked to submission {$submissionId}");
            }
        } else {
          //  \Log::warning("[SYNC PROPONENT SKIPPED] No user_data found for user_id={$componentLeaderId}");
        }
            }
        } catch (\Throwable $e) {
            \Log::error("[SYNC PROPONENT ERROR]", [
                'message' => $e->getMessage(),
                'submission_id' => $submissionId,
            ]);
        }




        return response()->json([
            'submission_id' => $submissionId,
            'component_id'  => $conceptId,
            'public_title'  => $validated['public_title'],
            'lib_rows'      => $libRows,
        ]);
    }


    public function createRevision(Request $request)
    {
        $submissionId = $request->input('submission_id');
        $userId = auth()->id();

        if (!$submissionId) {
            return response()->json(['error' => 'Missing submission_id'], 422);
        }

        $submission = DB::table('utxvj_pm_submissions')->where('submission_id', $submissionId)->first();
        $submissionData = DB::table('utxvj_pm_submission_data')->where('submission_id', $submissionId)->first();

        if (!$submission || !$submissionData) {
            return response()->json(['error' => 'Submission not found'], 404);
        }

        $subArr = (array) $submission;
        unset(
            $subArr['id'],
            $subArr['concept_id'],
            $subArr['draft_revision_id'],
            $subArr['equipment_status'],
            $subArr['fund_released_status'],
            $subArr['request_for_resubmission'],
            $subArr['lep_id'],
            $subArr['revision_id']
        );

        $subArr['user_id'] = $userId;
        $subArr['updated_at'] = now();

        // 🔹 Check if audit trail already exists for this submission_id
        $existingAudit = DB::table('utxvj_pm_submissions_audit_trail')
            ->where('submission_id', $submissionId)
            ->orderByDesc('revision_id')
            ->first();

        if ($existingAudit) {
            // ✅ Update existing record instead of creating new one
            $revisionId = $existingAudit->revision_id;

            DB::table('utxvj_pm_submissions_audit_trail')
                ->where('revision_id', $revisionId)
                ->update($subArr);
        } else {
            // ✅ Create a new record
            $subArr['created_at'] = now();
            $revisionId = DB::table('utxvj_pm_submissions_audit_trail')->insertGetId($subArr);
        }

        // 🔹 Mirror submission_data
        $dataArr = (array) $submissionData;
        unset($dataArr['id']);
        $dataArr['revision_id'] = $revisionId;
        $dataArr['updated_at'] = now();

        $existingDataAudit = DB::table('utxvj_pm_submission_data_audit_trail')
            ->where('submission_id', $submissionId)
            ->where('revision_id', $revisionId)
            ->first();

        if ($existingDataAudit) {
            // ✅ Update existing data audit
            DB::table('utxvj_pm_submission_data_audit_trail')
                ->where('revision_id', $revisionId)
                ->update($dataArr);
        } else {
            // ✅ Insert new data audit entry
            $dataArr['created_at'] = now();
            DB::table('utxvj_pm_submission_data_audit_trail')->insert($dataArr);
        }

        // ✅ Add LIB audit creation/update (single unified logic)
        $this->createRevisionLib(new Request([
            'submission_id' => $submissionId,
            'revision_id'   => $revisionId,
        ]));

        // 🔹 Mark submission as having this draft revision
        DB::table('utxvj_pm_submissions')
            ->where('submission_id', $submissionId)
            ->update(['draft_revision_id' => $revisionId]);

        return response()->json([
            'message' => 'Revision record created or updated successfully (including LIB).',
            'revision_id' => $revisionId,
            'submission_id' => $submissionId,
        ]);
    }

        public function createRevisionLib(Request $request)
    {
        $submissionId = (int) $request->input('submission_id');
        $revisionId   = (int) $request->input('revision_id'); // optional but nice to set

        if (!$submissionId) {
            return response()->json(['error' => 'Missing submission_id'], 422);
        }

        // 🔹 Fetch all LIBs for this submission
        $libs = DB::table('utxvj_pm_submission_lib')
            ->where('submission_id', $submissionId)
            ->get();

        if ($libs->isEmpty()) {
            return response()->json(['error' => 'No LIB records found'], 404);
        }

        // -- helper: sanitize ints and strings
        $i0 = fn($v) => is_null($v) ? 0 : (int) $v;
        $f0 = fn($v) => is_null($v) ? 0.0 : (float) $v;
        $s0 = fn($v) => is_null($v) ? '' : (string) $v;

        foreach ($libs as $lib) {
            // Map source to audit table fields
            $libArr = [
                // carry identifiers
                'lib_id'        => $i0($lib->lib_id),         // keep original lib_id for traceability
                'submission_id' => $i0($lib->submission_id),
                // year mapping: your audit table uses `cyear` (not lib_year)
                'cyear'         => $i0($lib->lib_year ?? $lib->cyear ?? 0),

                // flags / status (default to sane values)
                'current_funding'   => $i0($lib->current_funding ?? 0),
                'saving'            => $i0($lib->saving ?? 0),
                'split_fund'        => $i0($lib->split_fund ?? 0),
                'within_ceiling'    => $i0($lib->within_ceiling ?? 0),
                'above_ceiling'     => $i0($lib->above_ceiling ?? 0),
                'status'            => $i0($lib->status ?? 0), // 0=Approved Revision; 1=Returned; etc.
                'remarks'           => $s0($lib->remarks ?? ''),

                // link to revision
                'lib_revision_id'       => $i0($lib->lib_revision_id ?? 0),
                'draft_lib_revision_id' => $i0($lib->draft_lib_revision_id ?? 0),

                'updated_at' => now(),
            ];

            // 🔁 Upsert LIB audit row by (submission_id, cyear)
            $existingLib = DB::table('utxvj_pm_submission_lib_audit_trail')
                ->where('submission_id', $submissionId)
                ->where('cyear', $libArr['cyear'])
                ->first();

            if ($existingLib) {
                // update existing
                DB::table('utxvj_pm_submission_lib_audit_trail')
                    ->where('id', $existingLib->id)
                    ->update($libArr);
                $revisionLibId = $existingLib->id; // use audit table PK to link items
            } else {
                // insert new
                $libArr['created_at'] = now();
                $revisionLibId = DB::table('utxvj_pm_submission_lib_audit_trail')
                    ->insertGetId($libArr);
            }

            // 🔹 Mirror LIB items from source lib_id
            $libItems = DB::table('utxvj_pm_submission_lib_items')
                ->where('lib_id', $lib->lib_id)
                ->get();

            foreach ($libItems as $item) {
                // Always coalesce all columns to 0/'' to satisfy NOT NULLs
                $itemArr = [
                    'lib_item_id'          => $i0($item->lib_item_id),
                    'revision_id'          => $i0($revisionId),          // nice to store if available
                    'submission_id'        => $i0($submissionId),

                    // category
                    'item'                 => $i0($item->item),          // 1=PS;2=MOOE;3=CO
                    'cost_type'            => $i0($item->cost_type),     // 0=direct;1=indirect

                    // PS fields
                    'ps_type'              => $i0($item->ps_type),       // 0=Salary;1=Honoraria
                    'ps_quantity'          => $i0($item->ps_quantity),
                    'ps_num_duration'      => $i0($item->ps_num_duration),
                    'ps_item_id'           => $i0($item->ps_item_id),
                    'percent_devoted'      => $i0($item->percent_devoted),
                    'responsibilities'     => $s0($item->responsibilities),

                    // MOOE fields (⚠️ force to 0/'' when null)
                    'mooe_id'              => $i0($item->mooe_id),
                    'mooe_subcat_id'       => $i0($item->mooe_subcat_id),
                    'mooe_item_id'         => $i0($item->mooe_item_id),
                    'mooe_specification'   => $s0($item->mooe_specification),

                    // CO fields
                    'co_description'       => $s0($item->co_description),
                    'co_quantity'          => $i0($item->co_quantity),
                    'co_amount'            => $f0($item->co_amount),

                    // shared amounts / agencies
                    'amount'               => $f0($item->amount),
                    'agency_id'            => $i0($item->agency_id),
                    'counterpart_agency_id'=> $i0($item->counterpart_agency_id),
                    'counterpart_dost'     => $i0($item->counterpart_dost),

                    // IMPORTANT: link to the *audit* lib row
                    'lib_id'               => $i0($lib->lib_id),

                    'updated_at'           => now(),
                ];

                // Extra hardening by category:
                switch ($itemArr['item']) {
                    case 1: // PS → zero out MOOE/CO fields
                        $itemArr['mooe_id'] = 0;
                        $itemArr['mooe_subcat_id'] = 0;
                        $itemArr['mooe_item_id'] = 0;
                        $itemArr['mooe_specification'] = '';
                        $itemArr['co_description'] = '';
                        $itemArr['co_quantity'] = 0;
                        $itemArr['co_amount'] = 0.0;
                        break;
                    case 2: // MOOE → zero out PS/CO only if nulls slipped in
                        $itemArr['ps_type'] = $itemArr['ps_type'] ?? 0;
                        $itemArr['ps_quantity'] = $itemArr['ps_quantity'] ?? 0;
                        $itemArr['ps_num_duration'] = $itemArr['ps_num_duration'] ?? 0;
                        $itemArr['ps_item_id'] = $itemArr['ps_item_id'] ?? 0;
                        $itemArr['percent_devoted'] = $itemArr['percent_devoted'] ?? 0;
                        $itemArr['responsibilities'] = $itemArr['responsibilities'] ?? '';
                        $itemArr['co_description'] = '';
                        $itemArr['co_quantity'] = 0;
                        $itemArr['co_amount'] = 0.0;
                        break;
                    case 3: // CO → zero out PS/MOOE
                        $itemArr['ps_type'] = 0;
                        $itemArr['ps_quantity'] = 0;
                        $itemArr['ps_num_duration'] = 0;
                        $itemArr['ps_item_id'] = 0;
                        $itemArr['percent_devoted'] = 0;
                        $itemArr['responsibilities'] = '';

                        $itemArr['mooe_id'] = 0;
                        $itemArr['mooe_subcat_id'] = 0;
                        $itemArr['mooe_item_id'] = 0;
                        $itemArr['mooe_specification'] = '';
                        break;
                    default:
                        // unknown item: force all to safe zeros
                        $itemArr['item'] = 0;
                }

                // Upsert item by (lib_item_id, lib_id) in audit table
                $existingItem = DB::table('utxvj_pm_submission_lib_items_audit_trail')
                    ->where('lib_item_id', $itemArr['lib_item_id'])
                    ->where('lib_id', $revisionLibId)
                    ->first();

                if ($existingItem) {
                    DB::table('utxvj_pm_submission_lib_items_audit_trail')
                        ->where('id', $existingItem->id)
                        ->update($itemArr);
                } else {
                    $itemArr['created_at'] = now();
                    DB::table('utxvj_pm_submission_lib_items_audit_trail')
                        ->insert($itemArr);
                }
            }
        }

        return response()->json([
            'message' => 'LIB revision audit trail successfully created or updated (with defaults).',
            'submission_id' => $submissionId,
            'revision_id' => $revisionId,
        ]);
    }
    public function updateRevision(Request $request)
    {
        $submissionId = $request->input('submission_id');
        
        if (!$submissionId) {
            return response()->json(['error' => 'Missing submission_id'], 422);
        }

        if ($request->has('step2b') && is_array($request->step2b)) {
            $step2b = $request->input('step2b');
            $revisionId = $request->input('revision_id') ?? 0;
            $request->merge(array_merge($step2b, ['revision_id' => $revisionId]));
        }
        return $this->saveStep2($request, $submissionId);
    }

    private function sendSubmissionReceivedEmail($submission)
    {
        $user     = $submission->user;
        $userData = $user?->userData;
        $data     = $submission->submissionData;

        // Email
        $proponentEmail = $user?->email ?? 'noreply-dpmis@dost.gov.ph';

        // Salutation from titles table
        $salutation = $userData?->title?->title ?? 'Mr./Ms.';

        // Names from utxvj_pm_user_data
        $firstName = $userData?->first_name ?? '';
        $lastName  = $userData?->last_name ?? '';

        $proponentName = trim($firstName . ' ' . $lastName);
        $surname       = $lastName ?: 'Proponent';

        // Submission data (THIS is what prod was missing)
        $proposalCode = $data?->proposal_code ?? ('Submission-' . $submission->submission_id);
        $title        = $data?->public_title ?? 'N/A';

        $params = [
            '{$salutation}'    => $salutation,
            '{$name}'          => $surname,
            '{$proposal_code}' => $proposalCode,
            '{$title}'         => $title,
            '{$proponent}'     => $proponentName ?: 'N/A',
             '{$tracking_id}'   => $proposalCode,     
        ];

        /**
         * ==============================
         * 1. Submission_New (Staff)
         * ==============================
         */
        $newTemplate = DB::table('utxvj_pm_emails')
            ->where('email_key', 'Submission_New')
            ->first();

        if ($newTemplate) {
            $toStaff = 'pmis@dost.gov.ph';

            $subject = str_replace(array_keys($params), array_values($params), $newTemplate->subject);
            $body    = str_replace(array_keys($params), array_values($params), $newTemplate->body);

            Mail::send('mail.app', compact('subject', 'body'), function ($message) use ($toStaff, $subject) {
                $message->to($toStaff)->subject($subject);
            });

            DB::table('utxvj_pm_messages')->insert([
                'sender_id'     => $submission->user_id,
                'from'          => 'noreply-dpmis@dost.gov.ph',
                'to'            => $toStaff,
                'subject'       => $subject,
                'body'          => $body,
                'date_created'  => now(),
                'date_modefied' => now(),
                'status'        => 0,
            ]);
        }

        /**
         * ==============================
         * 2. Submission_Received (Proponent)
         * ==============================
         */
        $receivedTemplate = DB::table('utxvj_pm_emails')
            ->where('email_key', 'Submission_Received')
            ->first();

        if ($receivedTemplate && $proponentEmail) {
            $subject = str_replace(array_keys($params), array_values($params), $receivedTemplate->subject);
            $body    = str_replace(array_keys($params), array_values($params), $receivedTemplate->body);

            Mail::send('mail.app', compact('subject', 'body'), function ($message) use ($proponentEmail, $subject) {
                $message->to($proponentEmail)
                    ->from('noreply-dpmis@dost.gov.ph', 'DPMIS Notifications')
                    ->subject($subject);
            });

            DB::table('utxvj_pm_messages')->insert([
                'sender_id'     => $submission->user_id,
                'from'          => 'noreply-dpmis@dost.gov.ph',
                'to'            => $proponentEmail,
                'subject'       => $subject,
                'body'          => $body,
                'date_created'  => now(),
                'date_modefied' => now(),
                'status'        => 0,
            ]);
        }
    }




    public function saveSubmissionStatus(Request $request)
    {
        $validated = $request->validate([
            'submission_id' => 'required|integer',
            'status_id' => 'required|integer',
            'transition_id' => 'nullable|integer',
            'remarks' => 'nullable|string',
            'date_actual' => 'nullable|date',
            'user_id' => 'nullable|integer',
            'agency_status_id' => 'nullable|integer',
            'agency_status_name' => 'nullable|string',
            'agency_status_type' => 'nullable|integer',
            'evaluation_level' => 'nullable|string',
            'is_closed' => 'nullable|boolean',
            'is_council_notified' => 'nullable|boolean',
        ]);

        //  Auto-resolve transition_id if not manually passed
        $transitionId = $validated['transition_id'] ?? null;

        if (!$transitionId) {
            $transition = DB::table('utxvj_z_ajtechs_transitions')
                ->where('connected_status_id', $validated['status_id'])
                ->where('enabled', 1)
                ->orderBy('transition_id') // in case of multiple, pick the lowest
                ->first();

            if ($transition) {
                $transitionId = $transition->transition_id;
            }
        }

        // Save to submission_statuses
        $status = new SubmissionStatuses();
        $status->submission_id        = $validated['submission_id'];
        $status->concept_id           = null;
        $status->status_id            = $validated['status_id'];
        $status->transition_id        = $transitionId;
        $status->remarks              = strip_tags($validated['remarks'] ?? '');
        $status->user_id              = $validated['user_id'] ?? auth()->id();
        $status->date_modified        = now();
        $status->date_actual          = $validated['date_actual'] ?? now();
        $status->date_created         = now();
        $status->round                = 1;
        $status->agency_status_id     = $validated['agency_status_id'] ?? 1;
        $status->agency_status_name   = $validated['agency_status_name'] ?? '';
        $status->agency_status_type   = $validated['agency_status_type'] ?? 0;
        $status->agency_created_by    = auth()->user()->name ?? '';
        $status->evaluation_level     = $validated['evaluation_level'] ?? 0;
        $status->is_closed            = $validated['is_closed'] ?? 0;
        $status->is_council_notified  = $validated['is_council_notified'] ?? 0;
        $status->created_at           = now();
        $status->updated_at           = now();

        $status->save();

        // Update main submission current status
        Submissions::where('submission_id', $validated['submission_id'])->update([
            'current_status' => $validated['status_id'],
            'date_status_modified' => now(),
        ]);

        return response()->json([
            'success' => true,
            'saved_status' => $status
        ]);
    }

public function saveStep7(Request $request, $id)
{
    DB::beginTransaction();

    try {
        $submission = Submissions::with([
            'user.userData.title',
            'submissionData',
        ])->findOrFail($id);

        // ✅ BLOCK if parent/program call is closed
        $callId = (int) ($submission->call_proposal_id ?? 0);
        if ($callId > 0) {
            $this->assertCallIsOpen($callId);
        } else {
            abort(403, 'Call for Proposal not found.');
        }

        // ✅ BLOCK if any component project call is closed
        $componentCalls = Submissions::where('reference_id', $submission->submission_id)
            ->whereNotNull('call_proposal_id')
            ->pluck('call_proposal_id')
            ->unique()
            ->values();

        foreach ($componentCalls as $childCallId) {
            $this->assertCallIsOpen((int) $childCallId);
        }

        // =========================================================
        // 1) FINALIZE PARENT / PROGRAM SUBMISSION
        // =========================================================
        $submission->current_status = 3;
        $submission->save();

        $createdAt = Carbon::parse($submission->created_at);
        $year = $createdAt->format('Y');
        $month = $createdAt->format('m');

        $typeMap = [
            1 => 'A1',
            2 => 'A2',
            3 => 'B1',
            4 => 'B2',
            5 => 'C1',
            6 => 'C2',
            7 => 'D1',
            8 => 'D2',
        ];

        $typeCode = $typeMap[$submission->proposal_type] ?? 'XX';
        $cfpCode = 'NA';

        $parentAgencyId = 0;

        if ($submission->call_proposal_id) {
            $cfp = CallProposals::find($submission->call_proposal_id);
            $cfpCode = $cfp?->code ?? 'NA';
            $parentAgencyId = (int) ($cfp?->agency_id ?? 0);
        }

        $proposalCode = "{$year}-{$month}-{$typeCode}-{$cfpCode}-{$submission->submission_id}";

        SubmissionData::updateOrCreate(
            ['submission_id' => $submission->submission_id],
            [
                'proposal_code'  => $proposalCode,
                'date_submitted' => now(),
            ]
        );

        $submission->load('submissionData');

        $this->saveSubmissionStatus(new Request([
            'submission_id'       => $submission->submission_id,
            'status_id'           => 2,
            'remarks'             => 'New Fullblown Proposal Submitted',
            'agency_status_name'  => 'New submitted proposal',
            'agency_status_type'  => 1,
            'user_id'             => $submission->user_id,
        ]));

        $this->saveSubmissionStatus(new Request([
            'submission_id'       => $submission->submission_id,
            'status_id'           => 3,
            'remarks'             => 'Fullblown Proposal Received',
            'agency_status_name'  => 'Received proposal',
            'agency_status_type'  => 1,
            'user_id'             => 0,
        ]));

        if ($parentAgencyId > 0) {
            $this->saveAPISubmissionLog($submission->submission_id, $parentAgencyId);
        }

        // =========================================================
        // 2) FINALIZE COMPONENT SUBMISSIONS
        // =========================================================
        $componentSubmissions = Submissions::with('submissionData')
            ->where('reference_id', $submission->submission_id)
            ->get();

        foreach ($componentSubmissions as $component) {
            $component->current_status = 3;
            $component->save();

            $componentCreatedAt = Carbon::parse($component->created_at);
            $componentYear = $componentCreatedAt->format('Y');
            $componentMonth = $componentCreatedAt->format('m');

            $componentTypeCode = $typeMap[$component->proposal_type] ?? 'XX';
            $componentCfpCode = 'NA';
            $componentAgencyId = 0;

            if ($component->call_proposal_id) {
                $componentCfp = CallProposals::find($component->call_proposal_id);
                $componentCfpCode = $componentCfp?->code ?? 'NA';
                $componentAgencyId = (int) ($componentCfp?->agency_id ?? 0);
            }

            if ($componentAgencyId <= 0) {
                $componentAgencyId = $parentAgencyId;
            }

            $componentProposalCode = "{$componentYear}-{$componentMonth}-{$componentTypeCode}-{$componentCfpCode}-{$component->submission_id}";

            SubmissionData::updateOrCreate(
                ['submission_id' => $component->submission_id],
                [
                    'proposal_code'  => $componentProposalCode,
                    'date_submitted' => now(),
                ]
            );

            $this->saveSubmissionStatus(new Request([
                'submission_id'       => $component->submission_id,
                'status_id'           => 2,
                'remarks'             => 'New Fullblown Proposal Submitted',
                'agency_status_name'  => 'New submitted proposal',
                'agency_status_type'  => 1,
                'user_id'             => $component->user_id,
            ]));

            $this->saveSubmissionStatus(new Request([
                'submission_id'       => $component->submission_id,
                'status_id'           => 3,
                'remarks'             => 'Fullblown Proposal Received',
                'agency_status_name'  => 'Received proposal',
                'agency_status_type'  => 1,
                'user_id'             => 0,
            ]));

            if ($componentAgencyId > 0) {
                $this->saveAPISubmissionLog($component->submission_id, $componentAgencyId);
            }

            \Log::info('[STEP7 COMPONENT FINALIZED]', [
                'submission_id' => $component->submission_id,
                'reference_id'  => $component->reference_id,
                'agency_id'     => $componentAgencyId,
            ]);
        }

        $this->sendSubmissionReceivedEmail($submission);

        DB::commit();

        return response()->json([
            'success' => true,
            'parent_submission_id' => $submission->submission_id,
            'component_count' => $componentSubmissions->count(),
        ]);
    } catch (HttpExceptionInterface $e) {
        DB::rollBack();

        return response()->json([
            'success' => false,
            'message' => $e->getMessage(),
        ], $e->getStatusCode());
    } catch (\Throwable $e) {
        DB::rollBack();

        \Log::error('[SAVE STEP7 ERROR]', [
            'submission_id' => $id,
            'message'       => $e->getMessage(),
            'line'          => $e->getLine(),
            'file'          => $e->getFile(),
        ]);

        return response()->json([
            'success' => false,
            'message' => 'Failed to submit proposal.',
        ], 500);
    }
}
private function assertCallIsOpen(int $callProposalId): void
{
    $call = CallProposals::query()
        ->where('call_proposal_id', $callProposalId)
        ->first();

    if (!$call) {
        abort(403, 'Call for Proposal not found.');
    }

    $now = now();

    // check enabled first
    if ((int) $call->enabled !== 1) {
        abort(403, 'The Call for Proposal is already closed.');
    }

    // exact start datetime check
    if ($call->start_date) {
        $start = Carbon::parse($call->start_date);

        if ($now->lt($start)) {
            abort(403, 'The Call for Proposal is not yet open.');
        }
    }

    // exact end datetime check
    if ($call->end_date) {
        $end = Carbon::parse($call->end_date);

        if ($now->gt($end)) {
            abort(403, 'The Call for Proposal is already closed.');
        }
    }
}
public function canSubmit($id)
{
    $submission = Submissions::findOrFail($id);

    $callId = (int) ($submission->call_proposal_id ?? 0);

    if ($callId > 0) {
        $this->assertCallIsOpen($callId);
    } else {
        abort(403, 'Call for Proposal not found.');
    }

    $componentCalls = Submissions::where('reference_id', $submission->submission_id)
        ->whereNotNull('call_proposal_id')
        ->pluck('call_proposal_id')
        ->unique()
        ->values();

    foreach ($componentCalls as $childCallId) {
        $this->assertCallIsOpen((int) $childCallId);
    }

    return response()->json([
        'success' => true,
        'message' => 'Submission is allowed.',
    ]);
}

    protected function saveAPISubmissionLog($submissionId, $agencyId)
    {
        try {
            DB::table('utxvj_pm_api_submission_tmp_logs')->updateOrInsert(
                [
                    'submission_id' => $submissionId,
                    'agency_id'     => $agencyId,
                ],
                [
                    'date_added'    => now(),
                ]
            );

            \Log::info("API Submission Log saved for Submission ID: {$submissionId}, Agency ID: {$agencyId}");
            return true;
        } catch (\Exception $e) {
            \Log::error("Error saving API Submission Log for Submission ID {$submissionId}: " . $e->getMessage());
            return false;
        }
    }

    protected function checkCallProposal($id)
    {
        try {
            $result = DB::table('utxvj_pm_submissions as s')
                ->join('utxvj_pm_call_proposals as c', 'c.call_proposal_id', '=', 's.call_proposal_id')
                ->where('c.enabled', 1)
                ->where('c.end_date', '>=', Carbon::now())
                ->where('s.submission_id', $id)
                ->value('s.submission_id'); // Equivalent to loadResult()

            // If record exists, return true (CFP open)
            if ($result) {
                return true;
            }
        } catch (\Exception $e) {
            // Log error details (for debugging)
           \Log::error("Error checking Call for Proposal for submission {$id}: " . $e->getMessage());
            return false;
        }

        // No valid CFP found (closed/disabled)
        return false;
    }

    private function saveStep3(Request $request, $id){

        //Update Step 

    }
    private function saveStep4(Request $request, $id){

    }

    private function saveProponentLeader($submission_id, $proposal_type, $researcher_id){

        $is_program = in_array($proposal_type, [1, 3, 5]);

        // Step 1: Try to find existing proponent by role
        $query = SubmissionProponents::where('submission_id', $submission_id);

        if ($is_program) {
            $query->whereIn('role_id', [1, 6])->orderByDesc('role_id');
        } else {
            $query->where('role_id', 1);
        }

        $existingProponent = $query->first();

        // Step 2: Get researcher data
        $userData = UserData::with('user')->where('user_id', $researcher_id)->firstOrFail();
        $user = $userData->user;

        $data = [
            'submission_id' => $submission_id,
            'first_name' => ucfirst(strtolower($userData->first_name)),
            'middle_name' => ucfirst(strtolower($userData->middle_name)),
            'last_name' => ucfirst(strtolower($userData->last_name)),
            'suffix_name' => $userData->suffix_name,
            'gender' => $userData->gender,
            'expertise' => $userData->expertise,
            'email' => $user->email ?? null,
            'landline' => $userData->landline,
            'fax' => $userData->fax ?? null,
            'mobile' => $userData->mobile,
            'institution_id' => $userData->institution_id,
            'other_institution' => $userData->institution_other,
            'role_id' => $is_program ? 6 : 1,
            'title_id' => $userData->title_id,
            'researcher_id' => $userData->dost_researcher_id,
        ];

        if ($existingProponent) {
            $data['proponent_id'] = $existingProponent->proponent_id;
        }

        $this->saveSubmissionProponent($data);
    }

    private function saveSubmissionProponent(array $data)
    {
        $proponent = SubmissionProponents::updateOrCreate(
            ['proponent_id' => $data['proponent_id'] ?? null],
            [
                'submission_id' => $data['submission_id'] ?? $data['id'],
                'first_name' => $data['first_name'],
                'middle_name' => $data['middle_name'],
                'last_name' => $data['last_name'],
                'suffix_name' => $data['suffix_name'],
                'gender' => $data['gender'],
                'expertise' => $data['expertise'],
                'email' => $data['email'],
                'landline' => $data['landline'],
                'fax' => $data['fax'] ?? "",
                'mobile' => $data['mobile'] ?? "",
                'institution_id' => $data['institution_id'],
                'other_institution' => $data['other_institution'],
                'role_id' => $data['role_id'],
                'title_id' => $data['title_id'],
                'researcher_id' => $data['researcher_id'],
            ]
        );

        // Log action
        $user_id = Auth::user()->id;
        // Logs::create([
        //     'submission_id' => $data['submission_id'] ?? $data['id'],
        //     'type' => 1,
        //     "user_id"=> $user_id,
        //     'table' => 'submission_proponents',
        //     'query' => 'Upsert submission_proponents',
        //     'description' => 'Added/Updated submission team members (proponents)',
        // ]);

        return $proponent->submission_id;
    }

    public function saveSubmissionProponent2(Request $request)
    {
        $data = $request->validate([
            'submission_id' => 'required|integer',
            'first_name' => 'required|string',
            'middle_name' => 'nullable|string',
            'last_name' => 'required|string',
            'suffix_name' => 'nullable|string',
            'gender' => 'required|in:1,2,0',
            'expertise' => 'required|string',
            'email' => 'required|email',
            'landline' => 'nullable|string',
            'mobile' => 'nullable|string|max:10',
            'institution_id' => 'nullable|integer',
            'other_institution' => 'nullable|string',
            'role_id' => 'required|integer',
            'title_id' => 'required|integer',
            'researcher_id' => 'nullable|string',
            'proponent_id' => 'nullable|integer',
        ]);
        $submissionId = $this->saveProponentData($data); 
        return response()->json([
            'message' => 'Proponent saved successfully',
            'submission_id' => $submissionId
        ]);
    }

    // Keep this method private, it's internal only
    private function saveProponentData(array $data)
    {
        $proponent = SubmissionProponents::updateOrCreate(
            ['proponent_id' => $data['proponent_id'] ?? null],
            [
                'submission_id' => $data['submission_id'] ?? $data['id'],
                'first_name' => $data['first_name'],
                'middle_name' => $data['middle_name'],
                'last_name' => $data['last_name'],
                'suffix_name' => $data['suffix_name'],
                'gender' => $data['gender'],
                'expertise' => $data['expertise'],
                'email' => $data['email'],
                'landline' => $data['landline'],
                'fax' => $data['fax'] ?? "",
                'mobile' => $data['mobile'] ?? "",
                'institution_id' => $data['institution_id'],
                'other_institution' => $data['other_institution'],
                'role_id' => $data['role_id'],
                'title_id' => $data['title_id'],
                'researcher_id' => $data['researcher_id'],
            ]
        );

        return $proponent->submission_id;
    }

    private function createLIB($submission_id, $start_date, $end_date)
    {
        $start = Carbon::parse($start_date);
        $end = Carbon::parse($end_date);

        // Total number of years (rounded up)
        $months = $start->diffInMonths($end);
        $requiredYears = ceil($months / 12);

        // Get existing LIB years
        $existingLibYears = SubmissionLib::where('submission_id', $submission_id)
            ->pluck('cyear')
            ->toArray();
        for ($year = 1; $year <= $requiredYears; $year++) {
            $cyear = $start->copy()->addYears($year - 1)->year;
            if (!in_array($cyear, $existingLibYears)) {
                SubmissionLib::create([
                    'submission_id' => $submission_id,
                    'cyear' => $start->copy()->addYears($year - 1)->year,
                    'current_funding' => 0.00,
                    'saving' => 0.00,
                    'split_fund' => 0.00,
                    'within_ceiling' => 0.00,
                    'above_ceiling' => 0.00,
                    'status' => 0,
                    'remarks' => "",
                    'lib_revision_id' => 0,
                    'draft_lib_revision_id' => 0
                ]);
            }
        }
    }
    
    private function createFTMProgress($submissionId)
    {
        // Get all LIB rows for this submission
        $libs = SubmissionLib::where('submission_id', $submissionId)
            ->orderBy('cyear')
            ->get();

        foreach ($libs as $index => $lib) {
            // projectYear = 1,2,3... (based on order)
            $projectYear = $index + 1;

            FTMProgress::firstOrCreate(
                [
                    'submission_id' => $submissionId,
                    'lib_id'        => $lib->lib_id,
                ],
                [
                    'projectYear'   => $projectYear,
                    'date_created'  => Carbon::now(),
                    'is_deleted'    => 0,
                ]
            );
        }
    }

    //Delete Drafts
    public function destroy($id)
    {
        SubmissionLibItems::findOrFail($id)->delete();
        return response()->json(['success' => true]);
    }

public function listBySubmission($submission_id)
{
    // ✅ Try submission first
    $submission = Submissions::find($submission_id);

    // ✅ Try concept from submission -> concept_id first
    $concept = null;

    if ($submission && !empty($submission->concept_id)) {
        $concept = ConceptProposal::find($submission->concept_id);
    }

    // ✅ Fallback: concept linked directly by submission_id
    if (!$concept) {
        $concept = ConceptProposal::where('submission_id', $submission_id)->first();
    }

    // ✅ Fallback: query param concept_id
    if (!$concept && request()->filled('concept_id')) {
        $concept = ConceptProposal::find(request()->query('concept_id'));
    }

    // 1️⃣ Get saved proponents for THIS submission only
    $proponents = SubmissionProponents::join(
            'utxvj_pm_proponent_roles as pr',
            'utxvj_pm_submission_proponents.role_id',
            '=',
            'pr.role_id'
        )
        ->select('utxvj_pm_submission_proponents.*', 'pr.title as role_title')
        ->where('utxvj_pm_submission_proponents.submission_id', $submission_id)
        ->get();

    $existingKeys = $proponents
        ->map(function ($p) {
            return strtolower(
                ($p->email ?? '') . '|' .
                ($p->submission_id ?? '') . '|' .
                ($p->role_title ?? '')
            );
        })
        ->toArray();

    $pushIfMissing = function (array $row) use (&$proponents, &$existingKeys) {
        $key = strtolower(
            ($row['email'] ?? '') . '|' .
            ($row['submission_id'] ?? '') . '|' .
            ($row['role_title'] ?? '')
        );

        if (!in_array($key, $existingKeys)) {
            $proponents->push($row);
            $existingKeys[] = $key;
        }
    };

    // =========================================================
    // DETERMINE CONTEXT
    // =========================================================
    $isComponent = false;
    $parentSubmissionId = 0;

    if ($concept) {
        // ✅ If concept exists, use it as primary context
        // BUT use submission.reference_id when available for actual full-blown linkage
        if ($submission) {
            $isComponent = (int) ($submission->reference_id ?? 0) > 0;
            $parentSubmissionId = (int) ($submission->reference_id ?? 0);
        } else {
            // concept-only fallback
            $isComponent = (int) ($concept->reference_id ?? 0) > 0;

            if ($isComponent) {
                $parentConcept = ConceptProposal::find($concept->reference_id);
                $parentSubmissionId = (int) ($parentConcept->submission_id ?? 0);
            }
        }
    } elseif ($submission) {
        // ✅ No concept, use submission
        $isComponent = (int) ($submission->reference_id ?? 0) > 0;
        $parentSubmissionId = (int) ($submission->reference_id ?? 0);
    } else {
        // nothing found at all
        return response()->json($proponents->values()->all());
    }

    // =========================================================
    // COMPONENT
    // =========================================================
    if ($isComponent) {
        if ($parentSubmissionId > 0) {
            $program = DB::table('utxvj_pm_submissions as s')
                ->leftJoin('users as u', 's.user_id', '=', 'u.id')
                ->leftJoin('utxvj_pm_user_data as ud', 'u.id', '=', 'ud.user_id')
                ->leftJoin('utxvj_pm_user_titles as t', 'ud.title_id', '=', 't.title_id')
                ->where('s.submission_id', $parentSubmissionId)
                ->select(
                    'u.id as user_id',
                    'ud.dost_researcher_id',
                    'u.email',
                    'ud.first_name',
                    'ud.middle_name',
                    'ud.last_name',
                    'ud.suffix_name',
                    'ud.expertise',
                    'ud.mobile',
                    'ud.landline',
                    'ud.institution_id',
                    't.title as title_name',
                    'ud.gender'
                )
                ->first();

            if ($program) {
                $pushIfMissing([
                    'proponent_id'       => null,
                    'user_id'            => $program->user_id,
                    'researcher_id'      => $program->dost_researcher_id,
                    'submission_id'      => $parentSubmissionId,
                    'first_name'         => $program->first_name,
                    'middle_name'        => $program->middle_name,
                    'last_name'          => $program->last_name,
                    'suffix_name'        => $program->suffix_name,
                    'email'              => $program->email,
                    'expertise'          => $program->expertise,
                    'mobile'             => $program->mobile,
                    'landline'           => $program->landline,
                    'institution_id'     => $program->institution_id,
                    'title'              => $program->title_name ?? '',
                    'gender'             => $program->gender == 1 ? 'Male' : ((int)$program->gender === 0 ? 'Female' : ''),
                    'role_title'         => 'Program Leader',
                ]);
            }
        }

        return response()->json($proponents->values()->all());
    }

    // =========================================================
    // PROGRAM
    // =========================================================

    // 1️⃣ Include program leader itself
    $self = DB::table('utxvj_pm_submissions as s')
        ->leftJoin('users as u', 's.user_id', '=', 'u.id')
        ->leftJoin('utxvj_pm_user_data as ud', 'u.id', '=', 'ud.user_id')
        ->leftJoin('utxvj_pm_user_titles as t', 'ud.title_id', '=', 't.title_id')
        ->where('s.submission_id', $submission_id)
        ->select(
            'u.id as user_id',
            'ud.dost_researcher_id',
            'u.email',
            'ud.first_name',
            'ud.middle_name',
            'ud.last_name',
            'ud.suffix_name',
            'ud.expertise',
            'ud.mobile',
            'ud.landline',
            'ud.institution_id',
            't.title as title_name',
            'ud.gender'
        )
        ->first();

    if ($self) {
        $pushIfMissing([
            'proponent_id'       => null,
            'user_id'            => $self->user_id,
            'researcher_id'      => $self->dost_researcher_id,
            'submission_id'      => $submission_id,
            'first_name'         => $self->first_name,
            'middle_name'        => $self->middle_name,
            'last_name'          => $self->last_name,
            'suffix_name'        => $self->suffix_name,
            'email'              => $self->email,
            'expertise'          => $self->expertise,
            'mobile'             => $self->mobile,
            'landline'           => $self->landline,
            'institution_id'     => $self->institution_id,
            'title'              => $self->title_name ?? '',
            'gender'             => $self->gender == 1 ? 'Male' : ((int)$self->gender === 0 ? 'Female' : ''),
            'role_title'         => 'Program Leader',
        ]);
    }

    // 2️⃣ Include component project leaders using SUBMISSIONS
    $components = DB::table('utxvj_pm_submissions as s')
        ->leftJoin('users as u', 's.user_id', '=', 'u.id')
        ->leftJoin('utxvj_pm_user_data as ud', 'u.id', '=', 'ud.user_id')
        ->leftJoin('utxvj_pm_user_titles as t', 'ud.title_id', '=', 't.title_id')
        ->where('s.reference_id', $submission_id)
        ->select(
            's.submission_id',
            'u.id as user_id',
            'u.email',
            'ud.dost_researcher_id',
            'ud.first_name',
            'ud.middle_name',
            'ud.last_name',
            'ud.suffix_name',
            'ud.expertise',
            'ud.mobile',
            'ud.landline',
            'ud.institution_id',
            't.title as title_name',
            'ud.gender'
        )
        ->get();

    foreach ($components as $c) {
        $pushIfMissing([
            'proponent_id'       => null,
            'user_id'            => $c->user_id,
            'researcher_id'      => $c->dost_researcher_id,
            'submission_id'      => $c->submission_id,
            'first_name'         => $c->first_name,
            'middle_name'        => $c->middle_name,
            'last_name'          => $c->last_name,
            'suffix_name'        => $c->suffix_name,
            'email'              => $c->email,
            'expertise'          => $c->expertise,
            'mobile'             => $c->mobile,
            'landline'           => $c->landline,
            'institution_id'     => $c->institution_id,
            'title'              => $c->title_name ?? '',
            'gender'             => $c->gender == 1 ? 'Male' : ((int)$c->gender === 0 ? 'Female' : ''),
            'role_title'         => 'Project Leader',
        ]);
    }

    return response()->json($proponents->values()->all());
}






    public function updateMember(Request $request, $id)
    {
        $validated = $request->validate([
            'submission_id' => 'required|integer',
            'first_name' => 'required|string',
            'middle_name' => 'nullable|string',
            'last_name' => 'required|string',
            'suffix_name' => 'nullable|string',
            'gender' => 'required|in:1,2,0',
            'expertise' => 'required|string',
            'email' => 'required|email',
            'landline' => 'nullable|string',
            'mobile' => 'nullable|string|max:10',
            'institution_id' => 'nullable|integer',
            'other_institution' => 'nullable|string',
            'role_id' => 'required|integer',
            'title_id' => 'required|integer',
            'researcher_id' => 'nullable|string',
            'proponent_id' => 'nullable|integer',
        ]);

        SubmissionProponents::where('proponent_id', $id)
            ->update($validated);

        return response()->json(['message' => 'Updated successfully']);
    }

    public function updateLinkedSubmission(Request $request, $id = null)
{
    $validated = $request->validate([
        'submission_id' => 'required|integer|exists:utxvj_pm_submissions,submission_id',
        'proponent_id'  => 'nullable|integer',
        'user_id'       => 'nullable|integer',
        'researcher_id' => 'nullable|string',
    ]);

    // 1️⃣ Determine the user_id (from researcher_id if available)
    $userId = null;

    if (!empty($validated['researcher_id']) && preg_match('/-(\d+)$/', $validated['researcher_id'], $matches)) {
        $userId = (int) $matches[1];
    } elseif (!empty($validated['user_id'])) {
        $userId = (int) $validated['user_id'];
    } else {
        $userId = null;
    }


    // 2️⃣ If proponent_id exists, update that proponent’s submission_id
    if (!empty($validated['proponent_id'])) {
        SubmissionProponents::where('proponent_id', $validated['proponent_id'])
            ->update([
                'submission_id' => $validated['submission_id'],
                'updated_at' => now(),
            ]);
    }

    // 3️⃣ Always update the user_id in the submissions table
    Submissions::where('submission_id', $validated['submission_id'])
        ->update([
            'user_id' => $userId,
            'last_modified' => now(),
        ]);

    \Log::info('[LINK UPDATED]', [
        'submission_id' => $validated['submission_id'],
        'user_id' => $userId,
        'proponent_id' => $validated['proponent_id'] ?? null,
    ]);

    return response()->json(['message' => 'Submission and linkage updated successfully']);
}






    public function deleteMember($id)
    {
        SubmissionProponents::where('proponent_id', $id)
            ->delete();

        return response()->json(['message' => 'Deleted successfully']);
    }

    public function saveStep6(Request $request)
    {
        if (!$request->hasFile('files') && !$request->hasFile('files.0')) {
            return response()->json([
                'success' => true,
                'saved_files' => []
            ]);
        }

        $request->validate([
            'files'         => 'array|min:1',
            'files.*'       => 'file|mimes:pdf|max:51200', // 50 MB
            'types'         => 'array',
            'types.*'       => 'required',
            'submission_id' => 'required|integer',
        ]);

        $files = $request->file('files') ?? [];
        $types = $request->input('types', []);
        $submissionId = (int) $request->input('submission_id');
        $saved = [];

        if (count($files) !== count($types)) {
            return response()->json([
                'success' => false,
                'message' => 'Files and types count mismatch'
            ], 422);
        }

        foreach ($files as $i => $file) {
            if (!$file) {
                continue;
            }

            $supplementaryId = (int) ($types[$i] ?? 0);
            $origName = $file->getClientOriginalName();
            $ext = strtolower($file->getClientOriginalExtension() ?: 'pdf');

            DB::beginTransaction();

            try {
                $fileId = SubmissionFiles::insertGetId([
                    'submission_id'  => $submissionId,
                    'title'          => '',
                    'type'           => 'supplementary',
                    'size'           => 0,
                    'title_orig'     => $origName,
                    'upload_type'    => $supplementaryId,
                    'date_uploaded'  => now(),
                    'date_modified'  => now(),
                    'bytes'          => $file->getSize(),
                ]);

                $baseName = "{$submissionId}-{$fileId}-supplementary";
                $fileName = "{$baseName}.{$ext}";

                $publicDir = public_path("storage/submissions/{$submissionId}/supplementary");
                File::ensureDirectoryExists($publicDir);

                $fullPath = $publicDir . DIRECTORY_SEPARATOR . $fileName;
                File::put($fullPath, File::get($file->getRealPath()));

                SubmissionFiles::where('file_id', $fileId)->update([
                    'title' => $fileName,
                    'size'  => $file->getSize(),
                ]);

                DB::commit();

                $saved[] = [
                    'file_id'       => $fileId,
                    'submission_id' => $submissionId,
                    'title'         => $fileName,
                    'title_orig'    => $origName,
                    'upload_type'   => $supplementaryId,
                    'size'          => $file->getSize(),
                    'date_uploaded' => now()->toDateTimeString(),
                ];
            } catch (\Throwable $e) {
                DB::rollBack();
                throw $e;
            }
        }

        return response()->json([
            'success' => true,
            'saved_files' => $saved
        ]);
    }

    public function downloadSupplementaryFile($fileId)
    {
        $row = SubmissionFiles::find((int) $fileId);

        if (!$row) {
            return response()->json(['message' => 'Not found'], 404);
        }

        $absPath = public_path("storage/submissions/{$row->submission_id}/supplementary/{$row->title}");

        if (!\File::exists($absPath)) {
            return response()->json([
                'message' => 'File not found on server',
                'debug_path' => $absPath,
            ], 404);
        }

        $downloadName = $row->title_orig ?: $row->title;

        return response()->download($absPath, $downloadName);
    }

    public function viewSupplementaryFile($fileId)
    {
        $row = SubmissionFiles::find((int) $fileId);

        if (!$row) {
            return response()->json(['message' => 'Not found'], 404);
        }

        $absPath = public_path("storage/submissions/{$row->submission_id}/supplementary/{$row->title}");

        if (!\File::exists($absPath)) {
            return response()->json([
                'message' => 'File not found on server',
                'debug_path' => $absPath,
            ], 404);
        }

        $mime = \File::mimeType($absPath) ?: 'application/pdf';
        $inlineName = $row->title_orig ?: $row->title;

        return response()->file($absPath, [
            'Content-Type' => $mime,
            'Content-Disposition' => 'inline; filename="' . $inlineName . '"',
        ]);
    }

    public function deleteSupplementaryFile($fileId)
    {
        $file = SubmissionFiles::find((int) $fileId);

        if (!$file) {
            return response()->json(['message' => 'File not found.'], 404);
        }

        // FIXED: use the same path pattern as save/download/view
        $path = public_path("storage/submissions/{$file->submission_id}/supplementary/{$file->title}");

        if (\File::exists($path)) {
            \File::delete($path);
        }

        $file->delete();

        return response()->json(['message' => 'File deleted successfully.']);
    }

    public function getSitesWithNames(Request $request, int $submission_id, $concept_id = null)
    {
        // normalize null/0/undefined concept_id
        $concept_id = is_numeric($concept_id) && $concept_id > 0 ? (int)$concept_id : null;

        // Always try to find sites linked to the submission
        $query = SiteOfImplementation::with([
            'country',
            'region',
            'province',
            'municipality.region',
            'municipality.province',
            'barangay',
        ])->where(function ($q) use ($submission_id, $concept_id) {
            if ($concept_id) {
                // prefer concept-specific sites, fallback to submission-linked ones
                $q->where('concept_id', $concept_id)
                ->orWhere('submission_id', $submission_id);
            } else {
                // only submission-based if concept_id is missing
                $q->where('submission_id', $submission_id);
            }
        });

        $sites = $query->orderBy('site_id')->get();

        if ($sites->isEmpty()) {
            return response()->json([
                'ok' => false,
                'message' => 'No Site(s) of Implementation found for this submission.',
            ], 404);
        }

        // --- Map and format the site data ---
        $sites = $sites->map(function ($site) {
            $isPH = (int)($site->country_id ?? 0) === 177;

            $countryName  = $site->country?->title;
            $regionName   = $site->region?->title ?? $site->municipality?->region?->title;
            $provinceName = $site->province?->title ?? $site->municipality?->province?->title;
            $muniName     = $site->municipality?->title;
            $brgyName     = $site->barangay?->title;

            if (!$countryName && $site->country_id)  $countryName  = Country::find($site->country_id)?->title;
            if (!$regionName && $site->region_id)    $regionName   = Region::find($site->region_id)?->title;
            if (!$provinceName && $site->province_id)$provinceName = Province::find($site->province_id)?->title;
            if (!$muniName && $site->municipality_id)$muniName     = Municipality::find($site->municipality_id)?->title;
            if (!$brgyName && $site->barangay_id)    $brgyName     = Barangay::find($site->barangay_id)?->title;

            $foreignCountry = !$isPH ? ($countryName ?? '—') : 'Philippines';

            return [
                'site_id'         => $site->site_id,
                'submission_id'   => $site->submission_id,
                'concept_id'      => $site->concept_id,
                'country_id'      => $site->country_id,
                'region_id'       => $site->region_id ?? $site->municipality?->region_id,
                'province_id'     => $site->province_id ?? $site->municipality?->province_id,
                'municipality_id' => $site->municipality_id,
                'barangay_id'     => $site->barangay_id,

                'country_name'      => $countryName,
                'region_name'       => $regionName,
                'province_name'     => $provinceName,
                'municipality_name' => $muniName,
                'barangay_name'     => $brgyName,

                'foreign_barangay'     => $site->foreign_barangay,
                'foreign_municipality' => $site->foreign_municipality,
                'foreign_district'     => $site->foreign_district,
                'foreign_province'     => $site->foreign_province,
                'foreign_region'       => $site->foreign_region,

                'disp_country'      => $isPH ? ($countryName ?: 'Philippines') : ($foreignCountry ?: '—'),
                'disp_region'       => $isPH ? ($regionName ?: '—')       : ($site->foreign_region       ?: '—'),
                'disp_province'     => $isPH ? ($provinceName ?: '—')     : ($site->foreign_province     ?: '—'),
                'disp_municipality' => $isPH ? ($muniName ?: '—')         : ($site->foreign_municipality ?: '—'),
                'disp_barangay'     => $isPH ? ($brgyName ?: '—')         : ($site->foreign_barangay     ?: '—'),
                'disp_district'     => $isPH ? '—'                        : ($site->foreign_district     ?: '—'),
            ];
        });

        return response()->json([
            'ok' => true,
            'count' => $sites->count(),
            'sites' => $sites,
        ]);
    }




    // public function getLineItemBudget($submissionId)//for project libs
    // {
    //     $libs = DB::table('utxvj_pm_submission_lib as lib')
    //     ->where('lib.submission_id', $submissionId)
    //     ->get();
    //     $budgetData = [];
    //     foreach ($libs as $index => $lib) {
    //     $libItems = DB::table('utxvj_pm_submission_lib_items')
    //     ->where('lib_id', $lib->lib_id)
    //     ->get();
    //     $year = $index + 1; // or use $lib->cyear if defined
    //     $counterpart = 0;
    //     $dost = 0;

    //     foreach ($libItems as $item) {
    //         $amount = floatval($item->amount);
    //         if ($item->counterpart_agency_id != 0) {
    //             $counterpart += $amount;
    //         } else {
    //              $dost += $amount;
    //         }
    //     }
    //     $budgetData[] = [
    //     'year' => $year,
    //     'counterpart' => $counterpart,
    //     'dost' => $dost,
    //     'total' => $counterpart + $dost,
    //     ];
    //     }


    //     return response()->json(['ok' => true, 'budget' => $budgetData]);
    // }

    // public function getProgramLineItemBudget($submissionId)
    // {
    //     // Step 1: Get all component project submission_ids under this PROGRAM submission
    //     $componentIds = DB::table('utxvj_pm_submissions')
    //         ->where('reference_id', $submissionId) // ✅ Full-blown uses submission_id hierarchy
    //         ->pluck('submission_id')
    //         ->toArray();

    //     if (empty($componentIds)) {
    //         return response()->json([
    //             'ok' => true,
    //             'budget' => []
    //         ]);
    //     }

    //     // Step 2: Get all LIBs for these component projects
    //     $libs = DB::table('utxvj_pm_submission_lib')
    //         ->whereIn('submission_id', $componentIds)
    //         ->get();

    //     $libIdToSubmission = [];
    //     foreach ($libs as $lib) {
    //         $libIdToSubmission[$lib->lib_id] = $lib->submission_id;
    //     }

    //     // Step 3: Get all LIB items linked to those LIBs
    //     $libItems = DB::table('utxvj_pm_submission_lib_items')
    //         ->whereIn('lib_id', array_keys($libIdToSubmission))
    //         ->get();

    //     // Step 4: Group LIB items per submission_id
    //     $grouped = [];
    //     foreach ($libItems as $item) {
    //         $sid = $libIdToSubmission[$item->lib_id] ?? null;
    //         if (!$sid) continue;

    //         if (!isset($grouped[$sid])) {
    //             $grouped[$sid] = [
    //                 'dost' => 0,
    //                 'counterpart' => 0,
    //                 'total' => 0,
    //             ];
    //         }

    //         $amount = floatval($item->amount);
    //         if ($item->counterpart_agency_id != 0) {
    //             $grouped[$sid]['counterpart'] += $amount;
    //         } else {
    //             $grouped[$sid]['dost'] += $amount;
    //         }
    //         $grouped[$sid]['total'] += $amount;
    //     }

    //     // Step 5: Fetch titles of component projects
    //     $rows = DB::table('utxvj_pm_submission_data as sd')
    //         ->join('utxvj_pm_submissions as s', 's.submission_id', '=', 'sd.submission_id')
    //         ->select('sd.submission_id', 's.reference_id', 'sd.public_title')
    //         ->whereIn('sd.submission_id', $componentIds)
    //         ->get();

    //     // Step 6: Combine results into final structure
    //     $results = [];
    //     foreach ($rows as $row) {
    //         $sid = $row->submission_id;
    //         $lib = $grouped[$sid] ?? ['dost' => 0, 'counterpart' => 0, 'total' => 0];

    //         $results[] = [
    //             'submission_id'     => $sid,
    //             'reference_id'      => $row->reference_id,
    //             'title'             => $row->public_title,
    //             'dost_total'        => $lib['dost'],
    //             'counterpart_total' => $lib['counterpart'],
    //             'lib_total'         => $lib['total'],
    //         ];
    //     }

    //     // Step 7: Return JSON for Step 7 frontend
    //     return response()->json([
    //         'ok' => true,
    //         'budget' => $results,
    //     ]);
    // }



    public function getSupplementaryFiles(int $submission_id)
    {
        $supplementaryTypes = Supplementaries::pluck('title', 'supplementary_id');


        $submissionFiles = SubmissionFiles::where('submission_id', $submission_id)
            ->get()
            ->map(function ($file) use ($supplementaryTypes) {
                return [
                    'upload_type'   => $file->upload_type,
                    'file_name'     => $file->title_orig,
                    'date_uploaded' => $file->date_uploaded,
                    'revision'      => $file->revision ?? 0,
                    'type'          => $supplementaryTypes[$file->upload_type] ?? $file->upload_type,
                ];
            });

        // Combine both
        $files = collect($submissionFiles)
            ->sortByDesc('date_uploaded')
            ->values(); // ensure it's a Collection


        return response()->json([
            'ok' => true,
            'files' => $files,
        ]);
    }

    public function getTeamMember(int $submission_id)
    {
        // 1️⃣ Preload role title map: [role_id => title]
        $roleTitles = ProponentRoles::pluck('title', 'role_id');

        $members = collect();

        // 2️⃣ Get all submission IDs (program + component projects)
        $submissionIds = DB::table('utxvj_pm_submissions')
            ->where('submission_id', $submission_id)
            ->orWhere('reference_id', $submission_id)
            ->pluck('submission_id')
            ->toArray();

        // Loop through all (program + components)
        foreach ($submissionIds as $sid) {

            // (a) Submission owner
            $submission = Submissions::select(['submission_id', 'user_id'])
                ->find($sid);

            if ($submission && $submission->user_id) {
                $owner = User::select(['id', 'name', 'email'])->find($submission->user_id);

                if ($owner) {
                    $ownerRoleId = UserRoles::where('user_id', $owner->id)->value('role_id');
                    $ownerRole   = $ownerRoleId ? ($roleTitles[$ownerRoleId] ?? '—') : '—';

                    $members->push([
                        'name'    => $owner->name,
                        'contact' => $owner->email ?? '—',
                        'role'    => $ownerRole,
                        'source'  => 'submission_owner',
                        'submission_id' => $sid,
                    ]);
                }
            }

            // (b) Additional proponents for this submission
            $proponents = SubmissionProponents::where('submission_id', $sid)
                ->get([
                    'first_name', 'middle_name', 'last_name', 'suffix_name',
                    'email', 'mobile', 'landline', 'role_id'
                ]);

            foreach ($proponents as $p) {
                $middle = trim((string) $p->middle_name);
                $name = trim(
                    implode(' ', array_filter([
                        $p->first_name,
                        $middle ? mb_substr($middle, 0, 1) . '.' : null,
                        $p->last_name,
                        $p->suffix_name,
                    ]))
                );

                $contact = $p->email
                    ?: ($p->mobile ?: ($p->landline ?: '—'));

                $members->push([
                    'name'    => $name ?: '—',
                    'contact' => $contact,
                    'role'    => $p->role_id ? ($roleTitles[$p->role_id] ?? '—') : '—',
                    'source'  => 'submission_proponents',
                    'submission_id' => $sid,
                ]);
            }
        }

        // 3️⃣ De-dupe by (name + contact)
        $members = $members
            ->filter(fn ($m) => !empty($m['contact']) && $m['contact'] !== '—')
            ->groupBy(fn ($m) => mb_strtolower(trim($m['contact'])))
            ->map(function ($group) {
                // Prefer "Project Leader" if exists
                $leader = $group->first(fn ($m) => ($m['role'] ?? '') === 'Project Leader');
                return $leader ?: $group->first(); // fallback
            })
            ->values();


        return response()->json([
            'ok'      => true,
            'count'   => $members->count(),
            'members' => $members,
        ]);
    }


    public function components($conceptId)
    {
        // Step 1: Fetch components using Eloquent
        $components = ConceptProposal::where('reference_id', $conceptId)
            ->orderByDesc('concept_id')
            ->get();

        if ($components->isEmpty()) {
            return response()->json(['rows' => []]);
        }

        // Step 2: Collect all submission_ids from components that were already edited
        $submissionIds = $components->pluck('submission_id')->filter()->unique()->values();

        // Step 3: Get LIBs and their LIB IDs
        $libs = SubmissionLib::whereIn('submission_id', $submissionIds)->get()->groupBy('submission_id');

        // Step 4: Get all lib_ids and fetch their corresponding LIB items
        $allLibIds = $libs->flatten()->pluck('lib_id')->unique();
        $libItems = SubmissionLibItems::whereIn('lib_id', $allLibIds)->get();

        // Step 5: Group libItems by submission_id via lib_id mapping
        $submissionSums = [];

        foreach ($libs as $submissionId => $libGroup) {
            $submissionLibIds = $libGroup->pluck('lib_id');

            $items = $libItems->whereIn('lib_id', $submissionLibIds);

            $dostTotal = $items->where('counterpart_agency_id', 0)->sum('amount');
            $counterpartTotal = $items->where('counterpart_agency_id', '!=', 0)->sum('amount');
            $libTotal = $items->sum('amount');

            $submissionSums[$submissionId] = [
                'dost_total' => $dostTotal,
                'counterpart_total' => $counterpartTotal,
                'lib_total' => $libTotal,
            ];
        }

        // Step 6: Merge component data with fallback to submission_data for title
        $submissionDataMap = SubmissionData::whereIn('submission_id', $submissionIds)
            ->get()
            ->keyBy('submission_id');

        $rows = $components->map(function ($c) use ($submissionSums, $submissionDataMap) {
            $sums = $submissionSums[$c->submission_id] ?? ['dost_total' => 0, 'counterpart_total' => 0, 'lib_total' => 0];
            $latestTitle = $submissionDataMap[$c->submission_id]->public_title ?? $c->public_title;

            return [
                'concept_id'        => $c->concept_id,
                 'submission_id'     => $c->submission_id,
                'title'             => $latestTitle,
                'proposal_type'     => $c->proposal_type,
                'proposal_code'     => $c->proposal_code,
                'target_start_date' => $c->target_start_date,
                'current_status'   => $c->current_status,
                'counterpart_total' => $sums['counterpart_total'],
                'dost_total'        => $sums['dost_total'],
                'lib_total'         => $sums['lib_total'],
            ];
        });

        return response()->json(['rows' => $rows]);
    }

    private function getProgramComponentRows(int $programSubmissionId)
    {
        $program = Submissions::findOrFail($programSubmissionId);

        // =========================================================
        // CASE A: concept-phase program
        // =========================================================
        if (!empty($program->concept_id)) {
            $components = ConceptProposal::where('reference_id', $program->concept_id)
                ->orderByDesc('concept_id')
                ->get();

            if ($components->isEmpty()) {
                return collect();
            }

            $submissionIds = $components->pluck('submission_id')->filter()->unique()->values();

            $libs = SubmissionLib::whereIn('submission_id', $submissionIds)
                ->get()
                ->groupBy('submission_id');

            $allLibIds = $libs->flatten()->pluck('lib_id')->unique()->values();

            $libItems = $allLibIds->isEmpty()
                ? collect()
                : SubmissionLibItems::whereIn('lib_id', $allLibIds)->get();

            $submissionSums = [];

            foreach ($libs as $submissionId => $libGroup) {
                $submissionLibIds = $libGroup->pluck('lib_id')->values();

                $items = $libItems->whereIn('lib_id', $submissionLibIds);

                $dostTotal = $items->where('counterpart_agency_id', 0)->sum('amount');
                $counterpartTotal = $items->where('counterpart_agency_id', '!=', 0)->sum('amount');
                $libTotal = $items->sum('amount');

                $submissionSums[$submissionId] = [
                    'dost_total' => $dostTotal,
                    'counterpart_total' => $counterpartTotal,
                    'lib_total' => $libTotal,
                ];
            }

            $submissionDataMap = SubmissionData::whereIn('submission_id', $submissionIds)
                ->get()
                ->keyBy('submission_id');

            $submissionMetaMap = Submissions::whereIn('submission_id', $submissionIds)
                ->leftJoin('utxvj_pm_statuses as stat', 'stat.status_id', '=', 'utxvj_pm_submissions.current_status')
                ->select(
                    'utxvj_pm_submissions.submission_id',
                    'utxvj_pm_submissions.current_status',
                    'utxvj_pm_submissions.date_status_modified',
                    'stat.title as status_title',
                    'stat.legend'
                )
                ->get()
                ->keyBy('submission_id');

            return $components->map(function ($c) use ($submissionSums, $submissionDataMap, $submissionMetaMap) {
                $sums = $submissionSums[$c->submission_id] ?? [
                    'dost_total' => 0,
                    'counterpart_total' => 0,
                    'lib_total' => 0,
                ];

                $latestTitle = optional($submissionDataMap->get($c->submission_id))->public_title ?? $c->public_title;
                $latestProposalCode = optional($submissionDataMap->get($c->submission_id))->proposal_code ?? $c->proposal_code ?? '';
                $meta = $submissionMetaMap->get($c->submission_id);

                return [
                    'concept_id'        => $c->concept_id,
                    'submission_id'     => $c->submission_id,
                    'title'             => $latestTitle,
                    'proposal_type'     => $c->proposal_type,
                    'proposal_code'     => $latestProposalCode,
                    'target_start_date' => $c->target_start_date,
                    'target_end_date'   => $c->target_completion_date ?? null,
                    'current_status'    => $meta->current_status ?? $c->current_status,
                    'status_title'      => $meta->status_title ?? null,
                    'legend'            => $meta->legend ?? null,
                    'date_status_modified' => !empty($meta?->date_status_modified)
                        ? Carbon::parse($meta->date_status_modified)->format('M d, Y h:i:s A')
                        : null,
                    'counterpart_total' => $sums['counterpart_total'],
                    'dost_total'        => $sums['dost_total'],
                    'lib_total'         => $sums['lib_total'],
                ];
            })->values();
        }

        // =========================================================
        // CASE B: fullblown program
        // =========================================================
        $componentSubs = Submissions::where('reference_id', $programSubmissionId)
            ->where('submission_id', '!=', $programSubmissionId)
            ->orderByDesc('submission_id')
            ->get();

        if ($componentSubs->isEmpty()) {
            return collect();
        }

        $submissionIds = $componentSubs->pluck('submission_id')->unique()->values();

        $libs = SubmissionLib::whereIn('submission_id', $submissionIds)
            ->get()
            ->groupBy('submission_id');

        $allLibIds = $libs->flatten()->pluck('lib_id')->unique()->values();

        $libItems = $allLibIds->isEmpty()
            ? collect()
            : SubmissionLibItems::whereIn('lib_id', $allLibIds)->get();

        $submissionSums = [];

        foreach ($libs as $sid => $libGroup) {
            $submissionLibIds = $libGroup->pluck('lib_id')->values();

            $items = $libItems->whereIn('lib_id', $submissionLibIds);

            $dostTotal = $items->where('counterpart_agency_id', 0)->sum('amount');
            $counterpartTotal = $items->where('counterpart_agency_id', '!=', 0)->sum('amount');
            $libTotal = $items->sum('amount');

            $submissionSums[$sid] = [
                'dost_total' => $dostTotal,
                'counterpart_total' => $counterpartTotal,
                'lib_total' => $libTotal,
            ];
        }

        $submissionDataMap = SubmissionData::whereIn('submission_id', $submissionIds)
            ->get()
            ->keyBy('submission_id');

        $statusMetaMap = DB::table('utxvj_pm_submissions as sub')
            ->leftJoin('utxvj_pm_statuses as stat', 'stat.status_id', '=', 'sub.current_status')
            ->whereIn('sub.submission_id', $submissionIds)
            ->select(
                'sub.submission_id',
                'sub.current_status',
                'sub.date_status_modified',
                'stat.title as status_title',
                'stat.legend'
            )
            ->get()
            ->keyBy('submission_id');

        return $componentSubs->map(function ($s) use ($submissionSums, $submissionDataMap, $statusMetaMap) {
            $sid = $s->submission_id;

            $sums = $submissionSums[$sid] ?? [
                'dost_total' => 0,
                'counterpart_total' => 0,
                'lib_total' => 0,
            ];

            $sd = $submissionDataMap->get($sid);
            $meta = $statusMetaMap->get($sid);

            return [
                'concept_id'        => $s->concept_id,
                'submission_id'     => $sid,
                'title'             => optional($sd)->public_title ?? '',
                'proposal_type'     => $s->proposal_type,
                'proposal_code'     => optional($sd)->proposal_code ?? '',
                'target_start_date' => optional($sd)->target_start_date ?? null,
                'target_end_date'   => optional($sd)->target_completion_date ?? null,
                'current_status'    => $meta->current_status ?? $s->current_status,
                'status_title'      => $meta->status_title ?? null,
                'legend'            => $meta->legend ?? null,
                'date_status_modified' => !empty($meta?->date_status_modified)
                    ? Carbon::parse($meta->date_status_modified)->format('M d, Y h:i:s A')
                    : null,
                'counterpart_total' => $sums['counterpart_total'],
                'dost_total'        => $sums['dost_total'],
                'lib_total'         => $sums['lib_total'],
            ];
        })->values();
    }

    public function componentsByProgramSubmission($programSubmissionId)
    {
        $rows = $this->getProgramComponentRows((int) $programSubmissionId);
        return response()->json(['rows' => $rows]);
    }

    public function componentsByProgramReferenceSubmission(int $programSubmissionId)
    {
        // 1) Get component submissions under this program submission
        $componentSubs = Submissions::where('reference_id', $programSubmissionId)
            ->where('submission_id', '!=', $programSubmissionId) // safety
            ->orderByDesc('submission_id')
            ->get();

        if ($componentSubs->isEmpty()) {
            return response()->json(['rows' => []]);
        }

        $submissionIds = $componentSubs->pluck('submission_id')->unique()->values();

        // 2) LIBs grouped by submission_id
        $libs = SubmissionLib::whereIn('submission_id', $submissionIds)
            ->get()
            ->groupBy('submission_id');

        $allLibIds = $libs->flatten()->pluck('lib_id')->unique()->values();

        $libItems = $allLibIds->isEmpty()
            ? collect()
            : SubmissionLibItems::whereIn('lib_id', $allLibIds)->get();

        // 3) Totals per submission_id
        $submissionSums = [];

        foreach ($libs as $sid => $libGroup) {
            $submissionLibIds = $libGroup->pluck('lib_id')->values();

            $items = $libItems->whereIn('lib_id', $submissionLibIds);

            $dostTotal = $items->where('counterpart_agency_id', 0)->sum('amount');
            $counterpartTotal = $items->where('counterpart_agency_id', '!=', 0)->sum('amount');
            $libTotal = $items->sum('amount');

            $submissionSums[$sid] = [
                'dost_total' => $dostTotal,
                'counterpart_total' => $counterpartTotal,
                'lib_total' => $libTotal,
            ];
        }

        // 4) Titles & dates from submission_data
        $submissionDataMap = SubmissionData::whereIn('submission_id', $submissionIds)
            ->get()
            ->keyBy('submission_id');

        // 5) Build rows
        $rows = $componentSubs->map(function ($s) use ($submissionSums, $submissionDataMap) {
            $sid = $s->submission_id;

            $sums = $submissionSums[$sid] ?? ['dost_total' => 0, 'counterpart_total' => 0, 'lib_total' => 0];
            $sd = $submissionDataMap[$sid] ?? null;

            return [
                'concept_id'        => $s->concept_id,          // may be null, OK
                'submission_id'     => $sid,
                'title'             => $sd->public_title ?? '',
                'proposal_type'     => $s->proposal_type,
                'proposal_code'     => $sd->proposal_code ?? '',
                'target_start_date' => $sd->target_start_date ?? null,
                'target_end_date'   => $sd->target_completion_date ?? null,
                'counterpart_total' => $sums['counterpart_total'],
                'dost_total'        => $sums['dost_total'],
                'lib_total'         => $sums['lib_total'],
            ];
        });

        return response()->json(['rows' => $rows]);
    }



   public function fetchMinimalComponent($submissionId, $conceptId)
    {
        $component = ConceptProposal::select(
            'concept_id',
            'proposal_type',
            'public_title',
            'pillars_id',
            'pareas_id',
            'descriptive_summary',
            'cooperating_agency_id'
        )->findOrFail($conceptId);

        return Inertia::render('Submissions/FullBlownSteps/fullblownComponentProject', [
        'programId' => (int) $submissionId,
        'projectId' => (int) $conceptId
    ]);
    }

    public function editComponentSubmission($submissionId)
    {
        $submission = Submissions::with(['submissionData', 'implementationSites'])
            ->where('submission_id', $submissionId)
            ->firstOrFail();

        return response()->json([
            'submission_id'        => $submission->submission_id,
            'submission'           => $submission,
            'concept_id'           => $submission->concept_id,
            'submission_data'      => $submission->submissionData,
            'implementation_sites' => $submission->implementationSites,
        ]);
    }


    public function publicTitles(Request $request)
    {
        try {
            $userId = auth()->id();
            $submissionId = $request->input('submission_id');

            $query = \DB::table('utxvj_pm_submissions as s')
                ->leftJoin('utxvj_pm_submission_data as d', 's.submission_id', '=', 'd.submission_id')
                ->leftJoin('utxvj_pm_submission_data as d2', 's.reference_id', '=', 'd2.submission_id')
                ->leftJoin('users as u', 's.user_id', '=', 'u.id')
                ->leftJoin('utxvj_pm_user_data as ud', 'ud.user_id', '=', 'u.id')
                ->select(
                    's.submission_id',
                    's.reference_id',
                    \DB::raw('COALESCE(d.public_title, d2.public_title) as public_title'),
                    'u.id as user_id',
                    'u.name as user_name',
                    'u.email as user_email',
                    'ud.expertise'
                )
                ->when($submissionId, function ($q) use ($submissionId) {
                    $q->where('s.submission_id', $submissionId)
                    ->orWhere('s.reference_id', $submissionId);
                }, function ($q) use ($userId) {
                    $q->where('s.user_id', $userId);
                })
                ->orderBy('s.reference_id')
                ->orderBy('s.submission_id')
                ->get();

            return response()->json($query);

        } catch (\Throwable $e) {
            \Log::error('Error in publicTitles', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            return response()->json([
                'error' => 'Server error',
                'message' => $e->getMessage(),
            ], 500);
        }
    }


    public function editComponentProject($conceptId)
    {
        $component = ConceptProposal::with('siteOfImplementations')->findOrFail($conceptId);
        return response()->json($component);
    }

    public function showComponentLib($submissionId, $projectId)
    {
        return Inertia::render('Submissions/FullBlownSteps/FullblownCounterpartPage', [
            'submissionId' => (int) $submissionId,
            'projectId' => (int) $projectId,
        ]);
    }

    public function lib($submissionId)
    {
        // Load data for CounterpartTable
        $submission = Submissions::with('lib')->findOrFail($submissionId);

        return Inertia::render('CounterpartTable', [
            'submission' => $submission,
            // pass more props if needed
        ]);
    }

    public function statusPage(Request $request)
    {
        if ($request->wantsJson()) {
            return $this->filterByStatus($request); // still reuse this
        }

        return Inertia::render('Submissions/FullBlownList', [
            'user' => auth()->user(),
        ]);
    }


    private function getUnderEvaluations(Request $request)
    {
        $statusIds = [4, 6, 9, 10, 14, 17, 20, 24, 27, 29, 30, 32, 36, 37, 38, 39, 40, 41, 42, 43, 45, 46, 50, 51];

        $query = Submissions::query()
            ->whereIn('current_status', $statusIds)
            ->where('user_id', auth()->id())
            ->with([
                'submission_data',
                'program.submission_data',
                'submission_data.implementing_agency.region',
                'project_lead',
                'cfp',
                'current_status'
            ]);

        if ($search = $request->get('search')) {
            $query->whereHas('submission_data', function ($q) use ($search) {
                $q->where('public_title', 'like', "%{$search}%");
            });
        }

        $query->orderBy(
            $request->get('sortBy', 'submission_id'),
            $request->get('sortDir', 'desc')
        );

        $result = $query->paginate($request->get('limit', 10));

        // 🐛 Debug output (will show in Laravel log, not browser)
        \Log::debug('[getUnderEvaluations] Returned data:', $result->toArray());

        return response()->json($result);
    }

    private function getStatusGroup(string $type): array
    {
        return match ($type) {
            'drafts' => [1], // example: Draft
            'received' => [2, 3], // example: Received
            'under-evaluation' => [4, 6, 9, 10, 14, 17, 20, 24, 27, 29, 30, 32, 36, 37, 38, 39, 40, 41, 42, 43, 45, 46, 50, 51],
            'for-revisions' => [11,52],
            'approved' => [16,22,],
            'deferred' => [19],
            'disapproved' => [8,15,44,],
            default => [], // fallback or all
        };
    }

    public function filterByStatus(Request $request)
    {
        $type = $request->get('type', 'all');
        $statusIds = $this->getStatusGroup($type);
        $userId = auth()->id();

        $limit = (int) $request->get('limit', 10);
        $page  = (int) $request->get('page', 1);

        // ✅ ONLY: programs + standalone projects (NO components)
        $query = Submissions::with([
                'submissionData',
                'submissionData.implementingAgency.region',
                'cfp',
                'currentStatus',
                'user',
            ])
            ->where('user_id', $userId)
            ->when(!empty($statusIds), fn ($q) => $q->whereIn('current_status', $statusIds))
            ->where(function ($q) {
                $q->whereIn('proposal_type', [1, 3, 5]) // ✅ programs
                ->orWhere(function ($q2) {
                    $q2->whereNotIn('proposal_type', [1, 3, 5]) // ✅ projects
                        // ✅ standalone only: no parent reference
                        ->where(function ($q3) {
                            $q3->whereNull('reference_id')
                                ->orWhere('reference_id', 0);
                        });
                });
            });

        // ✅ sorting
        $sortBy  = $request->get('sortBy', 'submission_id');
        $sortDir = $request->get('sortDir', 'desc');

        // If sorting by related columns, keep submission_id fallback
        $query->orderBy($sortBy, $sortDir);

        // ✅ paginate properly (so your frontend "from/to/last_page" can work if you want)
        $paginator = $query->paginate($limit, ['*'], 'page', $page);

        return response()->json([
            'data' => $paginator->items(),
            'total' => $paginator->total(),
            'per_page' => $paginator->perPage(),
            'current_page' => $paginator->currentPage(),
            'last_page' => $paginator->lastPage(),
            'from' => $paginator->firstItem(),
            'to' => $paginator->lastItem(),
        ]);
    }



    private function getSubmissionDetails($id)
    {
        return DB::table('utxvj_pm_submissions as sub')
            ->select(
                'sub.submission_id',
                'sub.concept_id',
                'sd.proposal_code',
                'sd.public_title',
                'refsd.public_title as program_title',
                'cp.title as call_proposal_title',
                'u.name as project_leader',
                'sd.date_submitted',
                'sub.updated_at',
                'stat.title as status_title',
                'stat.legend',
                'sub.current_status',
                'sub.date_status_modified',
                'agen.title as implementing_agency_title',
                'sub.proposal_type',
                'sub.proposal_classification',

                'sub.reference_id',
                'refsd.proposal_code as program_proposal_code',


                // ✅ concept proposal fields
                'concept.proposal_code as concept_proposal_code',
                'concept.public_title as concept_proposal_title'
            )
            ->leftJoin('utxvj_pm_submission_data as sd', 'sd.submission_id', '=', 'sub.submission_id')
            ->leftJoin('utxvj_pm_submission_data as refsd', 'refsd.submission_id', '=', 'sub.reference_id')
            ->leftJoin('utxvj_pm_call_proposals as cp', 'cp.call_proposal_id', '=', 'sub.call_proposal_id')
            ->leftJoin('users as u', 'u.id', '=', 'sub.user_id')
            ->leftJoin('utxvj_pm_statuses as stat', 'stat.status_id', '=', 'sub.current_status')
            ->leftJoin('utxvj_pm_agencies as agen', 'agen.agency_id', '=', 'sd.implementing_agency_id')

            // ✅ join concept proposal table
            ->leftJoin(
                'utxvj_pm_submissions_conceptproposal as concept',
                'concept.concept_id',
                '=',
                'sub.concept_id'
            )

            ->where('sub.submission_id', $id)
            ->first();
    }

    private function getSubmissionData($submissionId)
    {
        return DB::table('utxvj_pm_submission_data')
            ->where('submission_id', $submissionId)
            ->first();
    }

    private function parseIdsFlexible($val): array
    {
        if ($val === null || $val === '') return [];
        if (is_array($val)) return array_map('strval', $val);
        if (is_numeric($val)) return [(string) $val];

        if (is_string($val)) {
            $s = trim($val);
            $maybe = json_decode($s, true);

            if (json_last_error() === JSON_ERROR_NONE) {
                if (is_string($maybe)) return [(string) $maybe];
                if (is_array($maybe)) return array_map('strval', $maybe);
            }

            return array_filter(array_map('trim', explode(',', trim($val, '[]'))));
        }

        return [(string) $val];
    }

    private function getAgencyTitles($rawIds): array
    {
        $ids = $this->parseIdsFlexible($rawIds);
        return Agencies::whereIn('agency_id', $ids)
            ->pluck('title')
            ->toArray();
    }

    private function getAvailableActions($statusId)
    {
        return Transitions::where('connected_status_id', $statusId)
            ->where('enabled', 1)
            ->orderBy('title')
            ->get();
    }

    private function getProjectStaff()
    {
        return Seniors::with('officer')
            ->whereNotNull('officer_id')
            ->where('officer_id', '>', 0)
            ->get()
            ->sortBy(fn($staff) => $staff->officer->last_name ?? '')
            ->values()
            ->map(function ($staff) {
                return [
                    'senior_id'      => $staff->senior_id,
                    'title'          => $staff->officer->last_name . ', ' . $staff->officer->first_name,
                    'officer_title'  => $staff->officer_title,
                    'assigned_count' => $staff->assigned_count ?? 0,
                ];
            });
    }

    private function getImplementationSites($submissionId)
    {
        return DB::table('utxvj_pm_submission_implementation_sites as site')
            ->leftJoin('utxvj_pm_countries as country', 'country.country_id', '=', 'site.country_id')
            ->leftJoin('utxvj_pm_regions as region', 'region.region_id', '=', 'site.region_id')
            ->leftJoin('utxvj_pm_provinces as province', 'province.province_id', '=', 'site.province_id')
            ->leftJoin('utxvj_pm_municipalities as municipality', 'municipality.municipality_id', '=', 'site.municipality_id')
            ->leftJoin('utxvj_pm_barangays as barangay', 'barangay.barangay_id', '=', 'site.barangay_id')
            ->select(
                'site.site_id',
                'site.submission_id',
                'site.foreign_barangay',
                'site.foreign_municipality',
                'site.foreign_district',
                'site.foreign_province',
                'site.foreign_region',
                'barangay.title as barangay_name',
                'municipality.title as municipality_name',
                'province.title as province_name',
                'region.title as region_name',
                'country.title as country_name'
            )
            ->where('site.submission_id', $submissionId)
            ->get();
    }

private function getLineItemBudgetSummaryData($submissionId)
{
    $libs = SubmissionLib::where('submission_id', $submissionId)->get();

    $budgetData = [];
    $overallDostTotal = 0;
    $overallCounterpartTotal = 0;

    foreach ($libs as $index => $lib) {
        $libItems = SubmissionLibItems::where('lib_id', $lib->lib_id)->get();

        // ✅ dynamic counterpart columns only
        // DOST stays as a fixed column
        $counterpartAgencyIds = $libItems
            ->filter(function ($item) {
                return (int) $item->counterpart_agency_id !== 0
                    && !empty($item->counterpart_dost);
            })
            ->pluck('counterpart_dost')
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();

        $agencyColumns = Agencies::whereIn('agency_id', $counterpartAgencyIds)
            ->get(['agency_id', 'title'])
            ->map(function ($agency) {
                return [
                    'agency_id' => (int) $agency->agency_id,
                    'title'     => $agency->title,
                ];
            })
            ->values()
            ->toArray();

        $categories = [
            1 => [
                'title' => 'Personnel Services',
                'items' => [],
            ],
            2 => [
                'title' => 'Maintenance and Other Operating Expenses',
                'items' => [],
            ],
            3 => [
                'title' => 'Capital Outlay',
                'items' => [],
            ],
        ];

        foreach ($libItems as $item) {
            $amount = (float) ($item->amount ?? 0);
            $category = $categories[$item->item] ?? null;

            if (!$category) {
                continue;
            }

            // =========================================
            // Resolve display title
            // =========================================
            if ((int) $item->item === 1) {
                $item->resolved_title = '–';

                if ($item->ps_item_id) {
                    $psItem = PersonalServiceItems::with('personalService')->find($item->ps_item_id);

                    if ($psItem && $psItem->personalService) {
                        $positionTitle = $psItem->personalService->title;
                        $salary = $psItem->salary ?? 0;

                        $qty = $item->ps_quantity ?? 0;
                        $months = $item->ps_num_duration ?? 0;

                        $costTypeLabel = (int) $item->cost_type === 0 ? 'Direct Cost' : 'Indirect Cost';
                        $psTypeLabel = (int) $item->ps_type === 0 ? 'Salary' : 'Honoraria';

                        $item->resolved_title = sprintf(
                            '<strong>%s - %s</strong><br>%d %s at ₱%s/month × %d month(s)',
                            $costTypeLabel,
                            $psTypeLabel,
                            $qty,
                            $positionTitle,
                            number_format($salary, 2),
                            $months
                        );
                    }
                }
            } elseif ((int) $item->item === 2) {
                $mooeTitle = null;
                $subcatTitle = null;
                $itemTitle = null;

                if (!empty($item->mooe_id)) {
                    $mooe = MOOE::find($item->mooe_id);
                    $mooeTitle = $mooe?->title;
                }

                if (!empty($item->mooe_subcat_id)) {
                    $mooeSubcat = MOOESubcategories::find($item->mooe_subcat_id);
                    $subcatTitle = $mooeSubcat?->title;
                }

                if (!empty($item->mooe_item_id)) {
                    $mooeItem = MOOEItems::find($item->mooe_item_id);
                    $itemTitle = $mooeItem?->title;
                }

                $parts = array_filter([
                    $mooeTitle,
                    $subcatTitle,
                    $itemTitle,
                    $item->mooe_specification,
                ], function ($value) {
                    return !is_null($value) && $value !== '' && $value !== '–' && $value !== 0;
                });

                $item->resolved_title = !empty($parts)
                    ? implode(' → ', $parts)
                    : '–';
            } elseif ((int) $item->item === 3) {
                if (!empty($item->co_description)) {
                    $qty = $item->co_quantity ?? 0;
                    $unitAmount = $item->co_amount ?? 0;

                    $item->resolved_title = sprintf(
                        '%d × %s at ₱%s each',
                        $qty,
                        $item->co_description,
                        number_format($unitAmount, 2)
                    );
                } else {
                    $item->resolved_title = '–';
                }
            } else {
                $item->resolved_title = '–';
            }

            // =========================================
            // Fixed DOST column + dynamic counterpart column
            // =========================================
            $item->is_dost = (int) $item->counterpart_agency_id === 0;
            $item->column_agency_id = $item->is_dost ? null : (int) ($item->counterpart_dost ?? 0);

            if ($item->is_dost) {
                $overallDostTotal += $amount;
            } else {
                $overallCounterpartTotal += $amount;
            }

            $categories[$item->item]['items'][] = $item;
        }

        $budgetData[] = [
            'year' => $lib->cyear ?? ('Year ' . ($index + 1)),
            'agency_columns' => $agencyColumns,
            'categories' => $categories,
        ];
    }

    return [
        'years' => $budgetData,
        'overall_totals' => [
            'dost' => $overallDostTotal,
            'counterpart' => $overallCounterpartTotal,
            'total' => $overallDostTotal + $overallCounterpartTotal,
        ],
    ];
}

    public static function toWords($num): string {
        // fallback if NumberFormatter doesn't exist
        if (!class_exists(\NumberFormatter::class)) {
            return $num; // fallback
        }

        $f = new \NumberFormatter("en", \NumberFormatter::SPELLOUT);
        return ucfirst($f->format($num));
    }

    
    private function getSupplementaryFiles2($submissionId)
    {
        return DB::table('utxvj_pm_submission_files as sf')
            ->leftJoin('utxvj_pm_submissions_concept_files as cf', 'cf.submission_id', '=', 'sf.submission_id')
            ->leftJoin('utxvj_pm_supplementaries as sup', 'sup.supplementary_id', '=', 'sf.upload_type')
            ->where('sf.submission_id', $submissionId)
            ->select(
                'sf.file_id',
                'sup.title as type_title',
                'sf.title_orig as file_name',
                'sf.date_uploaded as sf_date_uploaded',
                'sf.upload_type',
                'sf.hidden',
                'sf.revision',
                'sf.created_at',
                'cf.type as category',
                'cf.title_orig as concept_file_title',
                'cf.date_uploaded as cf_date_uploaded'
            )
            ->orderBy('sf.created_at', 'asc')
            ->get();
    }

    private function getMessages($submissionId)
{
    return DB::table('utxvj_pm_submission_messages as sm')
        ->leftJoin('utxvj_pm_messages as em', 'sm.email_id', '=', 'em.message_id')
        ->leftJoin('users as u', 'em.sender_id', '=', 'u.id')
        ->leftJoin('utxvj_pm_roles as sr', 'sr.role_id', '=', 'sm.sender_role_id')
        ->leftJoin('utxvj_pm_roles as rr', 'rr.role_id', '=', 'sm.receiver_role_id')
        ->where('sm.submission_id', $submissionId)
        ->select([
            'sm.submission_id',
            'em.subject',
            'em.body',
            'em.date_created',
            'u.name as sender_name',
            'sr.title as sender_role',
            'rr.title as receiver_role',
        ])
        ->orderBy('em.date_created', 'desc')
        ->get();
}


    public function getProjectTeamMembers($submissionId)
    {
        return DB::table('users as us')
            ->leftJoin('utxvj_pm_user_data as ud', 'ud.user_id', '=', 'us.id')
            ->leftJoin('utxvj_pm_user_roles as ur', 'ur.user_id', '=', 'us.id')
            ->leftJoin('utxvj_pm_proponent_roles as pr', 'pr.role_id', '=', 'ur.role_id')
            ->leftJoin('utxvj_pm_submissions as sub', function ($join) {
                $join->on('sub.user_id', '=', 'us.id');
            })
            ->select(
                'us.name',
                'us.email',
                'ud.expertise',
                'pr.title as role',
                DB::raw("
                    CASE
                        WHEN ud.gender = 1 THEN 'Male'
                        WHEN ud.gender = 0 THEN 'Female'
                        ELSE ''
                    END as gender
                ")
            )
            ->where('sub.submission_id', $submissionId)
            ->get();
    }


    private function getSubmissionStatuses($submissionId)
    {
        return SubmissionStatuses::with(['user', 'status', 'transition'])
            ->where('submission_id', $submissionId)
            ->orderBy('date_created', 'asc')
            ->get()
            ->map(function ($status) {
                return [
                    'submission_status_id' => $status->submission_status_id,
                    'transition_id'        => $status->transition_id,
                    'transition_title'     => optional($status->transition)->title_past,
                    'user_id'              => $status->user_id,
                    'updated_by'           => optional($status->user)->name ?? 'System-Updated',
                    'date_created'         => $status->date_created,
                    'date_actual'          => $status->date_actual,
                    'evaluation_level'     => $status->evaluation_level,
                    'remarks'              => $status->remarks,
                    'status'               => optional($status->status)->title,
                    'legend'               => optional($status->status)->legend,
                ];
            });
    }

    public function updateDateRemarks(Request $request)
    {
        $validated = $request->validate([
            'id' => 'required|integer|exists:utxvj_pm_submission_statuses,submission_status_id',
            'date_actual' => 'required|date',
            'remarks' => 'nullable|string',
        ]);

        $status = SubmissionStatuses::find($validated['id']);
        $status->date_actual = $validated['date_actual'];
        $status->remarks = strip_tags($validated['remarks']);
        $status->updated_at = now();
        $status->save();

        return response()->json(['success' => true]);
    }

    public function viewDetails($id)
    {
        $submission = $this->getSubmissionDetails($id);

        if (!$submission) {
            abort(404, 'Submission not found');
        }

        $submission->details = $this->getSubmissionData($submission->submission_id);

        $submission->details->co_implementing_agency_titles =
            $this->getAgencyTitles($submission->details->co_implementing_agency_ids ?? '');
        $submission->details->cooperating_agency_titles =
            $this->getAgencyTitles($submission->details->cooperating_agencies ?? '');

        // ✅ FETCH 6Ps Additional Data from utxvj_pm_sixpsadditional
        $sixpsAdditional = SixPsAdditional::where('submission_id', $submission->submission_id)->first();

        if ($sixpsAdditional) {
            $submission->details->six_ps = (object) $sixpsAdditional;
        } else {
            $columns = DB::getSchemaBuilder()->getColumnListing('utxvj_pm_sixpsadditional');
            $blank = [];
            foreach ($columns as $col) {
                if (!in_array($col, ['id', 'created_at', 'updated_at'])) {
                    $blank[$col] = null;
                }
            }

            // ✅ fix typo: six_ps, not six
            $submission->details->six_ps = (object) $blank;
        }

        $availableActions = $this->getAvailableActions($submission->current_status);
        $projectProposalStaff = $this->getProjectStaff();
        $sites = $this->getImplementationSites($submission->submission_id);
        $libSummary = $this->getLineItemBudgetSummaryData($submission->submission_id);
        $file = $this->getSupplementaryFiles2($submission->submission_id);
        $messages = $this->getMessages($submission->submission_id);
        $projectTeamMembers = $this->getProjectTeamMembers($submission->submission_id);
        $statuses = $this->getSubmissionStatuses($submission->submission_id);
        $programEquipments = in_array((int) $submission->proposal_type, [1, 3, 5])
            ? $this->getProgramEquipmentsData((int) $submission->submission_id)
            : collect();
        // ✅ reuse existing helper
       $componentProjects = in_array((int) $submission->proposal_type, [1, 3, 5])
        ? $this->getProgramComponentRows((int) $submission->submission_id)
        : collect();

        $submission->revisions = SubmissionDataAuditTrail::where('submission_id', $submission->submission_id)
            ->orderByDesc('revision_id')
            ->get()
            ->map(function ($revision) {
                return [
                    'revision_id'    => $revision->revision_id,
                    'public_title'   => $revision->public_title,
                    'date_submitted' => Carbon::parse($revision->created_at)->format('M d, Y h:i:s A'),
                ];
            });

        return Inertia::render('User/SubmissionDetails', [
            'submission' => array_merge((array) $submission, [
                'revisions' => $submission->revisions,
            ]),

            'availableActions'      => $availableActions,
            'projectProposalStaff'  => $projectProposalStaff,
            'pillars'               => DostPillars::all(),
            'priorityAreas'         => PriorityAreas::all(),
            'socioeconomic'         => Socioeconomic::all(),
            'portfolios'            => Portfolio::all(),
            'hnrda'                 => HNRDA::all(),
            'hnrdaItems'            => HNRDAItems::all(),
            'sdgs'                  => SDG::all(),
            'grantTypes'            => ResearchGrantTypes::all(),
            'agencies'              => Agencies::all(),
            'sites'                 => $sites,
            'budget_summary'        => $libSummary['years'],
            'budget_overall_totals' => $libSummary['overall_totals'],
            'files'                 => $file,
            'messages'              => $messages,
            'projectTeamMembers'    => $projectTeamMembers,
            'statuses'              => $statuses,
            'componentProjects'     => $componentProjects,
            'programEquipments' => $programEquipments,
        ]);
    }

    public function compareRevision($revisionId)
    {
        // 1️⃣ ORIGINAL (audit trail)
        $originalRow = SubmissionDataAuditTrail::where('revision_id', $revisionId)->first();

        if (!$originalRow) {
            return response()->json(['error' => 'Audit trail not found'], 404);
        }

        $submissionId = $originalRow->submission_id;

        // 2️⃣ REVISED (live)
        $revisedRow = SubmissionData::where('submission_id', $submissionId)->first();

        if (!$revisedRow) {
            return response()->json(['error' => 'Live submission not found'], 404);
        }

        // 3️⃣ MAIN SUBMISSION DIFF
        $original = $originalRow->getAttributes();
        $revised  = $revisedRow->getAttributes();

        $keysToCompare = array_keys($original);

        $diff = [];
        foreach ($keysToCompare as $key) {
            if (in_array($key, ['created_at', 'updated_at'])) continue;

            $originalValue = $original[$key] ?? null;
            $revisedValue  = $revised[$key] ?? null;

            if ($originalValue != $revisedValue) {
                $diff[$key] = [
                    'original' => $originalValue,
                    'revised'  => $revisedValue,
                ];
            }
        }

        // 4️⃣ LIB DIFF (only changed items — EXACT SQL conversion)
        $libDiff = DB::table('utxvj_pm_submission_lib_items_audit_trail AS orig')
            ->leftJoin('utxvj_pm_submission_lib_items AS rev', 'orig.lib_item_id', '=', 'rev.lib_item_id')
            ->where('orig.revision_id', $revisionId)
            ->where(function ($q) {
                $q->whereRaw('orig.co_description <> rev.co_description')
                ->orWhereRaw('orig.amount <> rev.amount');
            })
            ->select(
                'orig.lib_item_id',
                'orig.co_description AS original_description',
                'rev.co_description AS revised_description',
                'orig.amount AS original_amount',
                'rev.amount AS revised_amount'
            )
            ->get();

        return response()->json([
            'submission_id' => $submissionId,
            'revision_id'   => $revisionId,
            'diff'          => $diff,
            'lib_diff'      => $libDiff,
        ]);
    }






    protected function getProgramEquipmentsData($submission_id)
    {
        return SubmissionProgramEquipments::where('submission_id', $submission_id)
            ->orderBy('equipment_id')
            ->get()
            ->map(function ($row) {
                return [
                    'equipment_id' => $row->equipment_id,
                    'submission_id' => $row->submission_id,
                    'equipment_name' => $row->equipment_name,
                    'existing_implementing_agency' => $row->num_existing_equipment,
                    'existing_other_agencies' => $row->num_existing_equipment_collaborating,
                    'to_be_purchased' => $row->num_to_purchased,
                    'justification' => $row->justification,
                    'updated_at' => $row->updated_at,
                    'created_at' => $row->created_at,
                ];
            })
            ->values();
    }

    public function getEquipments($submission_id)
    {
        $equipments = $this->getProgramEquipmentsData($submission_id);

        return response()->json([
            'ok' => true,
            'equipments' => $equipments,
        ]);
    }


public function uploadImageTinyEditor(Request $request)
{
    $request->validate([
        'image' => 'required|mimes:jpeg,jpg,png|max:5120',
        'submission_id' => 'required|numeric'
    ]);

    $submissionId = $request->submission_id;
    $file = $request->file('image');
    $originalName = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
    $extension = $file->getClientOriginalExtension();
    $filename = Str::slug($originalName) . '-' . time() . '.' . $extension;

    // ✅ Save directly into /public/storage/submissions/{id}/editor
    $targetPath = public_path("storage/submissions/{$submissionId}/editor");

    // Ensure folder exists
    if (!file_exists($targetPath)) {
        mkdir($targetPath, 0775, true);
    }

    // Move file
    $file->move($targetPath, $filename);

    // ✅ Generate public URL
    $url = asset("storage/submissions/{$submissionId}/editor/{$filename}");
    return response()->json(['location' => $url], 200, [], JSON_UNESCAPED_SLASHES);
}

    public function proponents()
    {
        $rows = DB::table('users as u')
            ->join('utxvj_pm_user_roles as ur', 'ur.user_id', '=', 'u.id') // ✅ correct pivot
            ->leftJoin('utxvj_pm_user_data as ud', 'ud.user_id', '=', 'u.id')
            ->leftJoin('utxvj_pm_user_titles as t', 't.title_id', '=', 'ud.title_id') // ✅ title
            ->leftJoin('utxvj_pm_roles as r', 'r.role_id', '=', 'ur.role_id') // ✅ role title (adjust table name if needed)
            ->where('ur.role_id', 2) // ✅ Proponent only
            ->select([
                'u.id',
                'u.email',
                'ud.title_id',
                DB::raw("COALESCE(t.title,'') as title"),
                DB::raw("TRIM(CONCAT(
                    COALESCE(ud.first_name,''), ' ',
                    COALESCE(ud.middle_name,''), ' ',
                    COALESCE(ud.last_name,''), ' ',
                    COALESCE(ud.suffix_name,'')
                )) as full_name"),
                DB::raw("COALESCE(r.title,'Proponent') as role_title"),
            ])
            ->orderBy('full_name')
            ->distinct()
            ->get();

        return response()->json($rows);
    }

    public function byIds(Request $request)
    {
        $ids = collect($request->query('ids', []))
            ->filter()
            ->map(fn($v) => (int) $v)
            ->unique()
            ->values();

        if ($ids->isEmpty()) {
            return response()->json([]);
        }

        return response()->json(
            Agencies::whereIn('agency_id', $ids)
                ->where('is_deleted', 0)
                ->get()
        );
    }

public function convertToProject(Request $request, $submissionId)
{
    $request->validate([
        'kept_component_submission_id' => ['nullable'],
        'kept_component_concept_id' => ['nullable'],
    ]);

    DB::beginTransaction();

    try {
        $submission = Submissions::findOrFail($submissionId);

        $currentType = (int) $submission->proposal_type;

        if (!in_array($currentType, [1, 3, 5])) {
            return response()->json([
                'message' => 'Only Program proposals can be converted to Project.'
            ], 422);
        }

        $newType = match ($currentType) {
            1 => 2,
            3 => 4,
            5 => 6,
            default => $currentType,
        };

        // ✅ get component rows first
        $componentRows = $this->getProgramComponentRows((int) $submissionId);

        // ✅ use submission status first
        $programStatus = (int) ($submission->current_status ?? 0);

        // ✅ FALLBACK: if newly created fullblown submission is still draft,
        // use the linked concept status instead
        if (!in_array($programStatus, [53, 54]) && !empty($submission->concept_id)) {
            $conceptStatus = (int) ConceptProposal::where('concept_id', $submission->concept_id)
                ->value('current_status');

            if ($conceptStatus > 0) {
                $programStatus = $conceptStatus;
            }
        }

        // ✅ OPTIONAL: also allow if at least one component is Not Endorsed
        $hasNotEndorsedComponent = collect($componentRows)->contains(function ($row) {
            return (int) ($row['current_status'] ?? 0) === 54;
        });

        if (!in_array($programStatus, [53, 54]) && !$hasNotEndorsedComponent) {
            return response()->json([
                'message' => 'Conversion is only allowed for Endorsed or Not Endorsed Program proposals.'
            ], 422);
        }

        $keptSubmissionId = (int) ($request->kept_component_submission_id ?? 0);
        $keptConceptId = (int) ($request->kept_component_concept_id ?? 0);

        // ✅ pick requested component by submission_id or concept_id
        $keptComponent = collect($componentRows)->first(function ($row) use ($keptSubmissionId, $keptConceptId) {
            if ($keptSubmissionId && (int) ($row['submission_id'] ?? 0) === $keptSubmissionId) {
                return true;
            }

            if ($keptConceptId && (int) ($row['concept_id'] ?? 0) === $keptConceptId) {
                return true;
            }

            return false;
        });

        if (!$keptComponent) {
            return response()->json([
                'message' => 'Selected component project was not found.'
            ], 422);
        }

        // ✅ convert parent submission only
        $submission->proposal_type = $newType;
        $submission->last_modified = now();
        $submission->save();

        // ⚠️ do NOT update submission_data.proposal_type
        // that column does not exist in utxvj_pm_submission_data

        DB::commit();

        return response()->json([
            'success' => true,
            'message' => 'Program successfully converted to Project.',
            'proposal_type' => $newType,
            'submission_id' => $submission->submission_id,
            'kept_component' => $keptComponent,
        ]);
    } catch (\Throwable $e) {
        DB::rollBack();

        \Log::error('convertToProject failed', [
            'submission_id' => $submissionId,
            'error' => $e->getMessage(),
        ]);

        return response()->json([
            'message' => 'Failed to convert Program to Project.',
            'error' => $e->getMessage(),
        ], 500);
    }
}

public function getLibBudget($submissionId)
{
    $submission = Submissions::with('submissionData')->findOrFail($submissionId);

    $isProgram = in_array((int) $submission->proposal_type, [1, 3, 5]);

    if ($isProgram) {
        $programProposalCode = $submission->submissionData->proposal_code ?? null;

        $projects = Submissions::with(['submissionData', 'lib.items'])
            ->where(function ($query) use ($submissionId, $programProposalCode) {
                $query->where('reference_id', $submissionId)
                    ->orWhereHas('submissionData', function ($q) use ($submissionId, $programProposalCode) {
                        $q->where('proposal_code', 'like', '%' . $submissionId . '%');

                        if (!empty($programProposalCode)) {
                            $q->orWhere('proposal_code', $programProposalCode);
                        }
                    });
            })
            ->where('submission_id', '!=', $submissionId)
            ->whereIn('proposal_type', [2, 4, 6, 7])
            ->get()
            ->unique('submission_id')
            ->values();

        $rows = $projects->map(function ($project) {
            $allItems = collect();

            foreach ($project->lib ?? [] as $lib) {
                $allItems = $allItems->merge($lib->items ?? []);
            }

            $counterpartTotal = (float) $allItems
                ->filter(function ($item) {
                    return !is_null($item->counterpart_agency_id)
                        && (int) $item->counterpart_agency_id !== 0;
                })
                ->sum(function ($item) {
                    return (float) ($item->amount ?? 0);
                });

            $dostTotal = (float) $allItems
                ->filter(function ($item) {
                    return is_null($item->counterpart_agency_id)
                        || (int) $item->counterpart_agency_id === 0;
                })
                ->sum(function ($item) {
                    return (float) ($item->amount ?? 0);
                });

            return [
                'submission_id'     => $project->submission_id,
                'project_title'     => $project->submissionData->public_title
                                        ?? $project->public_title
                                        ?? 'Untitled Project',
                'counterpart_total' => round($counterpartTotal, 2),
                'dost_total'        => round($dostTotal, 2),
                'lib_total'         => round($counterpartTotal + $dostTotal, 2),
            ];
        })->values();

        return response()->json([
            'type'   => 'program',
            'rows'   => $rows,
            'totals' => [
                'counterpart_total' => round($rows->sum('counterpart_total'), 2),
                'dost_total'        => round($rows->sum('dost_total'), 2),
                'grand_total'       => round($rows->sum('lib_total'), 2),
            ],
        ]);
    }

    $libs = DB::table('utxvj_pm_submission_lib as lib')
        ->where('lib.submission_id', $submissionId)
        ->orderBy('lib.lib_id')
        ->get();

    $budgetData = [];
    $overallCounterpart = 0;
    $overallDost = 0;

    foreach ($libs as $index => $lib) {
        $libItems = DB::table('utxvj_pm_submission_lib_items')
            ->where('lib_id', $lib->lib_id)
            ->orderBy('lib_item_id')
            ->get();

        $year = $index + 1;

        $counterpartTotal = (float) $libItems
            ->filter(function ($item) {
                return (int) ($item->counterpart_agency_id ?? 0) !== 0;
            })
            ->sum(function ($item) {
                return (float) ($item->amount ?? 0);
            });

        $dostTotal = (float) $libItems
            ->filter(function ($item) {
                return (int) ($item->counterpart_agency_id ?? 0) === 0;
            })
            ->sum(function ($item) {
                return (float) ($item->amount ?? 0);
            });

        $overallCounterpart += $counterpartTotal;
        $overallDost += $dostTotal;

        $counterpartColumns = $libItems
            ->filter(function ($item) {
                return (int) ($item->counterpart_agency_id ?? 0) !== 0;
            })
            ->pluck('counterpart_agency_id')
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->map(function ($agencyId) {
                return [
                    'agency_id' => (int) $agencyId,
                ];
            })
            ->values()
            ->all();

        $dostColumns = $libItems
            ->filter(function ($item) {
                return (int) ($item->counterpart_agency_id ?? 0) === 0
                    && (int) ($item->counterpart_dost ?? 0) > 0;
            })
            ->pluck('counterpart_dost')
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->map(function ($agencyId) {
                return [
                    'agency_id' => (int) $agencyId,
                ];
            })
            ->values()
            ->all();

        $categoryMap = [
            1 => 'Personnel Services',
            2 => 'Maintenance and Other Operating Expenses',
            3 => 'Capital Outlay',
        ];

        $categories = collect($categoryMap)->map(function ($title, $itemType) use ($libItems) {
            $items = $libItems
                ->filter(function ($item) use ($itemType) {
                    return (int) ($item->item ?? 0) === (int) $itemType;
                })
                ->values()
                ->map(function ($item) {
                    $amount = (float) ($item->amount ?? 0);
                    $isDost = (int) ($item->counterpart_agency_id ?? 0) === 0;

                    return [
                        'lib_item_id'          => (int) $item->lib_item_id,
                        'resolved_title'       => $this->resolveLibItemTitle($item),
                        'amount'               => round($amount, 2),
                        'fund_group'           => $isDost ? 'dost' : 'counterpart',
                        'column_agency_id'     => $isDost
                            ? (int) ($item->counterpart_dost ?? 0)
                            : (int) ($item->counterpart_agency_id ?? 0),
                        'counterpart_agency_id'=> (int) ($item->counterpart_agency_id ?? 0),
                        'counterpart_dost'     => (int) ($item->counterpart_dost ?? 0),
                    ];
                })
                ->values()
                ->all();

            return [
                'title' => $title,
                'items' => $items,
            ];
        })->values()->all();

        $budgetData[] = [
            'year'                => $year,
            'counterpart'         => round($counterpartTotal, 2),
            'dost'                => round($dostTotal, 2),
            'total'               => round($counterpartTotal + $dostTotal, 2),
            'counterpart_columns' => $counterpartColumns,
            'dost_columns'        => $dostColumns,
            'categories'          => $categories,
        ];
    }

    return response()->json([
        'type'   => 'project',
        'budget' => $budgetData,
        'totals' => [
            'counterpart_total' => round($overallCounterpart, 2),
            'dost_total'        => round($overallDost, 2),
            'grand_total'       => round($overallCounterpart + $overallDost, 2),
        ],
    ]);
}

private function resolveLibItemTitle($item): string
{
    $itemType = (int) ($item->item ?? 0);

    if ($itemType === 1) {
        return $this->resolvePersonnelServiceTitle($item);
    }

    if ($itemType === 2) {
        return $this->resolveMooeTitle($item);
    }

    if ($itemType === 3) {
        return $this->resolveCapitalOutlayTitle($item);
    }

    return '—';
}

private function resolvePersonnelServiceTitle($item): string
{
    $costType = (int) ($item->cost_type ?? 0) === 1 ? 'Indirect Cost' : 'Direct Cost';
    $psType   = (int) ($item->ps_type ?? 0) === 1 ? 'Honoraria' : 'Salary';

    $psItemTitle = $this->getPsItemTitle($item->ps_item_id ?? null);

    $qty    = (float) ($item->ps_quantity ?? 0);
    $months = (float) ($item->ps_num_duration ?? 0);
    $amount = (float) ($item->amount ?? 0);

    $ratePerMonth = ($qty > 0 && $months > 0)
        ? ($amount / $qty / $months)
        : $amount;

    $line1 = $costType . ' - ' . $psType;
    $line2 = trim(
        ($qty > 0 ? $this->formatWholeNumber($qty) . ' ' : '') .
        ($psItemTitle ?: 'PS Item') .
        ' at ₱' . number_format($ratePerMonth, 2) . '/month' .
        ($months > 0 ? ' × ' . $this->formatWholeNumber($months) . ' month(s)' : '')
    );

    return $line1 . '<br>' . $line2;
}

private function resolveMooeTitle($item): string
{
    $mooeTitle       = $this->getMooeTitle($item->mooe_id ?? null);
    $mooeSubcatTitle = $this->getMooeSubcatTitle($item->mooe_subcat_id ?? null);
    $mooeItemTitle   = $this->getMooeItemTitle($item->mooe_item_id ?? null);
    $specification   = trim((string) ($item->mooe_specification ?? ''));

    $parts = array_filter([
        $mooeTitle,
        $mooeSubcatTitle,
        $mooeItemTitle,
        $specification,
    ]);

    return !empty($parts) ? implode(' → ', $parts) : 'MOOE Item';
}

private function resolveCapitalOutlayTitle($item): string
{
    $qty         = (float) ($item->co_quantity ?? 0);
    $description = trim((string) ($item->co_description ?? 'Capital Outlay Item'));
    $coAmount    = (float) ($item->co_amount ?? 0);
    $amount      = (float) ($item->amount ?? 0);

    $unitAmount = $coAmount > 0
        ? $coAmount
        : (($qty > 0) ? ($amount / $qty) : $amount);

    return trim(
        ($qty > 0 ? $this->formatWholeNumber($qty) . ' × ' : '') .
        $description .
        ' at ₱' . number_format($unitAmount, 2) . ' each'
    );
}

private function getPsItemTitle($psItemId): ?string
{
    static $cache = [];

    if (!$psItemId) {
        return null;
    }

    if (!array_key_exists($psItemId, $cache)) {
        $psItem = PersonalServiceItems::with('personalService')
            ->select('ps_item_id', 'ps_id', 'salary_grade', 'salary', 'mode_payment', 'year_rate')
            ->find($psItemId);

        if (!$psItem) {
            $cache[$psItemId] = null;
        } else {
            $cache[$psItemId] = $psItem->personalService->title ?? null;
        }
    }

    return $cache[$psItemId];
}

private function getMooeTitle($mooeId): ?string
{
    static $cache = [];

    if (!$mooeId) {
        return null;
    }

    if (!array_key_exists($mooeId, $cache)) {
        $cache[$mooeId] = MOOE::where('mooe_id', $mooeId)
            ->value('title');
    }

    return $cache[$mooeId];
}

private function getMooeSubcatTitle($subcatId): ?string
{
    static $cache = [];

    if (!$subcatId) {
        return null;
    }

    if (!array_key_exists($subcatId, $cache)) {
        $cache[$subcatId] = MOOESubcategories::where('mooe_subcat_id', $subcatId)
            ->value('title');
    }

    return $cache[$subcatId];
}

private function getMooeItemTitle($itemId): ?string
{
    static $cache = [];

    if (!$itemId) {
        return null;
    }

    if (!array_key_exists($itemId, $cache)) {
        $cache[$itemId] = MOOEItems::where('mooe_item_id', $itemId)
            ->value('title');
    }

    return $cache[$itemId];
}

private function formatWholeNumber($value): string
{
    $number = (float) $value;

    if (floor($number) == $number) {
        return (string) (int) $number;
    }

    return number_format($number, 2);
}


public function deleteImplementationSite(Request $request, $siteId)
{
    $submissionId = $request->input('submission_id');

    $query =SiteOfImplementation::where('site_id', $siteId);

    if ($submissionId) {
        $query->where('submission_id', $submissionId);
    }

    $site = $query->first();

    if (!$site) {
        return response()->json([
            'message' => 'Site of Implementation not found.',
        ], 404);
    }

    DB::table('utxvj_pm_submission_implementation_sites')
        ->where('site_id', $siteId)
        ->delete();

    return response()->json([
        'ok' => true,
        'message' => 'Site of Implementation deleted successfully.',
    ]);
}

public function deleteSubmissions($submission_id)
{
    try {
        DB::transaction(function () use ($submission_id) {
            $submission = Submissions::where('submission_id', $submission_id)->first();

            if (!$submission) {
                abort(404, 'Submission not found.');
            }

            /*
            |--------------------------------------------------------------------------
            | 1. Unlink concept proposal
            |--------------------------------------------------------------------------
            | This keeps the concept proposal record, but removes its full-blown
            | submission connection.
            */
            ConceptProposal::where('submission_id', $submission_id)
                ->update([
                    'submission_id' => null,
                ]);

            /*
            |--------------------------------------------------------------------------
            | 2. Delete submission_data
            |--------------------------------------------------------------------------
            */
            SubmissionData::where('submission_id', $submission_id)->delete();

            /*
            |--------------------------------------------------------------------------
            | 3. Delete submissions
            |--------------------------------------------------------------------------
            */
            Submissions::where('submission_id', $submission_id)->delete();
        });

        return response()->json([
            'success' => true,
            'message' => 'Submission deleted successfully.',
        ]);
    } catch (\Throwable $e) {
        return response()->json([
            'success' => false,
            'message' => $e->getMessage(),
        ], 500);
    }
}








}
