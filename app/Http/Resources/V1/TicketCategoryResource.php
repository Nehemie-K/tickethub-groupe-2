<?php

namespace App\Http\Resources\V1;

use App\Models\TicketCategory;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Attend la colonne tickets_count (withCount('tickets')).
 *
 * @mixin TicketCategory
 */
class TicketCategoryResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'name' => $this->name,
            'price' => $this->price,
            'remaining' => max(0, $this->quota - (int) $this->getAttribute('tickets_count')),
        ];
    }
}
