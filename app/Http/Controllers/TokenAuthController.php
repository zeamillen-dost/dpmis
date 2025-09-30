<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

class TokenAuthController extends Controller
{
    public function login(Request $request)
    {
        // Accept your non-RFC identifier like "dpmisv2@2025"
        $data = $request->validate([
            'email'    => ['required','string'],
            'password' => ['required'],
        ]);

        $serviceEmail = config('services.council_api.email');

        if (strcasecmp($data['email'], $serviceEmail) !== 0) {
            return response()->json(['message' => 'Unauthorized email'], 403);
        }

        $user = User::where('email', $serviceEmail)->first();

        // If you need to debug, temporarily log what's happening (DON'T log real passwords)
        if (!$user) {
            Log::warning('Service user not found', ['email' => $serviceEmail]);
            return response()->json(['message' => 'Invalid credentials'], 401);
        }

        if (!Hash::check($data['password'], $user->password)) {
            Log::warning('Password mismatch for service user', ['email' => $serviceEmail]);
            return response()->json(['message' => 'Invalid credentials'], 401);
        }

        $token = $user->createToken('council-api', ['dpmis:read','dpmis:write'])->plainTextToken;

        return response()->json([
            'token_type'   => 'Bearer',
            'access_token' => $token,
        ]);
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()?->delete();
        return response()->json(['message' => 'Logged out']);
    }
}
 