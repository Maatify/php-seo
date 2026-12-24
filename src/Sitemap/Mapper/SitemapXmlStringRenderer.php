<?php

declare(strict_types=1);

namespace Maatify\Seo\Sitemap\Mapper;

final readonly class SitemapXmlStringRenderer
{
    /**
     * @param array<mixed> $urls
     */
    public function renderUrlSet(array $urls): string
    {
        return (new SitemapCanonicalXmlWriter())->renderUrlSet($urls);
    }

    public function renderUrlEntry(mixed $url): string
    {
        return (new SitemapCanonicalXmlWriter())->renderUrlEntry($url);
    }
}
