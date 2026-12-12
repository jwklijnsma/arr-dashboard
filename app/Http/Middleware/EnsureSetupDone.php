<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Services\Oidc;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** No users yet and no single sign-on: everything goes to /setup to make the first account. */
class EnsureSetupDone
{
    public function handle(Request $request, Closure $next): Response
    {
        $open = ['setup', 'setup.store', 'lang'];
        if (! in_array($request->route()?->getName(), $open, true) && self::needed()) {
            return redirect()->route('setup');
        }

        return $next($request);
    }

    public static function needed(): bool
    {
        return ! app(Oidc::class)->enabled() && ! User::query()->exists();
    }
}
