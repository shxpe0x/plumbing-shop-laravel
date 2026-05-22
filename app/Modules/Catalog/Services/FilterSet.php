<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Services;

use InvalidArgumentException;

/**
 * FilterSet — иммутабельный набор фильтров каталога.
 *
 * Требования:
 *  - 3.3: множественный выбор по бренду, материалу, цвету, типу установки,
 *    наличию; диапазон цены — две границы (целые, 0..9 999 999).
 *  - 3.8: некорректный диапазон (pmin > pmax) или нечисловое значение цены
 *    отклоняется на уровне конструктора (бросается InvalidArgumentException),
 *    что позволяет контроллеру откатить ввод и оставить предыдущий валидный
 *    диапазон.
 *
 * Класс readonly: попытка мутации создаёт новый экземпляр через статические
 * фабрики, что упрощает кэширование и тестирование.
 */
final class FilterSet
{
    public const PRICE_MIN_BOUND = 0;
    public const PRICE_MAX_BOUND = 9_999_999;

    public const AVAILABILITY_IN_STOCK = 'in_stock';
    public const AVAILABILITY_ON_ORDER = 'on_order';

    /** @var list<string> */
    public readonly array $brands;

    /** @var list<string> */
    public readonly array $materials;

    /** @var list<string> */
    public readonly array $colors;

    /** @var list<string> */
    public readonly array $installTypes;

    /** @var list<string> */
    public readonly array $availability;

    /**
     * Поисковый запрос (фильтр по подстроке) — Requirement 9.3
     * (без учёта регистра, в полях name/sku/brand). Если запрос пустой
     * (после trim) или его длина < 2 — фильтр отключён (Req 9.5).
     */
    public readonly ?string $query;

    /**
     * @param  list<string>  $brands
     * @param  list<string>  $materials
     * @param  list<string>  $colors
     * @param  list<string>  $installTypes
     * @param  list<string>  $availability  значения из {'in_stock','on_order'}
     *
     * @throws InvalidArgumentException если границы цены вне диапазона
     *                                  0..9 999 999, не целые или pmin > pmax,
     *                                  либо availability содержит недопустимое
     *                                  значение.
     */
    public function __construct(
        public readonly ?int $priceMin = null,
        public readonly ?int $priceMax = null,
        array $brands = [],
        array $materials = [],
        array $colors = [],
        array $installTypes = [],
        array $availability = [],
        ?string $query = null,
    ) {
        $this->query = self::normalizeQuery($query);
        $this->validatePriceBound($priceMin, 'priceMin');
        $this->validatePriceBound($priceMax, 'priceMax');

        if ($priceMin !== null && $priceMax !== null && $priceMin > $priceMax) {
            throw new InvalidArgumentException(
                'Минимальная цена не может быть больше максимальной.'
            );
        }

        $this->brands       = $this->normalizeStringList($brands);
        $this->materials    = $this->normalizeStringList($materials);
        $this->colors       = $this->normalizeStringList($colors);
        $this->installTypes = $this->normalizeStringList($installTypes);

        $availability = $this->normalizeStringList($availability);
        foreach ($availability as $value) {
            if ($value !== self::AVAILABILITY_IN_STOCK && $value !== self::AVAILABILITY_ON_ORDER) {
                throw new InvalidArgumentException(
                    'Недопустимое значение наличия: '.$value
                );
            }
        }
        $this->availability = $availability;
    }

    /**
     * Пустой набор фильтров — для сценария «сброс фильтров» (Requirement 3.9):
     * категория и сортировка сохраняются вне FilterSet, поэтому сам сброс —
     * это просто замена текущего набора на empty().
     */
    public static function empty(): self
    {
        return new self();
    }

