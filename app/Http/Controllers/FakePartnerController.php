<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\PartnerInbox;

class FakePartnerController extends Controller
{
    public function token(Request $req) {
        return response()->json([
            'access_token' => 'local-test-token',
            'token_type'   => 'Bearer',
            'expires_in'   => 3600,
        ], 200);
    }

    public function programs(Request $req) { return $this->storeAndOk('PROGRAMS', $req); }
    public function projects(Request $req) { return $this->storeAndOk('PROJECTS', $req); }
    public function files(Request $req)    { return $this->storeAndOk('FILES',    $req); }
    public function lib(Request $req, string $proposalCode) {
        return $this->storeAndOk('LIB:'.$proposalCode, $req);
    }

    private function storeAndOk(string $endpoint, Request $req) {
        PartnerInbox::create([
            'endpoint'      => $endpoint,
            'auth_header'   => $req->header('Authorization'),
            'submission_id' => (int)($req->input('submission_id') ?? 0),
            'payload'       => $req->all(),
        ]);
        return response()->json(['ok'=>true,'endpoint'=>$endpoint], 200);
    }
}
