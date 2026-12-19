<?php

use App\Models\Settings;
use App\Models\User;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

beforeEach(fn() => actingAsDeveloper());

it('creates, updates and deletes a customer', function () {
    $data = ['first_name' => 'A', 'last_name' => 'B', 'email' => 'a@example.com', 'password' => 'secret1'];
    $this->postJson(route('cms.users.store'), $data)->assertOk();

    $user = User::where('email', 'a@example.com')->sole();
    expect($user->role)->toBe('Customer')->and($user->hasRole('Customer'))->toBeTrue();

    $hash = $user->password;
    $this->putJson(route('cms.users.update', $user->id), ['first_name' => 'Z'] + $data)->assertOk();
    expect($user->refresh()->first_name)->toBe('Z')->and($user->password)->toBe($hash);

    $this->deleteJson(route('cms.users.destroy', $user->id))->assertOk();
    $this->assertSoftDeleted($user);
});

it('creates a staff member and keeps the password when it is left empty', function () {
    $data = ['first_name' => 'S', 'last_name' => 'T', 'email' => 's@example.com', 'phone' => '9876543210', 'role' => 'Admin'];
    $this->postJson(route('cms.staffs.store'), $data + ['password' => 'secret1'])->assertOk();

    $staff = User::where('email', 's@example.com')->sole();
    $hash  = $staff->password;
    expect($staff->hasRole('Admin'))->toBeTrue()->and(Hash::check('secret1', $hash))->toBeTrue();

    $this->putJson(route('cms.staffs.update', $staff->id), ['role' => 'Quran Staff'] + $data)->assertOk();
    expect($staff->refresh()->password)->toBe($hash)->and($staff->getRoleNames()->all())->toBe(['Quran Staff']);

    $this->putJson(route('cms.staffs.update', $staff->id), $data + ['password' => 'secret2'])->assertOk();
    expect(Hash::check('secret2', $staff->refresh()->password))->toBeTrue();
});

it('creates, updates and deletes a role with permissions', function () {
    $this->postJson(route('cms.roles.store'), ['name' => 'Editor', 'permissions' => ['view courses']])->assertOk();
    $role = Role::findByName('Editor');

    $this->putJson(route('cms.roles.update', $role->id), ['name' => 'Editor', 'permissions' => ['view lessons']])->assertOk();
    expect($role->refresh()->permissions->pluck('name')->all())->toBe(['view lessons']);

    $this->deleteJson(route('cms.roles.destroy', $role->id))->assertOk();
    expect(Role::where('name', 'Editor')->exists())->toBeFalse();
});

it('creates, updates and deletes a setting with a lowercase key', function () {
    $this->postJson(route('cms.settings.store'), ['key' => 'SITE', 'value' => '1'])->assertOk();
    $setting = Settings::sole();
    expect($setting->key)->toBe('site');

    $this->putJson(route('cms.settings.update', $setting->id), ['key' => 'site', 'value' => '2'])->assertOk();
    expect($setting->refresh()->value)->toBe('2');

    $this->deleteJson(route('cms.settings.destroy', $setting->id))->assertOk();
    expect(Settings::count())->toBe(0);
});

it('creates, updates and deletes a permission', function () {
    $this->postJson(route('cms.permissions.store'), ['name' => 'VIEW things'])->assertOk();
    $permission = Spatie\Permission\Models\Permission::findByName('view things');
    expect(Role::findByName('Owner')->hasPermissionTo('view things'))->toBeTrue();

    $this->putJson(route('cms.permissions.update', $permission->id), ['name' => 'view stuff'])->assertOk();
    expect($permission->refresh()->name)->toBe('view stuff');

    $this->deleteJson(route('cms.permissions.destroy', $permission->id))->assertOk();
});

it('toggles users and staff through the active routes', function (string $route) {
    $user = User::factory()->create(['is_active' => 1]);

    $this->patchJson(route($route, $user->id))->assertOk();

    expect((bool) $user->refresh()->is_active)->toBeFalse();
})->with(['cms.users.active', 'cms.staffs.active']);

it('blocks staff without the permission from toggling users', function () {
    $staff = User::factory()->create(['role' => 'Admin']);
    $staff->assignRole('Admin');

    $this->actingAs($staff)->patchJson(route('cms.users.active', $staff->id))->assertForbidden();
});

it('lets a role with the active staff permission toggle staff', function () {
    $admin = User::factory()->create(['role' => 'Admin']);
    $admin->assignRole('Admin')->givePermissionTo('active staff');
    $staff = User::factory()->create(['role' => 'Admin', 'is_active' => true]);

    $this->actingAs($admin)->patchJson(route('cms.staffs.active', $staff->id))->assertOk();

    expect($staff->refresh()->is_active)->toBeFalse();
});

it('adds missing permissions to a database that was seeded earlier', function () {
    Permission::whereIn('name', ['sort courses', 'sort chapters', 'sort lessons', 'active staff'])->get()->each->delete();

    (require database_path('migrations/2026_12_19_100000_add_missing_permissions.php'))->up();

    expect(Permission::whereIn('name', ['sort courses', 'sort chapters', 'sort lessons', 'active staff'])->count())->toBe(4);
});
