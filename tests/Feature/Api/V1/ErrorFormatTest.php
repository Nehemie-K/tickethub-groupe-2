<?php

use App\Models\Event;
use Illuminate\Support\Facades\Route;

use function Pest\Laravel\get;
use function Pest\Laravel\getJson;
use function Pest\Laravel\postJson;

it('renvoie une 404 au format du contrat pour une route inconnue', function () {
    getJson('/api/v1/introuvable')
        ->assertNotFound()
        ->assertHeader('Content-Type', 'application/problem+json')
        ->assertJsonStructure(['type', 'title', 'status', 'detail'])
        ->assertJsonPath('status', 404)
        ->assertJsonMissingPath('errors');
});

it('renvoie une 404 au format du contrat pour un événement en brouillon', function () {
    $event = Event::factory()->draft()->create();

    getJson("/api/v1/events/{$event->id}")
        ->assertNotFound()
        ->assertHeader('Content-Type', 'application/problem+json')
        ->assertJsonPath('type', 'https://api.tickethub.test/errors/not-found')
        ->assertJsonPath('status', 404);
});

it('renvoie une 405 au format du contrat', function () {
    postJson('/api/v1/events')
        ->assertStatus(405)
        ->assertHeader('Content-Type', 'application/problem+json')
        ->assertJsonPath('status', 405)
        ->assertJsonStructure(['type', 'title', 'status', 'detail']);
});

it('renvoie une 422 qui détaille les champs fautifs dans errors', function () {
    getJson('/api/v1/events?per_page=500')
        ->assertStatus(422)
        ->assertHeader('Content-Type', 'application/problem+json')
        ->assertJsonPath('status', 422)
        ->assertJsonStructure(['type', 'title', 'status', 'detail', 'errors' => ['per_page']]);
});

it('renvoie une 500 sans trace ni message interne quand APP_DEBUG est false', function () {
    config(['app.debug' => false]);

    Route::get('/api/v1/_boom', function () {
        throw new RuntimeException('secret interne');
    });

    getJson('/api/v1/_boom')
        ->assertStatus(500)
        ->assertHeader('Content-Type', 'application/problem+json')
        ->assertJsonPath('status', 500)
        ->assertDontSee('secret interne')
        ->assertJsonMissingPath('trace')
        ->assertJsonMissingPath('exception')
        ->assertJsonMissingPath('file');
});

it('ne modifie pas les erreurs des pages web', function () {
    $response = get('/page-inexistante')->assertNotFound();

    expect($response->headers->get('Content-Type'))->not->toContain('problem+json');
});
