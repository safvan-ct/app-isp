<?php
namespace App\Repository\Permission;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class PermissionRepository implements PermissionInterface
{
    public function dataTable(): Builder
    {
        return Permission::query();
    }

    public function store(array $data): Permission
    {
        $permission = Permission::create($data);
        Role::whereIn('name', ['Owner', 'Developer'])->each(fn($role) => $role->givePermissionTo($permission->name));

        return $permission;
    }

    public function update(array $data, Permission $permission): bool
    {
        return $permission->update($data);
    }

    public function destroy(Permission $permission): bool
    {
        return (bool) $permission->delete();
    }

    public function getGrouped(): Collection
    {
        return Permission::select('id', 'name')->get()
            ->groupBy(fn($permission) => Str::singular(Str::after($permission->name, ' ')))
            ->map(fn($group) => $group->map(fn($permission) => ['id' => $permission->id, 'name' => $permission->name])->values())
            ->sortKeys();
    }
}
