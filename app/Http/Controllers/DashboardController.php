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
}
