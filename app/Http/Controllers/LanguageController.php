<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;

class LanguageController extends Controller
{
    /**
     * Switches the site language for this session. Only en and de are accepted.
     */
    public function switch($locale): RedirectResponse
    {
        if (in_array($locale, ['en', 'de'])) {
            session()->put('locale', $locale);
        }
        return redirect()->back();
    }
}
