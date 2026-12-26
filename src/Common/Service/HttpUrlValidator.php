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
    /** Reads the host of a valid URL. On some systems parse_url() changes the bytes of a non-ASCII host. */
    public static function host(string $url): string
    {
        return preg_match('#\Ahttps?://(?:[^/?\#@]*@)?(\[[^]]*]|[^:/?\#]*)#i', $url, $matches) === 1 ? $matches[1] : '';
    }

    /**
     * Accepts an absolute HTTP or HTTPS URL, including non-ASCII characters and underscores in the host.
     */
    public static function isValid(string $url): bool
    {
        if (preg_match('#\Ahttps?://(?:[^/?\#@]*@)?([^/?\#]*)#i', $url, $matches) !== 1) {
            return false;
        }

        // RFC 3986 section 3.2.3 allows only digits in the port, and also an empty port. The range is checked below.
        if (preg_match('/\A(?:\[[^]]*]|[^:]*)(?::[0-9]*)?\z/', $matches[1]) !== 1) {
            return false;
        }

        // Based on the RFC 3987 character ranges; malformed UTF-8 and C1 controls never match.
        if (preg_match('/\A[\x00-\x7F\x{A0}-\x{D7FF}\x{F900}-\x{FDCF}\x{FDF0}-\x{FFEF}\x{10000}-\x{10FFFF}]*\z/u', $url) !== 1) {
            return false;
        }

        // The host cannot hold spaces, invisible characters (except the joiners some scripts need), or fullwidth delimiters.
        if (preg_match('/(?![\x{200C}\x{200D}])[\p{Z}\p{C}\x{FF03}\x{FF05}\x{FF0F}\x{FF1A}\x{FF1F}\x{FF20}]/u', $matches[1]) === 1) {
            return false;
        }

        // FILTER_VALIDATE_URL knows only ASCII and rejects underscores, so check the same shape without them.
        // "x" is not a hex digit, so it cannot turn a malformed IPv6 host into a valid one.
        return filter_var(preg_replace('/[^\x00-\x7F]|_/u', 'x', $url), FILTER_VALIDATE_URL) !== false;
    }
}
