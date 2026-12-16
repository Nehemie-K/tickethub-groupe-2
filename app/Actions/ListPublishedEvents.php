<?php

namespace App\Actions;

use App\Data\EventFilters;
use App\Enums\EventCategory;
use App\Enums\EventSort;
use App\Models\Event;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;

class ListPublishedEvents
{
    /**
     * @return LengthAwarePaginator<int, Event>
     */
    public function handle(EventFilters $filters): LengthAwarePaginator
    {
        $query = Event::query()
            ->published()
            ->upcoming()
            ->when($filters->city, fn (Builder $query, string $city) => $query->inCity($city))
            ->when($filters->category, fn (Builder $query, EventCategory $category) => $query->inCategory($category))
            ->when($filters->startsAfter, fn (Builder $query, CarbonInterface $date) => $query->startingAfter($date))
            ->when($filters->startsBefore, fn (Builder $query, CarbonInterface $date) => $query->startingBefore($date))
            ->when($filters->search, fn (Builder $query, string $search) => $query->matching($search))
            ->with('venue')
            ->withMin('ticketCategories', 'price');

        if ($filters->sortBy === EventSort::Price) {
            $query->orderByRaw('ticket_categories_min_price is null');
        }

        return $query
            ->orderBy($filters->sortBy->column(), $filters->sortDirection)
            ->orderBy('id')
            ->paginate($filters->perPage)
            ->withQueryString();
    }
}
