<?php
namespace App\Repository\Permission;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Spatie\Permission\Models\Permission;

interface PermissionInterface
{
    public function dataTable(): Builder;

    /** Create a permission and give it to Owner and Developer. */
    public function store(array $data): Permission;
    public function update(array $data, Permission $permission): bool;
    public function destroy(Permission $permission): bool;

    /** Permissions grouped by entity ("view hadith-books" and "update hadith-book" both fall under "hadith-book"). */
    public function getGrouped(): Collection;
}
