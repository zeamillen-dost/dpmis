<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\URL;
use App\Models\User;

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
    
        if ($user->hasVerifiedEmail()) {
            return redirect()->route('login');
        }
    
        $user->markEmailAsVerified();
    
        event(new Verified($user));
    
        return redirect()->route('login');
    }
    
}
