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
        // One iterator for each open level. A recursive call for each level could reach the nesting limit of Xdebug.
        $levels = [new \ArrayIterator($value)];
        while ($levels !== []) {
            $level = $levels[array_key_last($levels)];
            if (!$level->valid()) {
                array_pop($levels);
                continue;
            }

            $item = $level->current();
            $level->next();
            if (is_array($item)) {
                if (count($levels) === self::MAX_LEVELS) {
                    return true;
                }

                $levels[] = new \ArrayIterator($item);
            }
        }

        return false;
    }
}
