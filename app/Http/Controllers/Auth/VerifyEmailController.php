<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\URL;
use App\Models\User;
use Illuminate\Support\Arr;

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

        // ✅ Always update params after verification
        $params = json_decode($user->params, true) ?? [];
        $params['activate'] = 0;
        $user->params = json_encode($params, JSON_UNESCAPED_SLASHES);
        $user->save();

        \Log::info('[VERIFY] Params updated:', ['user_id' => $user->id, 'params' => $params]);



        

        // ✅ Always logout to prevent auto-login
        Auth::logout();

        // ✅ Redirect to login with flash data
        return redirect()->route('login')->with([
            'blocked' => $user->block == 1,
            'email'   => $user->email,
            
        ]);
    }
}
