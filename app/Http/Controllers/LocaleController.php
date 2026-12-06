<?php

namespace App\Http\Controllers;

use App\Http\Middleware\SetLocale;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;

class LocaleController extends Controller
{
    /** Quick switch (used by the ID | EN buttons on every page). */
    public function switch(Request $request, string $locale)
    {
        abort_unless(in_array($locale, SetLocale::SUPPORTED, true), 404);

        $this->remember($request, $locale);

        return redirect()->back(fallback: route('login'));
    }

    /** Language page inside the workspace (saved on the user's account). */
    public function edit()
    {
        return view('preferences.edit');
    }

    public function update(Request $request)
    {
        $data = $request->validate(['locale' => ['required', 'in:' . implode(',', SetLocale::SUPPORTED)]]);

        $this->remember($request, $data['locale']);

        return redirect()->route('preferences.edit')->with('success', __('Language preference saved.'));
    }

    private function remember(Request $request, string $locale): void
    {
        $request->session()->put('locale', $locale);
        Cookie::queue(cookie('locale', $locale, 60 * 24 * 365));

        if ($user = $request->user()) {
            $user->forceFill(['locale' => $locale])->save();
        }
    }
}
