<?php

namespace App\Http\Controllers\Proponents;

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

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class FullBlownSubmissionsController extends Controller
{
    //
    public function index(){
        return Inertia::render('Dashboard');
    }

    //Display
    public function addNew(Request $request){        // Retrieve all libraries, or you can modify this as needed to pass specific data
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
