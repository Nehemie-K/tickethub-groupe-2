<?php

use App\Models\Event;
use Illuminate\Support\Facades\DB;

use function Pest\Laravel\getJson;

it('liste uniquement les événements publiés et à venir', function () {
    Event::factory()->published()->upcoming()->count(3)->create();
    Event::factory()->draft()->upcoming()->create();
    Event::factory()->published()->create(['starts_at' => now()->subDays(2), 'ends_at' => now()->subDay()]);

    getJson('/api/v1/events')
        ->assertOk()
        ->assertJsonCount(3, 'data')
        ->assertJsonStructure([
            'data' => [['id', 'title', 'category', 'starts_at', 'venue' => ['id', 'name', 'city']]],
            'links',
            'meta',
        ]);
});

it('trie les événements par date de début croissante', function () {
    $later = Event::factory()->published()->create(['starts_at' => now()->addDays(10), 'ends_at' => now()->addDays(11)]);
    $sooner = Event::factory()->published()->create(['starts_at' => now()->addDays(2), 'ends_at' => now()->addDays(3)]);

    getJson('/api/v1/events')
        ->assertOk()
        ->assertJsonPath('data.0.id', $sooner->id)
        ->assertJsonPath('data.1.id', $later->id);
});

it('pagine par 15 par défaut', function () {
    Event::factory()->published()->upcoming()->count(16)->create();

    getJson('/api/v1/events')->assertOk()->assertJsonCount(15, 'data');
});

it('refuse un per_page invalide', function (string $value) {
    getJson("/api/v1/events?per_page={$value}")
        ->assertUnprocessable()
        ->assertJsonValidationErrors('per_page');
})->with(['0', '101', 'abc']);

it('garde le même nombre de requêtes SQL', function () {
    $count = function (): int {
        DB::flushQueryLog();
        DB::enableQueryLog();
        getJson('/api/v1/events')->assertOk();

        return count(DB::getQueryLog());
    };

    Event::factory()->published()->upcoming()->create();
    $withOne = $count();
    Event::factory()->published()->upcoming()->count(10)->create();

    expect($count())->toBe($withOne);
});
