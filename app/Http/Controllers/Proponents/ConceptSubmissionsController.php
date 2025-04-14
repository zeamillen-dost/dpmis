<?php

namespace App\Http\Controllers\Proponents;

use App\Http\Controllers\Controller;
use Inertia\Inertia;
use Inertia\Response;

class ConceptSubmissionsController extends Controller
{
    //
    public function index(){
        return Inertia::render('Submissions/ConceptList');
    }

    public function add(){
        return Inertia::render('Submissions/Concept');
    }

}
