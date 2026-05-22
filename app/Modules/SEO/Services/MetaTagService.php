<?php

declare(strict_types=1);

namespace App\Modules\SEO\Services;

use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;

/**
 * Валидирует SEO мета-теги Title/Description и обеспечивает их
 * уникальность в пределах сайта на уровне пары `(meta_title, meta_description)`.
 *
 * Источники проверки уникальности:
 *  - `pages.meta_title` / `pages.meta_description`
 *  - `blog_posts.meta_title` / `blog_posts.meta_description`
 *
 * Колонки в `blog_posts` могут добавляться отдельной миграцией; чтобы
 * сервис оставался работоспособным до её применения, проверка по таблице
 * пропускается, если колонок ещё нет в схеме.
 *
 * Validates: Requirements 21.1.
 */
class MetaTagService
{
    /** Минимальная длина meta_title (символов). */
    public const TITLE_MIN_LENGTH = 30;

    /** Максимальная длина meta_title (символов). */
    public const TITLE_MAX_LENGTH = 60;

    /** Минимальная длина meta_description (символов). */
    public const DESCRIPTION_MIN_LENGTH = 70;

    /** Максимальная длина meta_description (символов). */
    public const DESCRIPTION_MAX_LENGTH = 160;

    /**
     * Таблицы, по которым проверяется уникальность пары
     * (meta_title, meta_description). Ключ — имя таблицы, оно же —
     * префикс `excludeKey` ('pages:42', 'blog_posts:7').
     *
     * @var list<string>
     */
    private const ENTITY_TABLES = [
        'pages',
        'blog_posts',
    ];

    /**
     * Проверяет длину meta_title и meta_description.
     *
     * @throws InvalidArgumentException если длина title не в [30..60]
     *                                  или длина description не в [70..160].
     */
    public function validate(string $title, string $description): void
    {
        $titleLength = mb_strlen($title);
        if ($titleLength < self::TITLE_MIN_LENGTH || $titleLength > self::TITLE_MAX_LENGTH) {
            throw new InvalidArgumentException(sprintf(
                'meta_title должен быть длиной от %d до %d символов, получено %d.',
                self::TITLE_MIN_LENGTH,
                self::TITLE_MAX_LENGTH,
                $titleLength
            ));
        }

        $descriptionLength = mb_strlen($description);
        if ($descriptionLength < self::DESCRIPTION_MIN_LENGTH
            || $descriptionLength > self::DESCRIPTION_MAX_LENGTH) {
            throw new InvalidArgumentException(sprintf(
                'meta_description должен быть длиной от %d до %d символов, получено %d.',
                self::DESCRIPTION_MIN_LENGTH,
                self::DESCRIPTION_MAX_LENGTH,
                $descriptionLength
            ));
        }
    }

    /**
     * Гарантирует, что пары (meta_title, meta_description) нет ни на
     * одной другой странице/статье сайта.
     *
     * @param  string|null  $excludeKey  Запись, которую нужно
     *                                   исключить из проверки (текущая
     *                                   обновляемая сущность). Формат:
     *                                   'pages:{id}' или 'blog_posts:{id}'.
     *
     * @throws DomainException если такая пара уже занята другой записью.
     */
    public function ensureUnique(string $title, string $description, ?string $excludeKey = null): void
    {
        [$excludeTable, $excludeId] = $this->parseExcludeKey($excludeKey);

        foreach (self::ENTITY_TABLES as $table) {
            if (! $this->tableHasMetaColumns($table)) {
                continue;
            }

            $query = DB::table($table)
                ->where('meta_title', $title)
                ->where('meta_description', $description);

            if ($excludeTable === $table && $excludeId !== null) {
                $query->where('id', '<>', $excludeId);
            }

            if ($query->exists()) {
                throw new DomainException(sprintf(
                    'Пара (meta_title, meta_description) уже используется в таблице %s.',
                    $table
                ));
            }
        }
    }

    /**
     * Разбирает excludeKey формата 'table:id'. Возвращает [null, null],
     * если ключ отсутствует или не относится к известной таблице, либо
     * если id не является положительным целым числом.
     *
     * @return array{0: string|null, 1: int|null}
     */
    private function parseExcludeKey(?string $excludeKey): array
    {
        if ($excludeKey === null || $excludeKey === '') {
            return [null, null];
        }

        $parts = explode(':', $excludeKey, 2);
        if (count($parts) !== 2) {
            return [null, null];
        }

        [$table, $rawId] = $parts;

        if (! in_array($table, self::ENTITY_TABLES, true)) {
            return [null, null];
        }

        if ($rawId === '' || ! ctype_digit($rawId)) {
            return [null, null];
        }

        $id = (int) $rawId;
        if ($id <= 0) {
            return [null, null];
        }

        return [$table, $id];
    }

    /**
     * Возвращает true, если у таблицы есть оба meta-столбца в текущей схеме.
     */
    private function tableHasMetaColumns(string $table): bool
    {
        return Schema::hasTable($table)
            && Schema::hasColumn($table, 'meta_title')
            && Schema::hasColumn($table, 'meta_description');
    }
}
