<?php

namespace App\Providers;

use App\Models\API;
use GuzzleHttp\Client;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class APITokenService
{
    public function __construct(private Client $http) {}

    public function getEntryByCode(string $code): ?API
    {
        // Prefer an explicit 'code' column; otherwise fuzzy match by title
        return API::query()
            ->where('enabled', 1)
            ->where(function ($q) use ($code) {
                $q->when(
                    Schema::hasColumn('api_endpoints', 'code'),
                    fn($qq) => $qq->where('code', strtoupper($code)),
                    fn($qq) => $qq->where('title', 'like', "%{$code}%")
                );
            })
            ->first();
    }

    public function getAccessToken(API $api): string
    {
        $cacheKey = "council_token:{$api->api_id}";
        if ($token = Cache::get($cacheKey)) {
            return $token;
        }

        $base = rtrim($api->uri, '/');
        $tokenPath = ltrim($api->endpoint_token, '/'); // e.g. oauth/token OR oauth2/token
        $url = "{$base}/{$tokenPath}";

            // ✅ Detect TAPI (prefer code, fallback by title)
        $isTapi = false;
        if (Schema::hasColumn('api_endpoints', 'code') && !empty($api->code)) {
            $isTapi = strtoupper((string) $api->code) === 'TAPI';
        } else {
            $isTapi = stripos((string) $api->title, 'TAPI') !== false;
        }

        // =========================================================
        // ✅ TAPI FLOW: email/password login (HARDCODED)
        // =========================================================
        if ($isTapi) {
            // Make sure endpoint_token is api/auth/login in DB for TAPI
            // $url is already built from uri + endpoint_token

            $tapiEmail = "co@co.app";
            $tapiPassword = "centralOfficePassword";

            $resp = $this->http->post($url, [
                'timeout' => 20,
                'verify'  => config('services.councils.ssl_verify', true),
                'headers' => [
                    'Accept'       => 'application/json',
                    'Content-Type' => 'application/json',
                ],
                'json' => [
                    'email'    => $tapiEmail,
                    'password' => $tapiPassword,
                ],
            ]);

            $json = json_decode((string) $resp->getBody(), true);

            // token key can vary per API
            $token = $json['access_token']
                ?? $json['token']
                ?? data_get($json, 'data.access_token')
                ?? data_get($json, 'data.token')
                ?? null;

            $ttl = (int) (
                $json['expires_in']
                ?? data_get($json, 'data.expires_in')
                ?? 3600
            );

            if (!$token) {
                throw new \RuntimeException('TAPI login response missing token/access_token.');
            }

            Cache::put($cacheKey, $token, now()->addSeconds(max(60, $ttl - 60)));
            return $token;
        }

        // =========================================================
        // ✅ DEFAULT FLOW: OAuth client_credentials (your original)
        // =========================================================
        $body = [
            'grant_type' => 'client_credentials',
            'client_id' => $api->client_id,
            'client_secret' => $api->client_secret,
        ];

        // Some servers (NRCP’s /oauth2/token) want Basic auth with form grant_type only.
        // We’ll try Basic first; if it fails, we’ll fall back to body credentials.
        $resp = null;
        $json = null;

        // Try Basic Auth flow
        try {
            $resp = $this->http->post($url, [
                'timeout' => 20,
                'verify'  => config('services.councils.ssl_verify', true), // set false in .env for dev if needed
                'form_params' => ['grant_type' => 'client_credentials'],
                'auth' => [$api->client_id, $api->client_secret], // Basic
                'headers' => ['Accept' => 'application/json'],
            ]);
            $json = json_decode((string) $resp->getBody(), true);
        } catch (\Throwable $e) {
            // Fallback: client_id & secret in body (Laravel Passport style /oauth/token)
            $resp = $this->http->post($url, [
                'timeout' => 20,
                'verify'  => config('services.councils.ssl_verify', true),
                'form_params' => $body,
                'headers' => ['Accept' => 'application/json'],
            ]);
            $json = json_decode((string) $resp->getBody(), true);
        }

        $token = $json['access_token'] ?? null;
        $ttl   = (int)($json['expires_in'] ?? 3600);

        if (!$token) {
            throw new \RuntimeException('Token response missing access_token.');
        }

        // Cache token slightly shorter than real TTL to avoid edge expiry
        Cache::put($cacheKey, $token, now()->addSeconds(max(60, $ttl - 60)));

        return $token;
    }
}
