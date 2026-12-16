<?php

use App\Models\Event;
use App\Models\TicketCategory;

use function Pest\Laravel\getJson;

it('expose price_from sur le détail d\'un événement', function () {
    $event = Event::factory()->published()->upcoming()->create();
    TicketCategory::factory()->for($event)->create(['price' => 8000, 'quota' => 10]);
    TicketCategory::factory()->for($event)->create(['price' => 2500, 'quota' => 10]);

    $response = getJson("/api/v1/events/{$event->id}")->assertOk();

    expect((float) $response->json('data.price_from'))->toBe(2500.0);
});
