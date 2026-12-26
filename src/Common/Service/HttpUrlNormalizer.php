<?php

declare(strict_types=1);

namespace Maatify\Seo\Common\Service;

/**
 * Applies the RFC 3986 section 6.2 rules, so that equivalent URLs compare as equal.
 *
 * @internal
 */
final class HttpUrlNormalizer
{
    /** Returns the form of a valid HTTP or HTTPS URL to compare, without its userinfo. It is not meant for output. */
    public static function normalize(string $url): string
    {
        if (preg_match('#\A(https?)://(?:[^/?\#@]*@)?(\[[^]]*]|[^:/?\#]*)(?::([^/?\#]*))?([^?\#]*)(.*)\z#is', $url, $parts) !== 1) {
            return $url;
        }

        $scheme = strtolower($parts[1]);
        $port = $parts[3] === '' ? '' : (string) (int) $parts[3];
        $isDefaultPort = $port === '' || $port === ($scheme === 'http' ? '80' : '443');

        return $scheme . '://' . strtolower($parts[2]) . ($isDefaultPort ? '' : ':' . $port) . self::path($parts[4]) . self::percentEncoding($parts[5]);
    }

    /** Applies the percent-encoding and dot-segment rules to a path. */
    public static function path(string $path): string
    {
        $path = self::percentEncoding($path);

        $segments = [];
        $inputSegments = explode('/', str_starts_with($path, '/') ? substr($path, 1) : $path);
        foreach ($inputSegments as $segment) {
            if ($segment === '..') {
                array_pop($segments);
            } elseif ($segment !== '.') {
                $segments[] = $segment;
            }
        }
        if (in_array(end($inputSegments), ['.', '..'], true)) {
            $segments[] = '';
        }

        return '/' . implode('/', $segments);
    }

    private static function percentEncoding(string $value): string
    {
        return (string) preg_replace_callback(
            '/%[0-9A-Fa-f]{2}|[^\x00-\x7F]+/',
            static fn(array $matches): string => rawurlencode(rawurldecode($matches[0])),
            $value,
        );
    }
}
