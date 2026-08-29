<?php

namespace App\Http\Middleware;

use Illuminate\Foundation\Inspiring;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * Vista raíz de Inertia.
     */
    protected $rootView = 'app';

    /**
     * Versión de assets.
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Datos compartidos con todas las páginas Vue/Inertia.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        [$message, $author] = str(
            Inspiring::quotes()->random()
        )->explode('-');

        $user = $request->user();

        return [
            ...parent::share($request),

            'name' => config('app.name'),

            'quote' => [
                'message' => trim($message),
                'author' => trim($author),
            ],

            /*
            |--------------------------------------------------------------------------
            | Usuario autenticado
            |--------------------------------------------------------------------------
            |
            | theme_preferences se comparte explícitamente para que Vue siempre
            | reciba la configuración guardada del perfil actual.
            |
            */
            'auth' => [
                'user' => $user ? [
                    ...$user->toArray(),

                    'theme_preferences' =>
                        $user->theme_preferences,

                    'roles' => $user->roles
                        ->map(fn ($role) => [
                            'id' => $role->id,
                            'name' => $role->name,
                        ])
                        ->toArray(),

                ] : null,
            ],

            'sidebarOpen' =>
                ! $request->hasCookie('sidebar_state')
                || $request->cookie('sidebar_state') === 'true',

            'flash' => [
                'success' => fn () =>
                    $request->session()->get('success'),

                'error' => fn () =>
                    $request->session()->get('error'),

                'temp_password' => fn () =>
                    $request->session()->get('temp_password'),

                'temp_passwords' => fn () =>
                    $request->session()->get('temp_passwords'),

                'import_results' => fn () =>
                    $request->session()->get('import_results'),

                'user_created' => fn () =>
                    $request->session()->get('user_created'),

                'user_reset' => fn () =>
                    $request->session()->get('user_reset'),
            ],
        ];
    }
}