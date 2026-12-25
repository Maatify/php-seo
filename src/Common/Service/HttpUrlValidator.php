<?php

declare(strict_types=1);

namespace Maatify\Seo\Common\Service;

/**
 * The one rule for page and file URLs that the package outputs.
 *
 * @internal
 */
final class HttpUrlValidator
{
    /**
     * Accepts an absolute HTTP or HTTPS URL, including non-ASCII characters and underscores in the host.
     */
    public static function isValid(string $url): bool
    {
        if (preg_match('#\Ahttps?://(?:[^/?\#@]*@)?([^/?\#]*)#i', $url, $matches) !== 1) {
            return false;
        }

        // Non-ASCII characters that RFC 3987 allows; malformed UTF-8 never matches.
        if (preg_match('/\A[\x00-\x7F\x{A0}-\x{D7FF}\x{F900}-\x{FDCF}\x{FDF0}-\x{FFEF}\x{10000}-\x{10FFFF}]*\z/u', $url) !== 1) {
            return false;
        }

        // The host cannot hold spaces or invisible characters, except the joiners some scripts need.
        if (preg_match('/(?![\x{200C}\x{200D}])[\p{Z}\p{C}]/u', $matches[1]) === 1) {
            return false;
        }

        // FILTER_VALIDATE_URL knows only ASCII and rejects underscores, so check the same shape without them.
        return filter_var(preg_replace('/[^\x00-\x7F]|_/u', 'a', $url), FILTER_VALIDATE_URL) !== false;
    }
}
