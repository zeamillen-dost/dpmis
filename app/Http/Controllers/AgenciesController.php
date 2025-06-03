<?php 
namespace App\Http\Controllers\Libraries;

use App\Http\Controllers\Controller;
use App\Models\Libraries\Agencies;
use Inertia\Inertia;

class AgenciesController extends Controller
{
    public function index()
    {
        $agencies = Agencies::with('region')->get();

        return Inertia::render('Libraries/Agencies', [
            'agencies' => $agencies
        ]);
    }
}
