<?php
// app/Http/Controllers/Proponents/CouncilAuthController.php
namespace App\Http\Controllers\Proponents;

use App\Http\Controllers\Controller;
use App\Providers\APITokenService;
use Illuminate\Http\Request;

class CouncilAuthController extends Controller
{
    public function __construct(private APITokenService $tokens) {}

    public function token(string $codeOrId, Request $request)
    {
        // Try resolve numeric ID → code
        $map = [
            '4390' => 'NRCP',
            '4389' => 'PCAARRD',
            '4388' => 'PCIEERD',
            '4387' => 'PCHRD',
            '4471' => 'TAPI',
        ];

        $code = $map[$codeOrId] ?? $codeOrId;

        abort_unless(in_array($code, ['NRCP','PCAARRD','PCIEERD','PCHRD']), 404);

        $api = $this->tokens->getEntryByCode($code);
        if (!$api) {
            return response()->json(['ok' => false, 'message' => 'Unknown or disabled council'], 422);
        }

        $token = $this->tokens->getAccessToken($api);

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
