<?php

namespace App\Http\Middleware;

use App\Modules\Licensing\Services\SimulatorClock;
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
        $user = $request->user();

        return [
            ...parent::share($request),
            'auth' => [
                'user' => $user ? [
                    'name' => $user->name,
                    'email' => $user->email,
                    'position_title' => $user->position?->title,
                    'organization_id' => $user->position?->organization_id,
                    'is_data_hub_admin' => $user->position?->organization?->name === config('data_hub.walidata_organization'),
                    'is_petugas' => $user->position_id !== null,
                    'is_bapenda' => $user->position?->organization?->name === config('tax.collecting_organization'),
                    'is_vendor' => $user->vendor !== null,
                ] : null,
            ],
            'notifications' => fn (): array => [
                'unread_count' => $user?->unreadNotifications()->count() ?? 0,
                'latest' => $user
                    ? $user->notifications()
                        ->latest()
                        ->limit(10)
                        ->get()
                        ->map(static fn ($notification): array => [
                            'id' => $notification->id,
                            'data' => $notification->data,
                            'read_at' => $notification->read_at?->toIso8601String(),
                            'created_at' => $notification->created_at?->diffForHumans(),
                        ])
                        ->all()
                    : [],
            ],
            'simulationDate' => fn (): array => app(SimulatorClock::class)->payload(),
            'flash' => [
                'success' => $request->session()->get('success'),
                'error' => $request->session()->get('error'),
            ],
        ];
    }
}
