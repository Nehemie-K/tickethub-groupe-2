<?php

use function Pest\Laravel\getJson;

it('refuse les paramètres invalides avec une 422 au format du contrat', function (string $query, string $field) {
    getJson("/api/v1/events?$query")
        ->assertUnprocessable()
        ->assertHeader('Content-Type', 'application/problem+json')
        ->assertJsonPath('status', 422)
        ->assertJsonValidationErrors($field);
})->with([
    'tri interdit' => ['sort=password', 'sort'],
    'tri injecté' => ['sort=id%3BDROP%20TABLE%20users', 'sort'],
    'catégorie inconnue' => ['filter[category]=cinema', 'filter.category'],
    'filtre inconnu' => ['filter[organizer_id]=1', 'filter'],
    'date invalide' => ['filter[starts_after]=pas-une-date', 'filter.starts_after'],
    'plage inversée' => ['filter[starts_after]=2027-02-01&filter[starts_before]=2027-01-01', 'filter.starts_before'],
    'recherche trop courte' => ['q=ja', 'q'],
    'per_page trop grand' => ['per_page=500', 'per_page'],
]);