    /**
     * Разбор фильтров из запроса (query-параметры). Списки принимаются
     * либо как массивы (`brands[]=Grohe&brands[]=Hansgrohe`), либо как строки
     * через запятую (`brands=Grohe,Hansgrohe`). Цена парсится строго как целое
     * число; нечисловое значение — InvalidArgumentException (Requirement 3.8).
     *
     * @param  array<string, mixed>  $query
     *
     * @throws InvalidArgumentException
     */
    public static function fromRequest(array $query): self
    {
        return new self(
            priceMin:     self::parsePrice($query['pmin'] ?? null, 'pmin'),
            priceMax:     self::parsePrice($query['pmax'] ?? null, 'pmax'),
            brands:       self::parseList($query['brands'] ?? null),
            materials:    self::parseList($query['materials'] ?? null),
            colors:       self::parseList($query['colors'] ?? null),
            installTypes: self::parseList($query['installTypes'] ?? $query['install_types'] ?? null),
            availability: self::parseList($query['availability'] ?? null),
            query:        is_scalar($query['q'] ?? null) ? (string) $query['q'] : null,
        );
    }

    /**
     * Признак «фильтры активны» — используется на странице каталога, чтобы
     * показывать кнопку «Сбросить фильтры» (Requirement 3.7, 3.9).
     */
    public function isEmpty(): bool
    {
        return $this->priceMin === null
            && $this->priceMax === null
            && $this->brands === []
            && $this->materials === []
            && $this->colors === []
            && $this->installTypes === []
            && $this->availability === []
            && $this->query === null;
    }

    /**
     * Нормализация поискового запроса: trim + проверка длины ≥ 2 (Req 9.5).
     * Возвращает null, если запрос отсутствует или слишком короткий.
     */
    private static function normalizeQuery(?string $raw): ?string
    {
        if ($raw === null) {
            return null;
        }
        $q = trim($raw);
        if ($q === '' || mb_strlen($q) < 2) {
            return null;
        }
        // Жёсткое ограничение длины 100 (Req 9.1, 9.2).
        return mb_substr($q, 0, 100);
    }

    /**
     * Валидация одной границы цены: либо null, либо целое число в [0, 9 999 999].
     */
    private function validatePriceBound(?int $value, string $field): void
    {
        if ($value === null) {
            return;
        }

        if ($value < self::PRICE_MIN_BOUND || $value > self::PRICE_MAX_BOUND) {
            throw new InvalidArgumentException(sprintf(
                'Поле %s должно быть в диапазоне %d..%d.',
                $field,
                self::PRICE_MIN_BOUND,
                self::PRICE_MAX_BOUND,
            ));
        }
    }

    /**
     * Жёсткий парсинг целого числа: пустое значение → null, нечисловое — отказ.
     *
     * @throws InvalidArgumentException
     */
    private static function parsePrice(mixed $raw, string $field): ?int
    {
        if ($raw === null || $raw === '' || (is_array($raw) && $raw === [])) {
            return null;
        }

        if (is_array($raw)) {
            throw new InvalidArgumentException("Поле {$field} должно быть скаляром, получен массив.");
        }

        $str = is_int($raw) ? (string) $raw : trim((string) $raw);
        if ($str === '') {
            return null;
        }

        // Только целые неотрицательные числа: ^\d+$ (нечисловое значение и
        // дробные значения отклоняются согласно Requirement 3.8).
        if (preg_match('/^\d+$/', $str) !== 1) {
            throw new InvalidArgumentException(
                "Поле {$field} должно быть целым числом."
            );
        }

        return (int) $str;
    }

    /**
     * Парсинг списка значений из строки CSV или массива. Возвращает
     * список уникальных непустых строк в исходном порядке (стабильно).
     *
     * @return list<string>
     */
    private static function parseList(mixed $raw): array
    {
        if ($raw === null || $raw === '') {
            return [];
        }

        if (is_array($raw)) {
            return self::normalizeStringListStatic($raw);
        }

        if (! is_string($raw)) {
            return [];
        }

        return self::normalizeStringListStatic(explode(',', $raw));
    }

    /**
     * @param  array<int|string, mixed>  $values
     * @return list<string>
     */
    private function normalizeStringList(array $values): array
    {
        return self::normalizeStringListStatic($values);
    }

    /**
     * @param  array<int|string, mixed>  $values
     * @return list<string>
     */
    private static function normalizeStringListStatic(array $values): array
    {
        $out  = [];
        $seen = [];
        foreach ($values as $v) {
            if (! is_scalar($v)) {
                continue;
            }
            $s = trim((string) $v);
            if ($s === '' || isset($seen[$s])) {
                continue;
            }
            $seen[$s] = true;
            $out[]    = $s;
        }

        return $out;
    }
}
