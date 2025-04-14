<?php

namespace App\Http\Controllers\Proponents;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Support\Facades\Auth;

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
use App\Models\Submissions;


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
        ]);
    }

    //Add
    public function create(Request $request){
        
    }

    //Display current Steps
    public function show(Request $request){
    
    }

    //Display current Steps
    public function update(Request $request){

    }
    
    //Delete Drafts
    public function delete(Request $request){

    }

}
