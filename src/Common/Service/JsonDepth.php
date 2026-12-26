<?php

declare(strict_types=1);

namespace Maatify\Seo\Common\Service;

/** @internal */
final class JsonDepth
{
    /** The default depth of json_encode(). */
    public const MAX_LEVELS = 512;

    /**
     * Whether the array has more levels than json_encode() writes by default. An array that contains itself through a
     * PHP reference has no end, so it is always too deep. PHP offers no reliable way to find such a reference.
     *
     * @param array<array-key, mixed> $value
     */
    public static function isTooDeep(array $value): bool
    {
        // One generator for each open level. A recursive call for each level could reach the nesting limit of Xdebug,
        // and an ArrayIterator would hold a copy of each level.
        $levels = [self::arraysIn($value)];
        while ($levels !== []) {
            $level = $levels[array_key_last($levels)];
            if (!$level->valid()) {
                array_pop($levels);
                continue;
            }

            if (count($levels) === self::MAX_LEVELS) {
                return true;
            }

            $item = $level->current();
            $level->next();
            $levels[] = self::arraysIn($item);
        }

        return false;
    }

    /**
     * @param array<array-key, mixed> $value
     * @return \Generator<int, array<array-key, mixed>>
     */
    private static function arraysIn(array $value): \Generator
    {
        foreach ($value as $item) {
            if (is_array($item)) {
                yield $item;
            }
        }
    }
}
