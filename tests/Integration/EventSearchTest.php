<?php

use App\Models\Event;
use App\Models\Venue;

use function Pest\Laravel\getJson;

it('trouve les événements dont le titre ou la description contient le mot recherché', function () {
    $inTitle = Event::factory()->published()->upcoming()->create([
        'title' => 'Soirée jazz au bord de la lagune',
        'description' => 'Une nuit de musique en plein air.',
    ]);
    $inDescription = Event::factory()->published()->upcoming()->create([
        'title' => 'Grande soirée de gala',
        'description' => 'Avec un quartet de jazz en direct.',
    ]);
    Event::factory()->published()->upcoming()->create([
        'title' => 'Match de football',
        'description' => 'Le derby de la ville.',
    ]);

    $ids = getJson('/api/v1/events?q=jazz')->assertOk()->json('data.*.id');
    sort($ids);

    $expected = [$inTitle->id, $inDescription->id];
    sort($expected);

    expect($ids)->toBe($expected);
});

it('combine la recherche avec les autres filtres', function () {
    $abidjan = Venue::factory()->create(['city' => 'Abidjan']);
    $bouake = Venue::factory()->create(['city' => 'Bouaké']);

    $expected = Event::factory()->published()->upcoming()->create([
        'venue_id' => $abidjan->id,
        'title' => 'Festival jazz',
        'description' => 'Trois jours de musique.',
    ]);
    Event::factory()->published()->upcoming()->create([
        'venue_id' => $bouake->id,
        'title' => 'Festival jazz',
        'description' => 'Trois jours de musique.',
    ]);

    $query = http_build_query(['q' => 'jazz', 'filter' => ['city' => 'Abidjan']]);

    expect(getJson("/api/v1/events?$query")->assertOk()->json('data.*.id'))->toBe([$expected->id]);
});

it('ne renvoie aucun résultat quand aucun événement ne correspond', function () {
    Event::factory()->published()->upcoming()->create([
        'title' => 'Match de football',
        'description' => 'Le derby de la ville.',
    ]);

    getJson('/api/v1/events?q=jazz')
        ->assertOk()
        ->assertJsonCount(0, 'data');
});
