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
    public function store(Request $request): RedirectResponse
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

        // If not verified
        if (! $user->hasVerifiedEmail()) {
            return Inertia::render('Auth/Login', [
                'canResetPassword' => Route::has('password.request'),
                'emailVerified' => false,
                'email' => $user->email,
            ]);
        }

        // If blocked
        if ($user->block == 1) {
            Auth::logout();

            return redirect()->route('login')->with([
                'blocked' => true,
                'email' => $user->email,
            ]);
        }

        // ✅ Verified & allowed — log in properly
        Auth::login($user, $request->boolean('remember'));

        // Regenerate both session ID and CSRF token for safety
        $request->session()->regenerate();
        $request->session()->regenerateToken();

        return redirect()->intended(route('dashboard'));
    }

    /**
     * Log out the user and invalidate the session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/')
            ->withCookie(cookie()->forget('XSRF-TOKEN'))
            ->withCookie(cookie()->forget('laravel_session'));
    }


}
