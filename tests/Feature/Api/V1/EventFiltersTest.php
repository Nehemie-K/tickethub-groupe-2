<?php

use App\Enums\EventCategory;
use App\Models\Event;
use App\Models\Venue;

use function Pest\Laravel\getJson;

/**
 * @param  array<string, mixed>  $query
 * @return array<int, int>
 */
function filteredEventIds(array $query): array
{
    $ids = getJson('/api/v1/events?'.http_build_query($query))
        ->assertOk()
        ->json('data.*.id');

    sort($ids);

    return $ids;
}

it('filtre par ville', function () {
    $abidjan = Venue::factory()->create(['city' => 'Abidjan']);
    $bouake = Venue::factory()->create(['city' => 'Bouaké']);

    $inAbidjan = Event::factory()->published()->upcoming()->count(2)->create(['venue_id' => $abidjan->id]);
    Event::factory()->published()->upcoming()->create(['venue_id' => $bouake->id]);

    expect(filteredEventIds(['filter' => ['city' => 'Abidjan']]))
        ->toBe($inAbidjan->pluck('id')->sort()->values()->all());
});

it('filtre par catégorie', function () {
    $concert = Event::factory()->published()->upcoming()->create(['category' => EventCategory::Concert]);
    Event::factory()->published()->upcoming()->create(['category' => EventCategory::Sport]);

    expect(filteredEventIds(['filter' => ['category' => 'concert']]))->toBe([$concert->id]);
});

it('filtre par plage de dates', function () {
    Event::factory()->published()->create(['starts_at' => now()->addDays(10)]);
    $inRange = Event::factory()->published()->create(['starts_at' => now()->addDays(20)]);
    Event::factory()->published()->create(['starts_at' => now()->addDays(40)]);

    $ids = filteredEventIds(['filter' => [
        'starts_after' => now()->addDays(15)->toDateString(),
        'starts_before' => now()->addDays(30)->toDateString(),
    ]]);

    expect($ids)->toBe([$inRange->id]);
});

it('combine ville, catégorie et dates', function () {
    $abidjan = Venue::factory()->create(['city' => 'Abidjan']);
    $bouake = Venue::factory()->create(['city' => 'Bouaké']);

    $expected = Event::factory()->published()->create([
        'venue_id' => $abidjan->id,
        'category' => EventCategory::Concert,
        'starts_at' => now()->addDays(20),
    ]);
    Event::factory()->published()->create([
        'venue_id' => $bouake->id,
        'category' => EventCategory::Concert,
        'starts_at' => now()->addDays(20),
    ]);
    Event::factory()->published()->create([
        'venue_id' => $abidjan->id,
        'category' => EventCategory::Sport,
        'starts_at' => now()->addDays(20),
    ]);
    Event::factory()->published()->create([
        'venue_id' => $abidjan->id,
        'category' => EventCategory::Concert,
        'starts_at' => now()->addDays(60),
    ]);

    $ids = filteredEventIds(['filter' => [
        'city' => 'Abidjan',
        'category' => 'concert',
        'starts_after' => now()->addDays(10)->toDateString(),
        'starts_before' => now()->addDays(30)->toDateString(),
    ]]);

    expect($ids)->toBe([$expected->id]);
});

it('refuse les filtres invalides avec une 422 au format du contrat', function (string $query, string $field) {
    getJson("/api/v1/events?$query")
        ->assertUnprocessable()
        ->assertHeader('Content-Type', 'application/problem+json')
        ->assertJsonValidationErrors($field)
        ->assertJsonPath('status', 422);
})->with([
    'clé de filtre inconnue' => ['filter[organizer_id]=1', 'filter'],
    'catégorie hors enum' => ['filter[category]=cinema', 'filter.category'],
    'date invalide' => ['filter[starts_after]=pas-une-date', 'filter.starts_after'],
    'plage inversée' => ['filter[starts_after]=2027-02-01&filter[starts_before]=2027-01-01', 'filter.starts_before'],
]);
