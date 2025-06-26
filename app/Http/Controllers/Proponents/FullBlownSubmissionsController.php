<?php

namespace App\Http\Controllers\Proponents;

use App\Http\Controllers\Controller;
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
    public function create(){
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

        $cfp = CallProposals::select('title', 'call_proposal_id')
            ->where('enabled', 1)
            ->where('start_date', '<=', now())
            ->where('end_date', '>=', now())
            ->orderBy('call_proposal_id', 'desc')
            ->get();

        // Pass the data to the Inertia view
        return Inertia::render('Submissions/FullBlown', [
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
        ]);
    }

    //Add New Submission
    public function store(Request $request)
    {
        $validated = $request->validate([
            'call_for_proposal' => 'nullable|integer',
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
            'call_proposal_id' => $validated['call_for_proposal'],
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
                'description' => '',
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

        $cfp = CallProposals::select('title', 'call_proposal_id')
            ->where('enabled', 1)
            ->where('start_date', '<=', now())
            ->where('end_date', '>=', now())
            ->orderBy('call_proposal_id', 'desc')
            ->get();

            if($submission){
                // Pass the data to the Inertia view
                return Inertia::render('Submissions/FullBlown', [
                    'submission_id' => $submission->submission_id,
                    'submission_progress' => $submission->submission_progress,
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
                ]);
            }else{
                return redirect()->route('access.denied');
            }
    
    }

    public function getStep1($id)
    {
        $submission = Submissions::select(
            'call_proposal_id',
            'proposal_type',
            'proposal_classification',
            // 'concept_proposal'
        )->findOrFail($id);

        return response()->json($submission);
    }

    public function getStep2b($id)
    {
        $submissionData = SubmissionData::where('submission_id', $id)->firstOrFail();

        return response()->json([
            'submission_id' => $submissionData->submission_id,
            'revision_id' => $submissionData->revision_id,
            'proposal_code' => $submissionData->proposal_code,
            'pillars_id' => $submissionData->pillars_id,
            'pareas_id' => $submissionData->pareas_id,
            'socioE_ids' => $submissionData->socioE_ids,
            'portfolio_ids' => $submissionData->portfolio_ids,
            'scientific_title' => $submissionData->scientific_title,
            'public_title' => $submissionData->public_title,
            'rationale' => $submissionData->rationale,
            'introduction' => $submissionData->introduction,
            'project_management' => $submissionData->project_management,
            'startup_background' => $submissionData->startup_background,
            'objectives' => $submissionData->objectives,
            'specific_objectives' => $submissionData->specific_objectives,
            'expected_outcome' => $submissionData->expected_outcome,
            'beneficiaries' => $submissionData->beneficiaries,
            'methodology' => $submissionData->methodology,
            'duration' => $submissionData->duration,
            'target_start_date' => $submissionData->target_start_date,
            'target_completion_date' => $submissionData->target_completion_date,
            'multi_year' => $submissionData->multi_year,
            'project_year' => $submissionData->project_year,
            'program' => $submissionData->program,
            'first_project_id' => $submissionData->first_project_id,
            'implementing_agency_id' => $submissionData->implementing_agency_id,
            'co_implementing_agency_ids' => $submissionData->co_implementing_agency_ids,
            'monitoring_agency_ids' => $submissionData->monitoring_agency_ids,
            'evaluating_agency_ids' => $submissionData->evaluating_agency_ids,
            'proponent_agency_ids' => $submissionData->proponent_agency_ids,
            'other_implementing_agency' => $submissionData->other_implementing_agency,
            'cooperating_agencies' => $submissionData->cooperating_agencies,
            'sdg_ids' => $submissionData->sdg_ids,
            'cl_ids' => $submissionData->cl_ids,
            'region_id' => $submissionData->region_id,
            'province_id' => $submissionData->province_id,
            'municipality_id' => $submissionData->municipality_id,
            'barangay_id' => $submissionData->barangay_id,
            'nationwide' => $submissionData->nationwide,
            'region_ids' => $submissionData->region_ids,
            'province_ids' => $submissionData->province_ids,
            'municipality_ids' => $submissionData->municipality_ids,
            'multi_country' => $submissionData->multi_country,
            'countries' => $submissionData->countries,
            'hnrda_id' => $submissionData->hnrda_id,
            'hnrda_item_id' => $submissionData->hnrda_item_id,
            'research_type' => $submissionData->research_type,
            'literature' => $submissionData->literature,
            'sustainability' => $submissionData->sustainability,
            'limitations' => $submissionData->limitations,
            'risks_assumptions' => $submissionData->risks_assumptions,
            'discussion' => $submissionData->discussion,
            'literature_cited' => $submissionData->literature_cited,
            'six_p_publication' => $submissionData->six_p_publication,
            'six_p_patent' => $submissionData->six_p_patent,
            'six_p_product' => $submissionData->six_p_product,
            'six_p_people' => $submissionData->six_p_people,
            'six_p_place' => $submissionData->six_p_place,
            'six_p_policy' => $submissionData->six_p_policy,
            'social_impact' => $submissionData->social_impact,
            'economic_impact' => $submissionData->economic_impact,
            'nonrd_id' => $submissionData->nonrd_id,
            'researcher_id' => $submissionData->researcher_id,
            'executive_summary' => $submissionData->executive_summary,
            'scientific_framework' => $submissionData->scientific_framework,
            'proposed_measure' => $submissionData->proposed_measure,
            'gad_score' => $submissionData->gad_score,
            'marketing_commercial_viability' => $submissionData->marketing_commercial_viability,
            'results_rd_conducted' => $submissionData->results_rd_conducted,
            'prexc_id' => $submissionData->prexc_id,
            'dost_outcome_id' => $submissionData->dost_outcome_id,
            'pdp_id' => $submissionData->pdp_id,
            'pdp_item_id' => $submissionData->pdp_item_id,
            'function_id' => $submissionData->function_id,
        ]);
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

    private function saveStep1(Request $request, $id){
        $validated = $request->validate([
            'proposal_type' => 'required|integer',
            'proposal_classification' => 'required|integer',
            'call_proposal_id' => 'required|integer',
            'backlog' => 'nullable|integer',
        ]);

        $submission = Submissions::findOrFail($id);

        $submission->update([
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
            'revision_id' => 'nullable|integer',
            'proposal_code' => 'nullable|string|max:255',
            'public_title' => 'required|string|max:255',
            'scientific_title' => 'nullable|string|max:255',
            'description' => 'nullable|string|max:255',
            'implementing_agency_id' => 'nullable|integer',
            'co_implementing_agency_ids' => 'nullable|array',
            'cooperating_agencies' => 'nullable|array',
            'research_type' => 'nullable|integer',
            'hnrda_id' => 'nullable|integer',
            'hnrda_item_id' => 'nullable|integer',
            'sdg_ids' => 'nullable|array',
            'pillars_id' => 'nullable|integer',
            'pareas_id' => 'nullable|integer',
            'socioE_ids' => 'nullable|array',
            'portfolio_ids' => 'nullable|array',
            'executive_summary' => 'nullable|string',
            'introduction' => 'nullable|string',
            'rationale' => 'nullable|string',
            'scientific_framework' => 'nullable|string',
            'objectives' => 'nullable|string',
            'specific_objectives' => 'nullable|string',
            'literature' => 'nullable|string',
            'methodology' => 'nullable|string',
            'six_p_publication' => 'nullable|array',
            'six_p_patent' => 'nullable|array',
            'six_p_product' => 'nullable|array',
            'six_p_people' => 'nullable|array',
            'six_p_place' => 'nullable|array',
            'six_p_policy' => 'nullable|array',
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
            'nationwide' => 'nullable|string',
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

            //For 6Ps
            'pub_isoscopus' => 'nullable|string',
            'pub_highimpact' => 'nullable|string',
            'pub_industry' => 'nullable|string',
            'pat_volume' => 'nullable|string',
            'pat_success' => 'nullable|string',
            'pat_globalPat' => 'nullable|string',
            'pat_um' => 'nullable|string',
            'pat_citations' => 'nullable|string',
            'pat_percentCited' => 'nullable|string',
            'pat_umFiled' => 'nullable|string',
            'pat_umGranted' => 'nullable|string',
            'pat_ipFiled' => 'nullable|string',
            'pat_granted' => 'nullable|string',
            'prod_rdIdeation' => 'nullable|string',
            'prod_techReadiness' => 'nullable|string',
            'prod_trl1' => 'nullable|string',
            'prod_trl2' => 'nullable|string',
            'prod_trl3' => 'nullable|string',
            'prod_trl4' => 'nullable|string',
            'prod_trl5' => 'nullable|string',
            'prod_trl6' => 'nullable|string',
            'prod_trl7' => 'nullable|string',
            'prod_trl8' => 'nullable|string',
            'prod_trl9' => 'nullable|string',
            'prod_investment' => 'nullable|string',
            'prod_rdTechtransfer' => 'nullable|string',
            'prod_rdExtension' => 'nullable|string',
            'prod_integrated' => 'nullable|string',
            'prod_canvasDev' => 'nullable|string',
            'prod_rdCommercialized' => 'nullable|string',
            'ppl_gradStudies' => 'nullable|string',
            'ppl_profDev' => 'nullable|string',
            'ppl_policies' => 'nullable|string',
            'ppl_stMsmes' => 'nullable|string',
            'ppl_stiJobs' => 'nullable|string',
            'ppl_stStartups' => 'nullable|string',
            'ppl_extension' => 'nullable|string',
            'pp_projects' => 'nullable|string',
            'pp_incubatees' => 'nullable|string',
            'pp_investment' => 'nullable|string',
            'pp_pesoValue' => 'nullable|string',
            'pp_privateS' => 'nullable|string',
            'pp_industryCollab' => 'nullable|string',
            'pp_commCollab' => 'nullable|string',
            'pp_grants' => 'nullable|string',
            'pp_umCommercialized' => 'nullable|string',
            'pol_policies' => 'nullable|string',
        ]);

        //Save submission Data
        SubmissionData::updateOrCreate(
            ['submission_id' => $id],
            [
                'revision_id' => $validated['revision_id'] ?? 0,
                'proposal_code' => $validated['proposal_code'] ?? null,
                'public_title' => $validated['public_title'],
                'scientific_title' => $validated['scientific_title'] ?? null,
                'description' => $validated['description'] ?? "",
                'implementing_agency_id' => $validated['implementing_agency_id'] ?? null,
                'co_implementing_agency_ids' => $validated['co_implementing_agency_ids'] ?? null,
                'cooperating_agencies' => $validated['cooperating_agencies'] ?? null,
                'research_type' => $validated['research_type'] ?? null,
                'hnrda_id' => $validated['hnrda_id'] ?? null,
                'hnrda_item_id' => $validated['hnrda_item_id'] ?? null,
                'sdg_ids' => $validated['sdg_ids'] ?? null,
                'pillars_id' => $validated['pillars_id'] ?? null,
                'pareas_id' => $validated['pareas_id'] ?? null,
                'socioE_ids' => $validated['socioE_ids'] ?? null,
                'portfolio_ids' => $validated['portfolio_ids'] ?? null,
                'executive_summary' => $validated['executive_summary'] ?? null,
                'introduction' => $validated['introduction'] ?? null,
                'rationale' => $validated['rationale'] ?? null,
                'scientific_framework' => $validated['scientific_framework'] ?? null,
                'objectives' => $validated['objectives'] ?? null,
                'specific_objectives' => $validated['specific_objectives'] ?? null,
                'literature' => $validated['literature'] ?? null,
                'methodology' => $validated['methodology'] ?? null,
                'six_p_publication' => $validated['six_p_publication'] ?? null,
                'six_p_patent' => $validated['six_p_patent'] ?? null,
                'six_p_product' => $validated['six_p_product'] ?? null,
                'six_p_people' => $validated['six_p_people'] ?? null,
                'six_p_place' => $validated['six_p_place'] ?? null,
                'six_p_policy' => $validated['six_p_policy'] ?? null,
                'expected_outcome' => $validated['expected_outcome'] ?? null,
                'social_impact' => $validated['social_impact'] ?? null,
                'economic_impact' => $validated['economic_impact'] ?? null,
                'beneficiaries' => $validated['beneficiaries'] ?? null,
                'sustainability' => $validated['sustainability'] ?? null,
                'gad_score' => $validated['gad_score'] ?? null,
                'limitations' => $validated['limitations'] ?? null,
                'risks_assumptions' => $validated['risks_assumptions'] ?? null,
                'literature_cited' => $validated['literature_cited'] ?? null,
                'project_management' => $validated['project_management'] ?? null,
                'startup_background' => $validated['startup_background'] ?? null,
                'duration' => $validated['duration'] ?? null,
                'target_start_date' => $validated['target_start_date'] ?? null,
                'target_completion_date' => $validated['target_completion_date'] ?? null,
                'multi_year' => $validated['multi_year'] ?? null,
                'project_year' => $validated['project_year'] ?? null,
                'program' => $validated['program'] ?? null,
                'first_project_id' => $validated['first_project_id'] ?? null,
                'monitoring_agency_ids' => $validated['monitoring_agency_ids'] ?? null,
                'evaluating_agency_ids' => $validated['evaluating_agency_ids'] ?? null,
                'proponent_agency_ids' => $validated['proponent_agency_ids'] ?? null,
                'other_implementing_agency' => $validated['other_implementing_agency'] ?? null,
                'cl_ids' => $validated['cl_ids'] ?? null,
                'region_id' => $validated['region_id'] ?? null,
                'province_id' => $validated['province_id'] ?? null,
                'municipality_id' => $validated['municipality_id'] ?? null,
                'barangay_id' => $validated['barangay_id'] ?? null,
                'nationwide' => $validated['nationwide'] ?? null,
                'region_ids' => $validated['region_ids'] ?? null,
                'province_ids' => $validated['province_ids'] ?? null,
                'municipality_ids' => $validated['municipality_ids'] ?? null,
                'multi_country' => $validated['multi_country'] ?? null,
                'countries' => $validated['countries'] ?? null,
                'discussion' => $validated['discussion'] ?? null,
                'nonrd_id' => $validated['nonrd_id'] ?? null,
                'researcher_id' => $validated['researcher_id'] ?? null,
                'proposed_measure' => $validated['proposed_measure'] ?? null,
                'marketing_commercial_viability' => $validated['marketing_commercial_viability'] ?? null,
                'results_rd_conducted' => $validated['results_rd_conducted'] ?? null,
                'prexc_id' => $validated['prexc_id'] ?? null,
                'dost_outcome_id' => $validated['dost_outcome_id'] ?? null,
                'pdp_id' => $validated['pdp_id'] ?? null,
                'pdp_item_id' => $validated['pdp_item_id'] ?? null,
                'function_id' => $validated['function_id'] ?? null,
            ]
        );

        // Save 6Ps Data
        SubmissionSixPs::updateOrCreate(
            ['submission_id' => $id],
            [
                'pub_isoscopus' => $validated['pub_isoscopus'],
                'pub_highimpact' => $validated['pub_highimpact'],
                'pub_industry' => $validated['pub_industry'],
                'pat_volume' => $validated['pat_volume'],
                'pat_success' => $validated['pat_success'],
                'pat_globalPat' => $validated['pat_globalPat'],
                'pat_um' => $validated['pat_um'],
                'pat_citations' => $validated['pat_citations'],
                'pat_percentCited' => $validated['pat_percentCited'],
                'pat_umFiled' => $validated['pat_umFiled'],
                'pat_umGranted' => $validated['pat_umGranted'],
                'pat_ipFiled' => $validated['pat_ipFiled'],
                'pat_granted' => $validated['pat_granted'],
                'prod_rdIdeation' => $validated['prod_rdIdeation'],
                'prod_techReadiness' => $validated['prod_techReadiness'],
                'prod_trl1' => $validated['prod_trl1'],
                'prod_trl2' => $validated['prod_trl2'],
                'prod_trl3' => $validated['prod_trl3'],
                'prod_trl4' => $validated['prod_trl4'],
                'prod_trl5' => $validated['prod_trl5'],
                'prod_trl6' => $validated['prod_trl6'],
                'prod_trl7' => $validated['prod_trl7'],
                'prod_trl8' => $validated['prod_trl8'],
                'prod_trl9' => $validated['prod_trl9'],
                'prod_investment' => $validated['prod_investment'],
                'prod_rdTechtransfer' => $validated['prod_rdTechtransfer'],
                'prod_rdExtension' => $validated['prod_rdExtension'],
                'prod_integrated' => $validated['prod_integrated'],

                'prod_canvasDev' => $validated['prod_canvasDev'],
                'prod_rdCommercialized' => $validated['prod_rdCommercialized'],
                'ppl_gradStudies' => $validated['ppl_gradStudies'],
                'ppl_profDev' => $validated['ppl_profDev'],
                'ppl_policies' => $validated['ppl_policies'],
                'ppl_stMsmes' => $validated['ppl_stMsmes'],
                'ppl_stiJobs' => $validated['ppl_stiJobs'],
                'ppl_stStartups' => $validated['ppl_stStartups'],
                'ppl_extension' => $validated['ppl_extension'],
                'pp_projects' => $validated['pp_projects'],
                'pp_incubatees' => $validated['pp_incubatees'],
                'pp_investment' => $validated['pp_investment'],
                'pp_pesoValue' => $validated['pp_pesoValue'],
                'pp_privateS' => $validated['pp_privateS'],
                'pp_industryCollab' => $validated['pp_industryCollab'],
                'pp_commCollab' => $validated['pp_commCollab'],
                'pp_grants' => $validated['pp_grants'],
                'pp_umCommercialized' => $validated['pp_umCommercialized'],
                'pol_policies' => $validated['pol_policies'],
            ]
        );

        //Update progress of submission
        Submissions::where('submission_id', $id)->update([
            'submission_progress' => 3,
            'last_modified' => now(),
        ]);

        // Save Proponent Leader
        $this->saveProponentLeader($validated['submission_id'], $validated['proposal_type'], $validated['researcher_id']);
        
        //Create LIB
        $this->createLIB($validated['submission_id'], $validated['target_start_date'], $validated['target_completion_date']);

        return response()->json(['message' => 'Step 2 data saved successfully.']);
    }

    private function saveStep3(Request $request, $id){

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
                'fax' => $data['fax'] ?? null,
                'mobile' => $data['mobile'],
                'institution_id' => $data['institution_id'],
                'other_institution' => $data['other_institution'],
                'role_id' => $data['role_id'],
                'title_id' => $data['title_id'],
                'researcher_id' => $data['researcher_id'],
            ]
        );

        // Optional: Log action
        Logs::create([
            'submission_id' => $data['submission_id'] ?? $data['id'],
            'type' => 1,
            'table' => 'submission_proponents',
            'query' => 'Upsert submission_proponents',
            'description' => 'Added/Updated submission team members (proponents)',
        ]);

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
                ]);
            }
        }
    }
    
    
    //Delete Drafts
    public function destroy(string $id){

    }

}
