<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class LocaleController extends Controller
{
    public function switch(Request $request, string $locale): RedirectResponse
    {
        abort_unless(in_array($locale, ['mr', 'hi', 'en'], true), 404);
        $request->session()->put('locale', $locale);

        // Never follow an off-site Referer (open-redirect protection).
        $previous = url()->previous();
        $host = parse_url($previous, PHP_URL_HOST);
        if (is_string($host) && strcasecmp($host, $request->getHost()) === 0) {
            return redirect()->to($previous);
        }

        return redirect()->route('home');
    }
}
