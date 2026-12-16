<?php

use function Pest\Laravel\getJson;

it('refuse un paramètre de recherche invalide avec une 422 au format du contrat', function (string $q) {
    getJson('/api/v1/events?'.http_build_query(['q' => $q]))
        ->assertUnprocessable()
        ->assertHeader('Content-Type', 'application/problem+json')
        ->assertJsonValidationErrors('q');
})->with([
    'moins de 3 caractères' => ['ja'],
    'plus de 100 caractères' => [str_repeat('a', 101)],
]);
