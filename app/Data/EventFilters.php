<?php

namespace App\Data;

use App\Enums\EventCategory;
use App\Enums\EventSort;
use Carbon\CarbonInterface;

/**
 * Critères de recherche du catalogue, transmis à l'action sans dépendre de HTTP.
 */
final readonly class EventFilters
{
    public function __construct(
        public ?string $city = null,
        public ?EventCategory $category = null,
        public ?CarbonInterface $startsAfter = null,
        public ?CarbonInterface $startsBefore = null,
        public ?string $search = null,
        public EventSort $sortBy = EventSort::StartsAt,
        public string $sortDirection = 'asc',
        public int $perPage = 15,
    ) {}
}
