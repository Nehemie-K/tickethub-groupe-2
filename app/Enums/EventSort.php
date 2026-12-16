<?php

namespace App\Enums;

/**
 * Tris autorisés du catalogue : seule cette liste atteint la requête SQL.
 */
enum EventSort: string
{
    case StartsAt = 'starts_at';
    case Title = 'title';
    case Price = 'price';

    public function column(): string
    {
        return match ($this) {
            self::StartsAt => 'starts_at',
            self::Title => 'title',
            self::Price => 'ticket_categories_min_price',
        };
    }
}
