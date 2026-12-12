<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Oidc;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Throwable;

class OidcController extends Controller
{
    public function redirect(Request $request, Oidc $oidc): RedirectResponse
    {
        abort_unless($oidc->enabled(), 404);
        try {
            $auth = $oidc->authorizationUrl();
        } catch (Throwable $e) {
            report($e);

            return redirect()->route('login')->withErrors(['oidc' => __('ui.auth.sso_down')]);
        }
        $request->session()->put('oidc', ['state' => $auth['state'], 'verifier' => $auth['verifier']]);

        return redirect()->away($auth['url']);
    }

    public function callback(Request $request, Oidc $oidc): RedirectResponse
    {
        abort_unless($oidc->enabled(), 404);
        $saved = $request->session()->pull('oidc');
        if (! $saved || ! hash_equals($saved['state'], (string) $request->query('state')) || ! $request->query('code')) {
            return redirect()->route('login')->withErrors(['oidc' => __('ui.auth.sso_failed')]);
        }
        try {
            $claims = $oidc->claims((string) $request->query('code'), $saved['verifier']);
        } catch (Throwable $e) {
            report($e);

            return redirect()->route('login')->withErrors(['oidc' => __('ui.auth.sso_failed')]);
        }
        if (! $oidc->allowed($claims)) {
            return redirect()->route('login')->withErrors(['oidc' => __('ui.auth.sso_denied')]);
        }

        $username = (string) ($claims['preferred_username'] ?? $claims['email'] ?? $claims['sub']);
        $user = User::where('oidc_sub', $claims['sub'])->first()
            ?? User::where('username', $username)->whereNull('oidc_sub')->first()
            ?? new User(['username' => User::where('username', $username)->exists() ? $username.'-'.substr(md5($claims['sub']), 0, 6) : $username]);
        $user->fill([
            'name' => (string) ($claims['name'] ?? $username),
            'email' => $claims['email'] ?? null,
            'oidc_sub' => $claims['sub'],
            'last_login_at' => now(),
        ])->save();

        Auth::login($user, true);
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }
}
