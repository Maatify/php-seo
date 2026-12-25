<?php

declare(strict_types=1);

namespace Maatify\Seo\Common\Service;

use Maatify\Seo\Exception\SeoInvalidArgumentException;

/**
 * Writes page and file URLs for outputs that allow only ASCII.
 *
 * @internal
 */
final class HttpUrlEncoder
{
    /**
     * Percent-encodes the non-ASCII characters of an absolute HTTP or HTTPS URL.
     *
     * @throws SeoInvalidArgumentException when the URL is invalid or its host is not ASCII
     */
    public static function toAscii(string $url): string
    {
        if (!HttpUrlValidator::isValid($url)) {
            throw SeoInvalidArgumentException::invalidUrl($url);
        }

        if (preg_match('#\A[^:]+://(?:[^/?\#@]*@)?+[^/?\#]*[^\x00-\x7F/?\#]#', $url) === 1) {
            throw SeoInvalidArgumentException::invalidUrl($url, 'a non-ASCII host must be given in its Punycode (xn--) form.');
        }

        return self::encode('/[^\x00-\x7F]+/', $url);
    }

    /**
     * Returns the URL as the `<url>` part of an HTTP Link header, where `>` would end it early.
     *
     * @throws SeoInvalidArgumentException when the URL is invalid or its host is not ASCII
     */
    public static function toLinkHeaderTarget(string $url): string
    {
        return '<' . self::encode('/[\x00-\x20\x7F<>"]+/', self::toAscii($url)) . '>';
    }

    private static function encode(string $pattern, string $url): string
    {
        return (string) preg_replace_callback(
            $pattern,
            static fn(array $matches): string => rawurlencode($matches[0]),
            $url,
        );
    }
}
