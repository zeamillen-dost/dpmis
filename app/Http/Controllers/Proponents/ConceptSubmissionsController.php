<?php

namespace App\Http\Controllers\Proponents;

use App\Http\Controllers\Controller;
use Inertia\Inertia;
use Inertia\Response;
use App\Models\User;

class ConceptSubmissionsController extends Controller
{
    //
    public function index(){
        return Inertia::render('Submissions/ConceptList');
    }

    public function add(){
       $user = auth()->user();
        $userData = User::with(['userData.institution', 'userProjects'])->find($user->id);

        return Inertia::render('Submissions/Concept', [
            'userInfo' => $userData,
        ]);
    }


}
