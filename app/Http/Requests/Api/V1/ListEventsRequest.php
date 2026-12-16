<?php

namespace App\Http\Requests\Api\V1;

use App\Data\EventFilters;
use App\Enums\EventCategory;
use App\Enums\EventSort;
use Carbon\CarbonInterface;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListEventsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Liste blanche : une clé de filtre inconnue ou une valeur hors liste n'atteint jamais la base.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'filter' => ['sometimes', 'array:city,category,starts_after,starts_before'],
            'filter.city' => ['sometimes', 'string', 'max:100'],
            'filter.category' => ['sometimes', Rule::enum(EventCategory::class)],
            'filter.starts_after' => ['sometimes', 'date'],
            'filter.starts_before' => ['sometimes', 'date', 'after_or_equal:filter.starts_after'],
            'q' => ['sometimes', 'string', 'min:3', 'max:100'],
            'sort' => ['sometimes', Rule::in(['starts_at', '-starts_at', 'title', '-title', 'price', '-price'])],
            'per_page' => ['sometimes', 'integer', 'between:1,100'],
        ];
    }

    public function filters(): EventFilters
    {
        $sort = $this->string('sort', 'starts_at')->toString();

        return new EventFilters(
            city: $this->filled('filter.city') ? $this->string('filter.city')->toString() : null,
            category: $this->enum('filter.category', EventCategory::class),
            startsAfter: $this->date('filter.starts_after'),
            startsBefore: $this->endOfDayWhenDateOnly('filter.starts_before'),
            search: $this->filled('q') ? $this->string('q')->toString() : null,
            sortBy: EventSort::from(ltrim($sort, '-')),
            sortDirection: str_starts_with($sort, '-') ? 'desc' : 'asc',
            perPage: $this->integer('per_page', 15),
        );
    }

    /**
     * filter[starts_before]=2027-01-31 inclut toute la journée du 31.
     */
    private function endOfDayWhenDateOnly(string $key): ?CarbonInterface
    {
        $date = $this->date($key);

        if ($date === null) {
            return null;
        }

        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $this->string($key)->toString()) === 1
            ? $date->endOfDay()
            : $date;
    }
}
