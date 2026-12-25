<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreRoleRequest;
use App\Http\Requests\UpdateRoleRequest;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class RoleController extends Controller
{
    /**
     * Display a listing of roles and users for RBAC management.
     */
    public function index(Request $request): Response
    {
        $search = trim((string) $request->string('search'));
        $tab = $request->string('tab')->toString() === 'users' ? 'users' : 'roles';

        $roles = Role::query()
            ->withCount('users')
            ->when($tab === 'roles' && $search !== '', function ($query) use ($search): void {
                $query->where(function ($subQuery) use ($search): void {
                    $subQuery->where('name', 'like', "%{$search}%")
                        ->orWhere('display_name', 'like', "%{$search}%");
                });
            })
            ->orderBy('id')
            ->paginate(10, ['*'], 'roles_page')
            ->withQueryString();

        $users = User::query()
            ->with('role:id,name,display_name')
            ->when($tab === 'users' && $search !== '', function ($query) use ($search): void {
                $query->where(function ($subQuery) use ($search): void {
                    $subQuery->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('phone_number', 'like', "%{$search}%");
                });
            })
            ->orderBy('id')
            ->paginate(10, ['*'], 'users_page')
            ->withQueryString();

        return Inertia::render('Settings/RBAC/Index', [
            'roles' => $roles,
            'users' => $users,
            'filters' => [
                'search' => $search,
                'tab' => $tab,
            ],
            'availablePermissions' => Role::AVAILABLE_PERMISSIONS,
        ]);
    }

    /**
     * Show the form for creating a new role.
     */
    public function create(): Response
    {
        return Inertia::render('Settings/RBAC/Form', [
            'mode' => 'role',
            'role' => null,
            'availablePermissions' => Role::AVAILABLE_PERMISSIONS,
        ]);
    }

    /**
     * Store a newly created role in storage.
     */
    public function store(StoreRoleRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['permissions'] = $this->normalizePermissions($data['permissions']);

        Role::create($data);

        return redirect()
            ->route('settings.roles')
            ->with('success', 'Role berhasil ditambahkan.');
    }

    /**
     * Show the form for editing the specified role.
     */
    public function edit(Role $role): Response
    {
        return Inertia::render('Settings/RBAC/Form', [
            'mode' => 'role',
            'role' => $role,
            'availablePermissions' => Role::AVAILABLE_PERMISSIONS,
        ]);
    }

    /**
     * Update the specified role in storage.
     */
    public function update(UpdateRoleRequest $request, Role $role): RedirectResponse
    {
        $data = $request->validated();
        $data['permissions'] = $this->normalizePermissions($data['permissions']);

        $role->update($data);

        return redirect()
            ->route('settings.roles')
            ->with('success', 'Role berhasil diperbarui.');
    }

    /**
     * Remove the specified role from storage.
     */
    public function destroy(Role $role): RedirectResponse
    {
        if ($role->users()->exists()) {
            return back()->with('error', 'Role masih digunakan oleh user dan tidak dapat dihapus.');
        }

        $role->delete();

        return redirect()
            ->route('settings.roles')
            ->with('success', 'Role berhasil dihapus.');
    }

    /**
     * Collapse wildcard permissions to ['*'] and deduplicate individual keys.
     *
     * @param  array<int, string>  $permissions
     * @return list<string>
     */
    private function normalizePermissions(array $permissions): array
    {
        if (in_array('*', $permissions, true)) {
            return ['*'];
        }

        return array_values(array_unique($permissions));
    }
}
