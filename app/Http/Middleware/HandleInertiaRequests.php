<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that is loaded on the first page visit.
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determine the current asset version.
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();
        $roleName = null;
        $roleLabel = null;
        $permissions = [];

        if ($user !== null) {
            $user->loadMissing('role:id,name,display_name,permissions');
            $roleName = strtolower((string) ($user->role?->name ?? 'staff'));
            $roleLabel = $user->role?->display_name ?? ucfirst($roleName);
            $permissions = $user->permissions();
        }

        return [
            ...parent::share($request),
            'auth' => [
                'user' => $user,
                'role' => $roleName,
                'role_label' => $roleLabel,
                'permissions' => $permissions,
            ],
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
            ],
        ];
    }
}
