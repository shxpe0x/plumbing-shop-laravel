<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Services;

/**
 * SortOption — допустимые варианты сортировки каталога.
 * Соответствует Requirement 3.4: ровно 4 варианта, выбираемые по одному
 * за раз: «По популярности», «По новизне», «По цене (возрастание)»,
 * «По цене (убывание)».
 */
enum SortOption: string
{
    case Popularity = 'popularity';
    case Newest     = 'newest';
    case PriceAsc   = 'price_asc';
    case PriceDesc  = 'price_desc';

    /**
     * Безопасный разбор значения из query-строки. Неизвестное значение
     * откатывается к сортировке по новизне (значение по умолчанию каталога).
     */
    public static function fromString(?string $value): self
    {
        if ($value === null || $value === '') {
            return self::Newest;
        }

        return self::tryFrom($value) ?? self::Newest;
    }
}
