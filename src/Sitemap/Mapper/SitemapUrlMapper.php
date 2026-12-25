<?php

declare(strict_types=1);

namespace Maatify\Seo\Sitemap\Mapper;

use Maatify\Seo\Common\Service\HttpUrlValidator;
use Maatify\Seo\Exception\SeoInvalidArgumentException;

/** @internal */
final class SitemapUrlMapper
{
    /**
     * Returns the URL as the Sitemaps protocol expects it: non-ASCII characters percent-encoded.
     *
     * @throws SeoInvalidArgumentException when the URL is invalid or its host is not ASCII
     */
    public static function toSitemapUrl(string $url, string $field): string
    {
        if (!HttpUrlValidator::isValid($url)) {
            throw SeoInvalidArgumentException::invalidUrl($url);
        }

        if (preg_match('#\A[^:]+://[^/?\#]*[^\x00-\x7F/?\#]#', $url) === 1) {
            throw SeoInvalidArgumentException::invalidValue($field, 'a non-ASCII host must be given in its Punycode (xn--) form.');
        }

        return (string) preg_replace_callback(
            '/[^\x00-\x7F]+/',
            static fn(array $matches): string => rawurlencode($matches[0]),
            $url,
        );
    }
}
