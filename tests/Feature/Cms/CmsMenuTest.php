<?php

use App\Models\User;
use App\Support\CmsMenu;

function menuOf(string $role, string $route = 'cms.dashboard'): array
{
    $user = User::factory()->create(['role' => $role]);
    $user->assignRole($role);

    return (new CmsMenu($user, $route))->items();
}

beforeEach(function () {
    actingAsDeveloper();
    $this->get(route('cms.dashboard'))->assertOk(); // Developer passes the permission checks only on cms.* routes
});

it('shows each role only its own parts', function () {
    $labels = fn(string $role) => array_column(menuOf($role), 'label');

    expect($labels('Developer'))->toBe(['Dashboard', 'Quran', 'Hadith', 'Import Logs', 'LMS', 'Users', 'Staffs and Roles', 'API Security', 'General Settings'])
        ->and($labels('Quran Staff'))->toContain('Quran')->not->toContain('Hadith', 'LMS', 'Users')
        ->and($labels('Hadith Admin'))->toContain('Hadith')->not->toContain('Quran', 'LMS', 'Users');
});

it('splits the menu in tabs and more, and loses nothing', function () {
    $menu = menuOf('Developer');

    expect(array_column(CmsMenu::tabs($menu), 'tab'))->toBe(['Home', 'Quran', 'Hadith', 'Courses'])
        ->and(array_column(CmsMenu::more($menu), 'label'))->toBe(['Import Logs', 'Users', 'Staffs', 'Roles', 'Permissions', 'API Security', 'General Settings']);
});

it('marks the page of a translation screen and shows the pages beside it', function () {
    $pages = CmsMenu::siblings(menuOf('Developer', 'cms.hadith-book-translations.index'));

    expect(array_column($pages, 'label'))->toBe(['Collections', 'Books', 'Chapters', 'Verses'])
        ->and(collect($pages)->where('active', true)->pluck('label')->all())->toBe(['Books'])
        ->and(CmsMenu::siblings(menuOf('Developer')))->toBe([]);
});
