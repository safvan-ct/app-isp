<?php
namespace App\Repository\Role;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Spatie\Permission\Models\Role;

class RoleRepository implements RoleInterface
{
    public function dataTable(): Builder
    {
        // Ids follow RolePermissionSeeder: 1 Developer, 2 Owner, 4 Admin.
        return Role::with('permissions')->select('id', 'name')
            ->when(! auth()->user()->hasRole('Developer'), fn($q) => $q->whereNotIn('id', [1, 2, 4]));
    }

    public function store(array $data): Role
    {
        $role = Role::create(['name' => $data['name']]);
        $role->syncPermissions($data['permissions']);

        return $role;
    }

    public function update(array $data, Role $role): bool
    {
        $updated = $role->update(['name' => $data['name']]);
        $role->syncPermissions($data['permissions']);

        return $updated;
    }

    public function destroy(Role $role): bool
    {
        return (bool) $role->delete();
    }

    public function getStaffRoles(): Collection
    {
        return Role::whereNotIn('name', ['Owner', 'Developer', 'Customer'])->get();
    }
}
