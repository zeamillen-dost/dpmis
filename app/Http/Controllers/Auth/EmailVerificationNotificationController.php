<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use App\Mail\VerifyEmailCustom;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Redirect;
class EmailVerificationNotificationController extends Controller
{
    /**
     * Send a new email verification notification.
     */
    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->hasVerifiedEmail()) {
            return redirect()->intended(route('dashboard', absolute: false));
        }

        // Generate signed URL
        $verificationUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(60),
            ['id' => $user->id, 'hash' => sha1($user->email)]
        );

        // Send custom email
        Mail::to($user->email)->send(new VerifyEmailCustom($user, $verificationUrl));

        return back()->with('status', 'verification-link-sent');
    }

    public function resendLink(Request $request)
    {
        $data = $request->validate([
            'email' => 'required|email|exists:users,email',
        ]);
    
        $user = \App\Models\User::where('email', $data['email'])->first();
    
        if ($user->hasVerifiedEmail()) {
            return Redirect::back()->with('status', 'Email is already verified.');
        }
    
        $verificationUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(60),
            ['id' => $user->id, 'hash' => sha1($user->email)]
        );
    
        Mail::to($user->email)->send(new VerifyEmailCustom($user, $verificationUrl));
    
        return Redirect::back()->with('status', '');
    }
    
}
