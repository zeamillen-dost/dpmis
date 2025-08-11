<?php
// app/Http/Controllers/Proponents/CouncilAuthController.php
namespace App\Http\Controllers\Proponents;

use App\Http\Controllers\Controller;
use App\Providers\APITokenService;
use Illuminate\Http\Request;

class CouncilAuthController extends Controller
{
    public function __construct(private APITokenService $tokens) {}

    public function token(string $code, Request $request)
    {
        // Validate your known codes
        abort_unless(in_array($code, ['NRCP','PCAARRD','PCIEERD','PCHRD']), 404);

        $api = $this->tokens->getEntryByCode($code);
        if (!$api) {
            return response()->json(['ok' => false, 'message' => 'Unknown or disabled council'], 422);
        }

        // Get (and cache) the access token
        $token = $this->tokens->getAccessToken($api);

        // Return minimal info; include endpoints for your sanity-check
        return response()->json([
            'ok' => true,
            'council' => $code,
            'token' => $token,                  
            'base_uri' => $api->uri,
            'endpoints' => [
                'token'     => $api->endpoint_token,
                'projects'  => $api->endpoint_projects,
                'programs'  => $api->endpoint_programs,
                'lib'       => $api->endpoint_lib,
                'files'     => $api->endpoint_file,
                'statuses'  => $api->endpoint_statuses,
            ],
        ]);
    }
}
