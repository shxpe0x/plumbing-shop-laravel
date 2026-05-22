<?php

namespace App\Modules\SEO\Services;

use Cocur\Slugify\Slugify;
use Illuminate\Support\Facades\DB;

/**
 * Generates and uniquifies SEO-friendly slugs.
 *
 * Slugs match the regular expression ^[a-z0-9-]+$ and never exceed
 * 100 characters in length. Russian characters are transliterated
 * via the cocur/slugify «russian» ruleset.
 *
 * Validates: Requirements 21.2.
 */
class SlugService
{
    /**
     * Maximum slug length enforced by both make() and ensureUnique().
     */
    public const MAX_LENGTH = 100;

    /**
     * Fallback slug used when an input string slugifies to an empty value.
     */
    private const FALLBACK = 'item';

    private Slugify $slugify;

    public function __construct(?Slugify $slugify = null)
    {
        $this->slugify = $slugify ?? new Slugify();
        $this->slugify->activateRuleSet('russian');
    }

    /**
     * Build a slug from an arbitrary input string.
     *
     * The result is lower-case, contains only [a-z0-9-], is trimmed
     * of leading/trailing dashes, has consecutive dashes collapsed
     * and is truncated to MAX_LENGTH characters. If the result would
     * be empty (e.g. input was blank or contained only unsupported
     * characters), the literal "item" is returned instead.
     */
    public function make(string $input): string
    {
        $slug = $this->slugify->slugify($input);

        // Defensive: drop anything that slipped past slugify and is not
        // in the allowed character set [a-z0-9-].
        $slug = (string) preg_replace('/[^a-z0-9-]/', '', $slug);

        // Collapse runs of dashes and trim leading/trailing dashes so
        // the result always matches ^[a-z0-9-]+$ without empty groups.
        $slug = (string) preg_replace('/-+/', '-', $slug);
        $slug = trim($slug, '-');

        if ($slug === '') {
            return self::FALLBACK;
        }

        return $this->truncate($slug, self::MAX_LENGTH);
    }

    /**
     * Backward-compatible alias of {@see self::make()}.
     */
    public function generate(string $input): string
    {
        return $this->make($input);
    }

    /**
     * Ensure the given slug is unique within the given table's `slug`
     * column. If the slug is already taken (ignoring `$excludeId` if
     * provided), a numeric suffix `-2`, `-3`, ... is appended until a
     * free value is found. The returned slug never exceeds MAX_LENGTH
     * characters: the base part is truncated when necessary to make
     * room for the suffix.
     *
     * @param  string    $slug       Base slug previously produced by make().
     * @param  string    $table      Database table containing a `slug` column.
     * @param  int|null  $excludeId  Row id to skip when checking uniqueness
     *                               (useful when updating an existing record).
     */
    public function ensureUnique(string $slug, string $table, ?int $excludeId = null): string
    {
        if (! $this->existsInTable($slug, $table, $excludeId)) {
            return $slug;
        }

        $suffix = 2;
        while (true) {
            $candidate = $this->withNumericSuffix($slug, $suffix);
            if (! $this->existsInTable($candidate, $table, $excludeId)) {
                return $candidate;
            }
            $suffix++;
        }
    }

    private function existsInTable(string $slug, string $table, ?int $excludeId): bool
    {
        $query = DB::table($table)->where('slug', $slug);

        if ($excludeId !== null) {
            $query->where('id', '!=', $excludeId);
        }

        return $query->exists();
    }

    /**
     * Append "-{n}" to the base slug, truncating the base if necessary
     * so the final string still fits within MAX_LENGTH.
     */
    private function withNumericSuffix(string $base, int $suffix): string
    {
        $suffixStr = '-'.$suffix;
        $maxBaseLength = self::MAX_LENGTH - strlen($suffixStr);

        if ($maxBaseLength <= 0) {
            // Suffix alone exceeds the budget — extremely unlikely
            // for sane inputs, but keep behaviour deterministic.
            return substr($suffixStr, 0, self::MAX_LENGTH);
        }

        if (strlen($base) > $maxBaseLength) {
            $base = rtrim(substr($base, 0, $maxBaseLength), '-');
            if ($base === '') {
                $base = self::FALLBACK;
            }
        }

        return $base.$suffixStr;
    }

    private function truncate(string $slug, int $max): string
    {
        if (strlen($slug) <= $max) {
            return $slug;
        }

        $truncated = rtrim(substr($slug, 0, $max), '-');

        return $truncated === '' ? self::FALLBACK : $truncated;
    }
}
