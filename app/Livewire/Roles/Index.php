<?php

declare(strict_types=1);

namespace App\Livewire\Roles;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app', ['title' => 'Rôles et permissions', 'header' => 'Rôles et permissions'])]
final class Index extends Component
{
    private const string PROTECTED_ROLE = 'Super Admin';

    public function mount(): void
    {
        $this->authorize('roles.manage');
    }

    public function togglePermission(string $roleId, string $permissionName): void
    {
        $this->authorize('roles.manage');

        $role = Role::query()->findOrFail($roleId);

        if ($role->name === self::PROTECTED_ROLE) {
            return;
        }

        if ($role->hasPermissionTo($permissionName)) {
            $role->revokePermissionTo($permissionName);
        } else {
            $role->givePermissionTo($permissionName);
        }
    }

    /**
     * @return Collection<int, Role>
     */
    public function getRolesProperty(): Collection
    {
        return Role::query()->with('permissions')->orderBy('name')->get();
    }

    /**
     * @return Collection<int, Permission>
     */
    public function getPermissionsProperty(): Collection
    {
        return Permission::query()->orderBy('name')->get();
    }

    public function render(): View
    {
        return view('livewire.roles.index');
    }
}
