<?php

use App\Enums\ApiRefusalReason;
use App\Models\ApiBlockedIp;
use App\Models\ApiRefusal;
use App\Models\HadithVerse;
use App\Models\User;
use Illuminate\Support\Facades\Schema;

function refusal(array $attributes = []): ApiRefusal
{
    return ApiRefusal::create($attributes + [
        'date' => today()->toDateString(), 'ip' => '9.9.9.9', 'reason' => 'texts', 'hits' => 5, 'first_at' => now(), 'last_at' => now(),
    ]);
}

it('counts refused calls for each reason, and no others', function () {
    $book = createHadithBook(['name' => 'Book', 'slug' => 'book']);
    HadithVerse::create(['hadith_book_id' => $book->id, 'source_key' => '1', 'hadith_number' => '1', 'text' => 'Text']);
    $texts = '/api/v1/hadith/books/book/hadiths';
    $books = '/api/v1/hadith/books';

    $this->getJson($books)->assertOk();
    expect(ApiRefusal::count())->toBe(0);

    config(['api.texts_per_day' => 1]);
    $this->getJson($texts)->assertOk();
    $this->getJson($texts)->assertTooManyRequests();
    $this->getJson($texts)->assertTooManyRequests();

    config(['api.per_day' => 1]);
    $this->getJson($books)->assertTooManyRequests()->assertHeader('Retry-After')->assertJson(['message' => 'Too Many Attempts.']);
    config(['api.per_day' => 0, 'api.per_minute' => 1]);
    $this->getJson($books)->assertTooManyRequests();
    config(['cors.allowed_origins' => ['https://example.com']]);
    $this->getJson($books)->assertForbidden();

    expect(ApiRefusal::all()->mapWithKeys(fn($r) => [$r->reason->value => $r->hits])->all())
        ->toEqual(['texts' => 2, 'day' => 1, 'minute' => 1, 'website' => 1]);
});

it('blocks an address on the API until it is unblocked', function () {
    actingAsDeveloper();
    $from = fn(string $ip) => $this->withServerVariables(['REMOTE_ADDR' => $ip])->getJson('/api/v1/hadith/books');

    $this->postJson(route('cms.api-security.store'), ['ip' => '9.9.9.9'])->assertOk();
    $from('9.9.9.9')->assertForbidden();
    $from('9.9.9.8')->assertOk();
    expect(ApiRefusal::sole()->reason)->toBe(ApiRefusalReason::BLOCKED);

    $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1']);
    $this->postJson(route('cms.api-security.store'), ['ip' => '9.9.9.9'])->assertJsonValidationErrors('ip');
    $this->postJson(route('cms.api-security.store'), ['ip' => '127.0.0.1'])->assertJsonValidationErrors('ip');
    $this->postJson(route('cms.api-security.store'), ['ip' => 'abc'])->assertJsonValidationErrors('ip');

    $this->deleteJson(route('cms.api-security.destroy', ApiBlockedIp::sole()))->assertOk();
    $from('9.9.9.9')->assertOk();
});

it('lists and filters the refusals, and removes old ones', function () {
    actingAsDeveloper();
    refusal();
    refusal(['ip' => '8.8.8.8', 'reason' => 'website', 'hits' => 50, 'user_agent' => '<script>bad</script>']);
    refusal(['ip' => '7.7.7.7', 'date' => today()->subDays(10)->toDateString()]);
    refusal(['ip' => '6.6.6.6', 'date' => today()->subDays(31)->toDateString()]);
    $url = fn(array $filters = []) => route('cms.api-security.index', $filters);

    $this->get($url())->assertOk()->assertSeeInOrder(['8.8.8.8', '9.9.9.9'])->assertDontSee('7.7.7.7')->assertDontSee('<script>bad', false);
    $this->get($url(['period' => '30']))->assertSee('7.7.7.7')->assertDontSee('6.6.6.6');
    $this->get($url(['reason' => 'texts']))->assertSee('9.9.9.9')->assertDontSee('8.8.8.8');
    expect(ApiRefusal::where('ip', '6.6.6.6')->exists())->toBeFalse();
});

it('needs the permissions', function () {
    actingAsDeveloper();
    $user = User::factory()->create(['role' => 'Hadith Admin']);
    $user->assignRole('Hadith Admin');
    refusal();

    $this->actingAs($user)->get(route('cms.api-security.index'))->assertForbidden();

    $user->givePermissionTo('view api-security');
    $this->get(route('cms.api-security.index'))->assertOk()->assertSee('9.9.9.9')->assertDontSee('onclick="blockIp', false);
    $this->postJson(route('cms.api-security.store'), ['ip' => '9.9.9.9'])->assertForbidden();
});

it('keeps the API working when the tables are missing', function () {
    Schema::drop('api_refusals');
    Schema::drop('api_blocked_ips');

    $this->getJson('/api/v1/hadith/books')->assertOk();
});
