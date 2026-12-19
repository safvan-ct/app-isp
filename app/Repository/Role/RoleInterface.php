<?php
namespace App\Repository\Role;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Spatie\Permission\Models\Role;

interface RoleInterface
{
    public function dataTable(): Builder;
    public function store(array $data): Role;
    public function update(array $data, Role $role): bool;
    public function destroy(Role $role): bool;

    /** Roles a staff member can have: everything except Owner, Developer and Customer. */
    public function getStaffRoles(): Collection;
}
