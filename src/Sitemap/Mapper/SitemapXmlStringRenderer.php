<?php

declare(strict_types=1);

namespace Maatify\Seo\Sitemap\Mapper;

use Maatify\Seo\Exception\SeoInvalidArgumentException;

final readonly class SitemapXmlStringRenderer
{
    /**
     * @param array<mixed> $urls At least one entry, because the Sitemap schema does not allow an empty `urlset`.
     * @throws SeoInvalidArgumentException
     */
    public function renderUrlSet(array $urls): string
    {
        if ($urls === []) {
            throw SeoInvalidArgumentException::emptyField('urls');
        }

        return (new SitemapCanonicalXmlWriter())->renderUrlSet($urls);
    }

    public function renderUrlEntry(mixed $url): string
    {
        return (new SitemapCanonicalXmlWriter())->renderUrlEntry($url);
    }
}
