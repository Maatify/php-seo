<?php

declare(strict_types=1);

namespace Maatify\Seo\Validation\Service;

/** @internal */
final class CharacterCounter
{
    /**
     * Counts Unicode code points in UTF-8 text without requiring the mbstring extension.
     */
    public static function count(string $value): int
    {
        // Every code point has exactly one byte that is not a continuation byte.
        return strlen((string) preg_replace('/[\x80-\xBF]+/', '', $value));
    }
}
