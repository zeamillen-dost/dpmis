<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Support\Facades\Hash;
use App\Models\User;

class AuthenticatedSessionController extends Controller
{
    /**
     * Display the login view.
     */
    public function create(): Response
    {
        return Inertia::render('Auth/Login', [
            'canResetPassword' => Route::has('password.request'),
            'status' => session('status'),
            'blocked' => session('blocked', false),
            'email' => session('email'), 
        ]);
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(Request $request)
    {
        $request->validate([
            'username' => 'required',
            'password' => 'required',
        ]);
    
        $user = User::where('username', $request->username)->first();
    
        if (! $user || ! Hash::check($request->password, $user->password)) {
            return back()->withErrors([
                'username' => 'The provided credentials do not match our records.',
            ]);
        }
    
        // If not verified, don't log in, just send back email
        if (! $user->hasVerifiedEmail()) {
            return Inertia::render('Auth/Login', [
                'canResetPassword' => Route::has('password.request'),
                'emailVerified' => false,
                'email' => $user->email, //  Include email
            ]);
        }
        
        if ($user->block == 1) {
            Auth::logout(); // ensure they are logged out
        
            return redirect()->route('login')->with([
                'blocked' => true,
                'email' => $user->email,
            ]);
        }
        
        
    
        // Verified → proceed with login
        Auth::login($user, $request->filled('remember'));
        $request->session()->regenerate();
    
        return redirect()->intended(route('dashboard'));
    }
    

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect('/');
    }

    
}
