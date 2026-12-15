<?php

use App\Models\Event;
use App\Models\TicketCategory;

use function Pest\Laravel\getJson;

/**
 * Bravo (date +1, prix 3000), Charlie (date +2, prix 1000), Alpha (date +3, prix 2000).
 */
function createSortFixtures(): void
{
    foreach ([['Bravo', 1, 3000], ['Charlie', 2, 1000], ['Alpha', 3, 2000]] as [$title, $days, $price]) {
        $event = Event::factory()->published()->create([
            'title' => $title,
            'starts_at' => now()->addDays($days),
        ]);

        TicketCategory::factory()->for($event)->create(['price' => $price, 'quota' => 10]);
    }
}

it('applique chaque tri autorisé dans le bon ordre', function (string $sort, array $expectedTitles) {
    createSortFixtures();

    $titles = getJson('/api/v1/events?'.http_build_query(['sort' => $sort]))
        ->assertOk()
        ->json('data.*.title');

    expect($titles)->toBe($expectedTitles);
})->with([
    'starts_at' => ['starts_at', ['Bravo', 'Charlie', 'Alpha']],
    '-starts_at' => ['-starts_at', ['Alpha', 'Charlie', 'Bravo']],
    'title' => ['title', ['Alpha', 'Bravo', 'Charlie']],
    '-title' => ['-title', ['Charlie', 'Bravo', 'Alpha']],
    'price' => ['price', ['Charlie', 'Alpha', 'Bravo']],
    '-price' => ['-price', ['Bravo', 'Alpha', 'Charlie']],
]);

it('trie par date de début croissante par défaut', function () {
    createSortFixtures();

    getJson('/api/v1/events')
        ->assertOk()
        ->assertJsonPath('data.0.title', 'Bravo');
});

it('refuse un tri hors liste blanche avec une 422 au format du contrat', function (string $sort) {
    getJson('/api/v1/events?'.http_build_query(['sort' => $sort]))
        ->assertUnprocessable()
        ->assertHeader('Content-Type', 'application/problem+json')
        ->assertJsonValidationErrors('sort');
})->with([
    'colonne sensible' => ['password'],
    'colonne sensible inversée' => ['-password'],
    'injection SQL' => ['id;DROP TABLE users'],
    'tri inconnu' => ['capacity'],
]);

it('renvoie deux événements de même date toujours dans le même ordre (tri secondaire sur id)', function () {
    $date = now()->addDays(5)->startOfSecond();

    $first = Event::factory()->published()->create(['starts_at' => $date]);
    $second = Event::factory()->published()->create(['starts_at' => $date]);

    foreach (range(1, 3) as $attempt) {
        expect(getJson('/api/v1/events')->assertOk()->json('data.*.id'))
            ->toBe([$first->id, $second->id]);
    }
});

it('expose le prix minimum des catégories sous price_from', function () {
    $event = Event::factory()->published()->upcoming()->create();
    TicketCategory::factory()->for($event)->create(['price' => 8000, 'quota' => 10]);
    TicketCategory::factory()->for($event)->create(['price' => 2500, 'quota' => 10]);

    $response = getJson('/api/v1/events')->assertOk();

    expect((float) $response->json('data.0.price_from'))->toBe(2500.0);
});

it('place les événements sans billets en dernier dans les deux sens du tri par prix', function (string $sort) {
    $priced = Event::factory()->published()->create(['title' => 'Avec prix', 'starts_at' => now()->addDays(2)]);
    TicketCategory::factory()->for($priced)->create(['price' => 1000, 'quota' => 10]);
    Event::factory()->published()->create(['title' => 'Sans prix', 'starts_at' => now()->addDays(1)]);

    $titles = getJson('/api/v1/events?'.http_build_query(['sort' => $sort]))
        ->assertOk()
        ->json('data.*.title');

    expect($titles)->toBe(['Avec prix', 'Sans prix']);
})->with(['price', '-price']);
