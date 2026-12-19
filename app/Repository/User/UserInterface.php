<?php
namespace App\Repository\User;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

interface UserInterface
{
    public function dataTable(array $roles, array $with = []): Builder;
    public function store(array $data): User;
    public function update(array $data, User $user): bool;
    public function status(User | string $user): bool;
    public function destroy(User $user): bool;
}
