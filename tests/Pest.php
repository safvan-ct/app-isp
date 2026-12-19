<?php

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind a different classes or traits.
|
*/

pest()->extend(Tests\TestCase::class)
    ->use(Illuminate\Foundation\Testing\RefreshDatabase::class)
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

/** Sign in as a Developer, who passes every CMS permission check. */
function actingAsDeveloper(): App\Models\User
{
    test()->seed(Database\Seeders\RolePermissionSeeder::class);

    $user = App\Models\User::factory()->create(['role' => 'Developer']);
    $user->assignRole('Developer');
    test()->actingAs($user);

    return $user;
}

/** A hadith book in the collection 'other / collection', unless the attributes name another one. */
function createHadithBook(array $attributes): App\Models\HadithBook
{
    static $number = 0;

    $attributes['hadith_collection_id'] ??= App\Models\HadithCollection::firstOrCreate(['type' => 'other', 'slug' => 'collection'], ['name' => 'Collection'])->id;

    return App\Models\HadithBook::create($attributes + ['number' => (string) ++$number]);
}
