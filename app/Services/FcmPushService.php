<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class FcmPushService
{
    public function sendToUser(?User $user, string $title, string $body, array $data = []): bool
    {
        if (! $user || empty($user->fcm_token)) {
            return false;
        }

        $creds = $this->loadCredentials();
        if (! $creds) {
            return false;
        }

        $accessToken = $this->getAccessToken($creds);
        if (! $accessToken) {
            return false;
        }

        $projectId = $creds['project_id'];
        $url = "https://fcm.googleapis.com/v1/projects/{$projectId}/messages:send";

        $stringData = [];
        foreach ($data as $k => $v) {
            $stringData[(string) $k] = (string) $v;
        }

        try {
            $response = Http::withToken($accessToken)
                ->timeout(8)
                ->post($url, [
                    'message' => [
                        'token' => $user->fcm_token,
                        'notification' => [
                            'title' => $title,
                            'body' => $body,
                        ],
                        'android' => [
                            'priority' => 'HIGH',
                            'notification' => [
                                'channel_id' => 'monsi_approvals',
                                'sound' => 'default',
                            ],
                        ],
                        'data' => $stringData,
                    ],
                ]);

            if ($response->successful()) {
                return true;
            }

            // Clear stale/unregistered device token automatically
            $errBody = $response->body();
            if ($response->status() === 404 || str_contains($errBody, 'UNREGISTERED')) {
                $user->update(['fcm_token' => null]);
            }

            Log::warning('FCM push failed', [
                'user_id' => $user->id,
                'status' => $response->status(),
                'body' => $errBody,
            ]);

            return false;
        } catch (Throwable $e) {
            Log::warning('FCM push exception', ['user_id' => $user->id, 'error' => $e->getMessage()]);

            return false;
        }
    }

    private function loadCredentials(): ?array
    {
        $path = (string) config('monitoring.fcm.credentials_path', storage_path('app/firebase-service-account.json'));
        if ($path === '' || ! is_file($path) || ! is_readable($path)) {
            return null;
        }

        $decoded = json_decode((string) file_get_contents($path), true);
        if (! is_array($decoded) || empty($decoded['project_id']) || empty($decoded['client_email']) || empty($decoded['private_key'])) {
            return null;
        }

        return $decoded;
    }

    private function getAccessToken(array $creds): ?string
    {
        $cacheKey = 'fcm_oauth_token_'.md5((string) $creds['client_email']);

        return Cache::remember($cacheKey, now()->addMinutes(50), function () use ($creds) {
            $now = time();
            $header = $this->base64UrlEncode(json_encode(['alg' => 'RS256', 'typ' => 'JWT']));
            $claim = $this->base64UrlEncode(json_encode([
                'iss' => $creds['client_email'],
                'scope' => 'https://www.googleapis.com/auth/firebase.messaging',
                'aud' => 'https://oauth2.googleapis.com/token',
                'iat' => $now,
                'exp' => $now + 3600,
            ]));

            $signingInput = "{$header}.{$claim}";
            $signature = '';
            $ok = openssl_sign($signingInput, $signature, $creds['private_key'], OPENSSL_ALGO_SHA256);
            if (! $ok) {
                Log::warning('FCM JWT openssl_sign failed');

                return null;
            }

            $jwt = $signingInput.'.'.$this->base64UrlEncode($signature);

            try {
                $res = Http::asForm()
                    ->timeout(8)
                    ->post('https://oauth2.googleapis.com/token', [
                        'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                        'assertion' => $jwt,
                    ]);

                if (! $res->successful()) {
                    Log::warning('FCM OAuth token exchange failed', ['status' => $res->status(), 'body' => $res->body()]);

                    return null;
                }

                return $res->json('access_token');
            } catch (Throwable $e) {
                Log::warning('FCM OAuth token exception', ['error' => $e->getMessage()]);

                return null;
            }
        });
    }

    private function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }
}
