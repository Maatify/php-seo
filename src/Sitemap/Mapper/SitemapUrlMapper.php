<?php

declare(strict_types=1);

namespace Maatify\Seo\Sitemap\Mapper;

use Maatify\Seo\Common\Service\HttpUrlEncoder;
use Maatify\Seo\Exception\SeoInvalidArgumentException;

/** @internal */
final class SitemapUrlMapper
{
    /**
     * Returns the URL as the Sitemaps protocol expects it: non-ASCII characters percent-encoded.
     *
     * @throws SeoInvalidArgumentException when the URL is invalid or its host is not ASCII
     */
    public static function toSitemapUrl(string $url): string
    {
        return HttpUrlEncoder::toAscii($url);
    }
}
