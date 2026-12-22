<?php

namespace App\Http\Middleware;

use App\Models\PocketMoneyTopup;
use App\Models\PondokProfile;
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
            'name' => config('app.name'),
            // Identitas pondok (nama, logo) untuk sidebar, portal, dan login.
            'pondok' => fn () => PondokProfile::current()->brand(),
            'auth' => [
                'user' => $request->user(),
                'role' => $request->user()?->role->value,
                'isAdmin' => (bool) $request->user()?->isAdmin(),
            ],
            // Jumlah top up uang saku yang menunggu konfirmasi (badge admin).
            'pendingTopups' => fn () => $request->user()?->isAdmin()
                ? PocketMoneyTopup::query()->pending()->count()
                : 0,
            // Kabar yang belum dibaca (lonceng di portal wali).
            'unreadNotifications' => fn () => $request->user() && ! $request->user()->isAdmin()
                ? $request->user()->unreadNotifications()->count()
                : 0,
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
        ];
    }
}
