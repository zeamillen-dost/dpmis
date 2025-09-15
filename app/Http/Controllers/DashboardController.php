<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Inertia\Inertia;
use Inertia\Response;
use App\Models\Submissions;
use App\Models\ConceptProposal;


class DashboardController extends Controller
{

    public function index(Request $request): Response
    {
        $user = Auth::user()->load('roles');

        if ($user->hasRole('Administrator')) {
            return Inertia::render('Dashboards/AdminDashboard', ['user' => $user]);
        } elseif ($user->hasRole('Proponent')) {
            return Inertia::render('Dashboards/ProponentDashboard', ['user' => $user]);
        } elseif ($user->hasRole('SPD Records Staff')) {
            return Inertia::render('Dashboards/AdminDashboard', ['user' => $user]);
        } elseif ($user->hasRole('Division Chief')) {
            return Inertia::render('Dashboards/AdminDashboard', ['user' => $user]);
        } elseif ($user->hasRole('Project Monitoring Staff')) {
            return Inertia::render('Dashboards/AdminDashboard', ['user' => $user]);
        } else {
            return Inertia::render('Dashboards/AdminDashboard', ['user' => $user]);
        }
    }

    public function getCounts()
    {
         $user = Auth::user(); 
             \Log::info('🧪 getCounts called by user', [
        'id' => $user?->id,
        'name' => $user?->name,
        'email' => $user?->email
    ]);


        return response()->json([
            'concept' => [
                'drafts'        => ConceptProposal::where('user_id', Auth::id())->where('current_status', 1)->count(),
                'received'      => ConceptProposal::where('user_id', Auth::id())->where('current_status', 3)->count(),
                'endorsed'      => ConceptProposal::where('user_id', Auth::id())->where('current_status', 53)->count(),
                'not-endorsed'  => ConceptProposal::where('user_id', Auth::id())->where('current_status', 54)->count(),
                'concept'       => ConceptProposal::where('user_id', Auth::id())->count() // for 'All Status'
            ],
            'fullblown' => [
                'drafts'            => Submissions::where('user_id', Auth::id())->whereIn('current_status', [1])->count(),
                'received'          => Submissions::where('user_id', Auth::id())->whereIn('current_status', [2, 3])->count(),
                'under_evaluation'  => Submissions::where('user_id', Auth::id())->whereIn('current_status', [4, 6, 9, 10, 14, 17, 20, 24, 27, 29, 30, 32,
                                                                                                                                36, 37, 38, 39, 40, 41, 42, 43, 45, 46, 50, 51
                                                                                                                            ])->count(),
                'for_revisions'     => Submissions::where('user_id', Auth::id())->whereIn('current_status', [11, 52])->count(),
                'approved'          => Submissions::where('user_id', Auth::id())->whereIn('current_status', [16, 22])->count(),
                'deferred'          => Submissions::where('user_id', Auth::id())->whereIn('current_status', [19])->count(),
                'disapproved'       => Submissions::where('user_id', Auth::id())->whereIn('current_status', [8, 15, 44])->count(),
                'all_submissions'   => Submissions::where('user_id', Auth::id())->where('current_status', '>', 1)->count()
                ]
            ]);
    }

}
