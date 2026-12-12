<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class OidcTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config([
            'arr.oidc.issuer' => 'https://auth.test/application/o/arr-dashboard/',
            'arr.oidc.client_id' => 'arr-dashboard',
            'arr.oidc.client_secret' => 's3cret',
            'arr.oidc.public_url' => 'https://arr.test',
            'arr.oidc.allowed_groups' => 'admins',
        ]);
        Http::fake([
            'auth.test/application/o/arr-dashboard/.well-known/openid-configuration' => Http::response([
                'authorization_endpoint' => 'https://auth.test/authorize',
                'token_endpoint' => 'https://auth.test/token',
                'userinfo_endpoint' => 'https://auth.test/userinfo',
            ]),
            'auth.test/token' => Http::response(['access_token' => 'at', 'token_type' => 'Bearer']),
            'auth.test/userinfo' => Http::sequence()
                ->push(['sub' => 'abc', 'preferred_username' => 'jan', 'name' => 'Jan', 'groups' => ['admins']])
                ->push(['sub' => 'def', 'preferred_username' => 'piet', 'groups' => ['users']]),
        ]);
    }

    public function test_sso_skips_setup_and_logs_in_allowed_users(): void
    {
        $this->get('/')->assertRedirect('/login');
        $this->get('/login')->assertSee(route('oidc.redirect'));

        $res = $this->get('/auth/login');
        $res->assertRedirect();
        $this->assertStringStartsWith('https://auth.test/authorize?', $res->headers->get('Location'));
        parse_str(parse_url($res->headers->get('Location'), PHP_URL_QUERY), $q);
        $this->assertSame('https://arr.test/auth/callback', $q['redirect_uri']);
        $this->assertSame('S256', $q['code_challenge_method']);

        $this->get('/auth/callback?code=c0de&state='.$q['state'])->assertRedirect('/');
        $this->assertAuthenticated();
        $this->assertSame('abc', User::first()->oidc_sub);
    }

    public function test_wrong_state_and_wrong_group_are_refused(): void
    {
        $this->get('/auth/login');
        $this->get('/auth/callback?code=c0de&state=nope')->assertRedirect('/login');
        $this->assertGuest();

        // First user info answer (admins) is used up by a valid login, the second (users) is refused.
        $q = $this->stateFromLogin();
        $this->get('/auth/callback?code=c0de&state='.$q)->assertRedirect('/');
        auth()->logout();
        $q = $this->stateFromLogin();
        $this->get('/auth/callback?code=c0de&state='.$q)->assertRedirect('/login')->assertSessionHasErrors('oidc');
        $this->assertGuest();
    }

    private function stateFromLogin(): string
    {
        parse_str(parse_url($this->get('/auth/login')->headers->get('Location'), PHP_URL_QUERY), $q);

        return $q['state'];
    }
}
