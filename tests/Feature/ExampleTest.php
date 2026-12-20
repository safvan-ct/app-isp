<?php

use App\Models\User;

it('opens the cms login on the start page', function () {
    $this->get('/')->assertRedirect(route('cms.login'));
    $this->get('/cms/login')->assertOk();

    $this->actingAs(User::factory()->create(['role' => 'Admin']))->get('/cms/login')->assertRedirect(route('cms.dashboard'));
});

it('signs out a customer instead of sending them in circles', function () {
    $this->actingAs(User::factory()->create(['role' => 'Customer']))->get('/cms/login')->assertOk();
    $this->assertGuest();
});

it('has no public pages', function (string $url) {
    $this->get($url)->assertNotFound();
})->with(['/quran', '/hadith', '/contact', '/register', '/fetch/hadith-books', '/change-language/en']);

it('forwards old admin links to the cms', function (string $old, string $new) {
    $this->get($old)->assertRedirect($new);
})->with([
    ['/admin', '/cms/dashboard'],
    ['/admin/login', '/cms/login'],
    ['/admin/hadith-verses?book_id=1&chapter_id=2', '/cms/hadith-verses?book_id=1&chapter_id=2'],
]);
