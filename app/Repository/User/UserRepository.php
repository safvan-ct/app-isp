<?php
namespace App\Repository\User;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class UserRepository implements UserInterface
{
    public function dataTable(array $roles, array $with = []): Builder
    {
        return User::select('id', 'first_name', 'last_name', 'role', 'email', 'phone', 'is_active')
            ->when($with, fn($q) => $q->with($with))
            ->whereIn('role', $roles);
    }

    public function store(array $data): User
    {
        // The password is hashed by the model's "hashed" cast.
        $user = User::create($data);
        $user->syncRoles([$data['role']]);

        return $user;
    }

    public function update(array $data, User $user): bool
    {
        // Staff can be given a new password here; a customer's password is never changed by an admin.
        if ($data['role'] === 'Customer' || empty($data['password'])) {
            unset($data['password']);
        }

        $updated = $user->update($data);
        $user->syncRoles([$data['role']]);

        return $updated;
    }

    public function status(User | string $user): bool
    {
        if (! $user instanceof User) {
            $user = User::findOrFail($user);
        }

        return $user->update(['is_active' => ! $user->is_active]);
    }

    public function destroy(User $user): bool
    {
        return (bool) $user->delete();
    }
}
