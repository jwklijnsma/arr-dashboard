<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Oidc;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function show(Oidc $oidc): View
    {
        return view('auth.login', ['oidc' => $oidc->enabled(), 'local' => config('arr.local_login')]);
    }

    public function login(Request $request): RedirectResponse
    {
        abort_unless(config('arr.local_login'), 404);
        $data = $request->validate(['username' => 'required|string', 'password' => 'required|string']);
        if (! Auth::attempt($data, $request->boolean('remember'))) {
            return back()->withInput($request->only('username'))->withErrors(['username' => __('ui.auth.failed')]);
        }
        $request->session()->regenerate();
        Auth::user()->forceFill(['last_login_at' => now()])->save();

        return redirect()->intended(route('dashboard'));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    public function setup(): View|RedirectResponse
    {
        if (User::query()->exists()) {
            return redirect()->route('login');
        }

        return view('auth.setup');
    }

    public function storeSetup(Request $request): RedirectResponse
    {
        abort_if(User::query()->exists(), 403);
        $data = $request->validate([
            'username' => 'required|string|max:64|alpha_dash',
            'name' => 'nullable|string|max:120',
            'password' => 'required|string|min:10|confirmed',
        ]);
        $user = User::create(['username' => $data['username'], 'name' => ($data['name'] ?? null) ?: $data['username'],
            'password' => $data['password']]);
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('instances.index')->with('ok', __('ui.setup.done'));
    }
}
