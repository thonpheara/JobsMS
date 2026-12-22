<?php

namespace App\Services;

use Composer\CaBundle\CaBundle;
use Illuminate\Support\Facades\Http;

class GoogleIdTokenVerifier
{
    /**
     * Verify a Google ID token from Android/mobile clients against Google's tokeninfo endpoint.
     *
     * @return array{sub: string, email: string, name: string}|null
     */
    public function verify(string $idToken): ?array
    {
        $expectedClientId = trim((string) config('services.google.client_id'));
        if ($idToken === '' || $expectedClientId === '') {
            return null;
        }

        $options = [];
        if (class_exists(CaBundle::class)) {
            $caPath = CaBundle::getSystemCaRootBundlePath();
            if (is_string($caPath) && $caPath !== '' && file_exists($caPath)) {
                $options['verify'] = $caPath;
            }
        }

        $response = Http::withOptions($options)
            ->timeout(10)
            ->acceptJson()
            ->get('https://oauth2.googleapis.com/tokeninfo', [
                'id_token' => $idToken,
            ]);

        if (! $response->successful()) {
            return null;
        }

        $payload = $response->json();
        if (! is_array($payload)) {
            return null;
        }

        $aud = (string) ($payload['aud'] ?? '');
        $iss = (string) ($payload['iss'] ?? '');
        $sub = trim((string) ($payload['sub'] ?? ''));
        $email = strtolower(trim((string) ($payload['email'] ?? '')));
        $emailVerified = filter_var($payload['email_verified'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $exp = (int) ($payload['exp'] ?? 0);

        $validIssuers = ['accounts.google.com', 'https://accounts.google.com'];

        if ($aud !== $expectedClientId
            || ! in_array($iss, $validIssuers, true)
            || ! $emailVerified
            || $sub === ''
            || $email === ''
            || $exp <= time()
        ) {
            return null;
        }

        $name = trim((string) ($payload['name'] ?? ''));
        if ($name === '') {
            $name = strstr($email, '@', true) ?: $email;
        }

        return [
            'sub' => $sub,
            'email' => $email,
            'name' => $name,
        ];
    }
}
