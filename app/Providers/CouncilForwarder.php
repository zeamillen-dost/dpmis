<?php

// app/Services/CouncilForwarder.php
namespace App\Providers;

use App\Models\CouncilApi;
use GuzzleHttp\Client;

class CouncilForwarder
{
    public function __construct(
        private Client $http,
        private APITokenService $tokens
    ) {}

    public function forwardProposal(string $code, array $payload, ?callable $payloadMutator = null): array
    {
        $api = $this->tokens->getEntryByCode($code);
        if (!$api) {
            throw new \InvalidArgumentException("Unknown or disabled council: {$code}");
        }

        $token = $this->tokens->getAccessToken($api);
        $base = rtrim($api->uri, '/');

        // choose endpoint: projects vs programs?
        $endpoint = ltrim($api->endpoint_projects ?? '/v1/proposals', '/');

        // Allow per-council tweaks to the payload if needed
        if ($payloadMutator) {
            $payload = $payloadMutator($payload, $api);
        }

        $resp = $this->http->post("{$base}/{$endpoint}", [
            'timeout' => 30,
            'verify'  => config('services.councils.ssl_verify', true),
            'headers' => [
                'Accept'        => 'application/json',
                'Authorization' => "Bearer {$token}",
            ],
            'json' => $payload, // JSON body
        ]);

        return json_decode((string) $resp->getBody(), true) ?: [];
    }
}
