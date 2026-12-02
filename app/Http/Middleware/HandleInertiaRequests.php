<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),

            'auth.user' => fn() => $request->user() ? [
                'id'         => $request->user()->id,
                'first_name' => $request->user()->first_name,
                'last_name'  => $request->user()->last_name,
                'nomina'     => $request->user()->employee?->nomina,
                'role'       => $request->user()->role
                    ? [
                        'id'   => $request->user()->role->id,
                        'name' => $request->user()->role->name,
                    ]
                    : null,
            ] : null,

            // ── Notificaciones compartidas con todos los componentes ──
            'notifications' => fn() => $request->user() ? [
                'unread' => $request->user()->notifications()
                    ->whereNull('read_at')
                    ->latest()
                    ->take(10)
                    ->get(),
                'count' => $request->user()->notifications()
                    ->whereNull('read_at')
                    ->count(),
            ] : ['unread' => [], 'count' => 0],


            'flash' => [
                'success' => fn() => $request->session()->get('success'),
                'code_verified' => fn() => $request->session()->get('code_verified'),
                'recovery_email' => fn() => $request->session()->get('recovery_email'),
            ],
        ];
    }
}
