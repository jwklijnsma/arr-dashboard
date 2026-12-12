<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class LanguageController extends Controller
{
    public function __invoke(Request $request, string $lang): RedirectResponse
    {
        abort_unless(array_key_exists($lang, config('arr.languages')), 404);
        $request->session()->put('locale', $lang);

        return back();
    }
}
