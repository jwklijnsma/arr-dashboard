<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * OpenID Connect login (authorization code + PKCE) against e.g. Authentik.
 * Configured by ARR_DASHBOARD_OIDC_* (config/arr.php); the user info endpoint gives the claims.
 */
class Oidc
{
    public function enabled(): bool
    {
        return filled(config('arr.oidc.issuer')) && filled(config('arr.oidc.client_id'))
            && filled(config('arr.oidc.client_secret'));
    }

    /** @return array<string, mixed> */
    public function discovery(): array
    {
        $issuer = rtrim((string) config('arr.oidc.issuer'), '/');

        return Cache::remember('oidc:discovery:'.md5($issuer), 3600, function () use ($issuer) {
            $res = Http::timeout(10)->acceptJson()->get($issuer.'/.well-known/openid-configuration');
            if ($res->failed() || ! $res->json('authorization_endpoint')) {
                throw new RuntimeException('OIDC discovery failed: HTTP '.$res->status());
            }

            return $res->json();
        });
    }

    public function redirectUri(): string
    {
        $base = config('arr.oidc.public_url') ?: url('/');

        return rtrim((string) $base, '/').'/auth/callback';
    }

    /** @return array{url: string, state: string, verifier: string} */
    public function authorizationUrl(): array
    {
        $state = Str::random(40);
        $verifier = Str::random(64);
        $challenge = rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '=');
        $url = $this->discovery()['authorization_endpoint'].'?'.http_build_query([
            'response_type' => 'code',
            'client_id' => config('arr.oidc.client_id'),
            'redirect_uri' => $this->redirectUri(),
            'scope' => config('arr.oidc.scopes'),
            'state' => $state,
            'code_challenge' => $challenge,
            'code_challenge_method' => 'S256',
        ]);

        return compact('url', 'state', 'verifier');
    }

    /**
     * Code for tokens, tokens for the user's claims.
     *
     * @return array<string, mixed>
     */
    public function claims(string $code, string $verifier): array
    {
        $d = $this->discovery();
        $token = Http::asForm()->timeout(10)->acceptJson()
            ->withBasicAuth((string) config('arr.oidc.client_id'), (string) config('arr.oidc.client_secret'))
            ->post($d['token_endpoint'], [
                'grant_type' => 'authorization_code',
                'code' => $code,
                'redirect_uri' => $this->redirectUri(),
                'code_verifier' => $verifier,
            ]);
        if ($token->failed() || ! $token->json('access_token')) {
            throw new RuntimeException('OIDC token exchange failed: HTTP '.$token->status());
        }
        $info = Http::withToken($token->json('access_token'))->timeout(10)->acceptJson()->get($d['userinfo_endpoint']);
        if ($info->failed() || ! $info->json('sub')) {
            throw new RuntimeException('OIDC user info failed: HTTP '.$info->status());
        }

        return $info->json();
    }

    /** @param array<string, mixed> $claims */
    public function allowed(array $claims): bool
    {
        $want = array_filter(array_map('trim', explode(',', (string) config('arr.oidc.allowed_groups'))));
        if (! $want) {
            return true;
        }

        return (bool) array_intersect($want, (array) ($claims['groups'] ?? []));
    }
}
