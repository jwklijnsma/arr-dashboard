<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $langs = array_keys(config('arr.languages'));
        $lang = $request->session()->get('locale')
            ?? $request->getPreferredLanguage($langs)
            ?? config('app.locale');
        if (in_array($lang, $langs, true)) {
            app()->setLocale($lang);
        }

        return $next($request);
    }
}
