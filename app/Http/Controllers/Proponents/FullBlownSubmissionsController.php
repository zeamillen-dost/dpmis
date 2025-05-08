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


class FullBlownSubmissionsController extends Controller
{
    //
    public function index(Request $request){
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
    public function addNew(Request $request){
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
    public function create(Request $request)
    {
        $validated = $request->validate([
            'call_proposal_id' => 'required|integer',
            'proposal_type' => 'required|integer',
            'proposal_classification' => 'required|integer',
            'backlog' => 'nullable|integer',
        ]);
    
        $user_id = Auth::user()->id;
        $division_id = Auth::user()->division_id ?? null;
        $submission_progress = 2;
        $now = now();
    
        DB::beginTransaction();
        try {
            $submission = Submissions::create([
                'proposal_type' => $validated['proposal_type'],
                'proposal_classification' => $validated['proposal_classification'],
                'call_proposal_id' => $validated['call_proposal_id'],
                'user_id' => $user_id,
                'division_id' => $division_id,
                'backlog' => $validated['backlog'] ?? 0,
                'submission_progress' => $submission_progress,
                'last_modified' => $now
            ]);
    
            SubmissionData::create([
                'submission_id' => $submission->submission_id,
                'public_title' => 'Untitled'
            ]);
    
            DB::commit();
            return response()->json(['submission_id' => $submission->id], 201);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['error' => 'Failed to create submission.', 'details' => $e->getMessage()], 500);
        }
    }
    

    //Display details page
    public function show(Request $request){
    
    }

    //Update Submissions field (PATCH)
    public function update(Request $request, $id)
    {
        $validated = $request->validate([
            // Submissions fields
            'concept_proposal_id' => 'sometimes|nullable|integer',
            'call_proposal_id' => 'sometimes|integer',
            'proposal_type' => 'sometimes|integer',
            'proposal_classification' => 'sometimes|integer',
            'backlog' => 'sometimes|nullable|integer',

            // SubmissionData fields
            'public_title' => 'sometimes|nullable|string',
            'abstract' => 'sometimes|nullable|string',
            'objectives' => 'sometimes|nullable|string',
        ]);
    
        $division_id = Auth::user()->division_id ?? null;
        $submission_progress = 2;
        $now = now();
    
        try {
            $submission = Submissions::findOrFail($id);

            $submission->fill($validated);
            $submission->last_modified = now();  // optional field you're controlling
            $submission->save();

            $submissionData = SubmissionData::where('submission_id', $submission->submission_id)->first();
            
            $submissionData->fill($validated);
            $submissionData->last_modified = now();  // optional field you're controlling
            $submissionData->save();

            // $submission->update([
            //     'proposal_type' => $validated['proposal_type'],
            //     'proposal_classification' => $validated['proposal_classification'],
            //     'call_proposal_id' => $validated['call_proposal_id'],
            //     'division_id' => $division_id,
            //     'backlog' => $validated['backlog'] ?? 0,
            //     'submission_progress' => $submission_progress,
            //     'last_modified' => $now
            // ]);
    
            return response()->json(['message' => 'Submission updated successfully.']);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Failed to update submission.', 'details' => $e->getMessage()], 500);
        }
    }
    
    
    //Delete Drafts
    public function delete(Request $request){

    }

}
