<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ThemePreferenceController extends Controller
{
    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'appearance' => [
                'required',
                Rule::in([
                    'light',
                    'dark',
                    'system',
                ]),
            ],

            'palette' => [
                'required',
                Rule::in([
                    'library',
                    'ocean',
                    'rose',
                    'lavender',
                    'forest',
                    'parchment',
                    'neutral',
                    'burgundy',
                    'turquoise',
                    'custom',
                ]),
            ],

            'customPrimary' => [
                'required',
                'regex:/^#[0-9A-Fa-f]{6}$/',
            ],

            'customSecondary' => [
                'required',
                'regex:/^#[0-9A-Fa-f]{6}$/',
            ],
        ]);

        $user = $request->user();

        if (!$user) {
            abort(401);
        }

        $user->theme_preferences = $validated;
        $user->save();

        return back();
    }
}