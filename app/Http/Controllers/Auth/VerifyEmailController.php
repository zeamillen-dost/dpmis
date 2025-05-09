<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\URL;
use App\Models\User;
use Inertia\Inertia;

class VerifyEmailController extends Controller
{
    public function __invoke(Request $request, $id, $hash)
    {
        if (! $request->hasValidSignature()) {
            abort(403, 'Invalid or expired verification link.');
        }
    
        $user = User::findOrFail($id);
    
        if (! hash_equals((string) $hash, sha1($user->email))) {
            abort(403, 'Invalid verification link.');
        }
    
        if (! $user->hasVerifiedEmail()) {
            $user->markEmailAsVerified();
            event(new Verified($user));
        }
    
        // Custom block check
        if ($user->block == 1) {
            Auth::logout();
        
            return redirect()->route('login')->with([
                'blocked' => true,
                'email' => $user->email,
            ]);
        }
        
    
        return redirect()->route('login')->with('status', 'Email verified successfully. You may now log in.');
    }
    
    
}
