<?php

declare(strict_types=1);

namespace App\Modules\Analytics\Services;

use Carbon\Carbon;
use InvalidArgumentException;

/**
 * Value object — валидированный диапазон дат для отчётов аналитики.
 *
 * Инварианты (Requirements 17.6, 17.7):
 *  - $from ≤ $to;
 *  - $from ≤ today() и $to ≤ today() (диапазон не уходит в будущее);
 *  - длительность ≤ 365 календарных дней.
 *
 * Дни нормализуются: from → startOfDay(), to → endOfDay(),
 * чтобы агрегатные SQL-запросы через `whereBetween` покрывали
 * полные сутки на обоих границах.
 */
final class DateRange
{
    /** Максимальная длительность диапазона в днях (Requirement 17.7). */
    public const MAX_DAYS = 365;

    public readonly Carbon $from;
    public readonly Carbon $to;

    public function __construct(Carbon $from, Carbon $to)
    {
        // Сравниваем «по дате», без учёта времени — пользователь оперирует
        // календарными сутками, а не моментами времени.
        $fromDay = $from->copy()->startOfDay();
        $toDay   = $to->copy()->startOfDay();

        if ($fromDay->greaterThan($toDay)) {
            throw new InvalidArgumentException(
                'Дата начала не должна быть позже даты окончания (Requirement 17.6).'
            );
        }

        $today = Carbon::today();
        if ($fromDay->greaterThan($today) || $toDay->greaterThan($today)) {
            throw new InvalidArgumentException(
                'Даты диапазона не должны находиться в будущем (Requirement 17.6).'
            );
        }

        // diffInDays возвращает абсолютную/знаковую разницу в зависимости
        // от версии Carbon; используем абсолютное значение, чтобы инвариант
        // длительности был корректен независимо от знака.
        $durationDays = (int) abs($fromDay->diffInDays($toDay));
        if ($durationDays > self::MAX_DAYS) {
            throw new InvalidArgumentException(sprintf(
                'Длительность диапазона %d дней превышает максимально допустимые %d (Requirement 17.7).',
                $durationDays,
                self::MAX_DAYS
            ));
        }

        // Нормализуем границы к полным суткам, чтобы whereBetween захватывал
        // и события 00:00:00 первого дня, и 23:59:59 последнего.
        $this->from = $fromDay;                 // 00:00:00 первого дня
        $this->to   = $toDay->copy()->endOfDay(); // 23:59:59.999999 последнего дня
    }

    /**
     * Длительность диапазона в днях (целое число календарных суток).
     */
    public function durationDays(): int
    {
        return (int) abs($this->from->diffInDays($this->to->copy()->startOfDay()));
    }

    /**
     * Ключ для кэша — стабильное строковое представление диапазона.
     */
    public function cacheKey(): string
    {
        return $this->from->toDateString() . '.' . $this->to->toDateString();
    }
}
