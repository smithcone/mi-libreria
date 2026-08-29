<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

class HandleAppearance
{
    public function handle(
        Request $request,
        Closure $next
    ): Response {

        $allowedAppearances = [
            'light',
            'dark',
            'system',
        ];

        $allowedPalettes = [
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
        ];

        $user = $request->user();

        /*
        |--------------------------------------------------------------------------
        | Usuario autenticado
        |--------------------------------------------------------------------------
        |
        | Sus preferencias vienen de MySQL.
        |
        */

        if ($user) {

            $preferences =
                $user->theme_preferences ?? [];

            $appearance =
                $preferences['appearance']
                ?? 'system';

            $palette =
                $preferences['palette']
                ?? 'library';

            $customPrimary =
                $preferences['customPrimary']
                ?? '#2563eb';

            $customSecondary =
                $preferences['customSecondary']
                ?? '#ec4899';

            $themeSource = 'profile';

        } else {

            /*
            |--------------------------------------------------------------------------
            | Visitante
            |--------------------------------------------------------------------------
            |
            | Utilizamos cookies/localStorage.
            |
            */

            $appearance =
                $request->cookie('appearance')
                ?? 'system';

            $palette =
                $request->cookie('palette')
                ?? 'library';

            $customPrimary =
                $request->cookie('customPrimary')
                ?? '#2563eb';

            $customSecondary =
                $request->cookie('customSecondary')
                ?? '#ec4899';

            $themeSource = 'guest';
        }

        /*
        |--------------------------------------------------------------------------
        | Seguridad / saneamiento
        |--------------------------------------------------------------------------
        */

        if (
            !in_array(
                $appearance,
                $allowedAppearances,
                true
            )
        ) {
            $appearance = 'system';
        }

        if (
            !in_array(
                $palette,
                $allowedPalettes,
                true
            )
        ) {
            $palette = 'library';
        }

        if (
            !preg_match(
                '/^#[0-9A-Fa-f]{6}$/',
                $customPrimary
            )
        ) {
            $customPrimary = '#2563eb';
        }

        if (
            !preg_match(
                '/^#[0-9A-Fa-f]{6}$/',
                $customSecondary
            )
        ) {
            $customSecondary = '#ec4899';
        }

        View::share([
            'appearance' => $appearance,
            'palette' => $palette,
            'customPrimary' => $customPrimary,
            'customSecondary' => $customSecondary,
            'themeSource' => $themeSource,
        ]);

        return $next($request);
    }
}