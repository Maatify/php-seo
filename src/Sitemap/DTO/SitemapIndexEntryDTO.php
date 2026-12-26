<?php

declare(strict_types=1);

namespace Maatify\Seo\Sitemap\DTO;

use Maatify\Seo\Exception\SeoInvalidArgumentException;
use Maatify\Seo\Sitemap\Mapper\SitemapUrlMapper;

final readonly class SitemapIndexEntryDTO implements \JsonSerializable
{
    public function __construct(
        public string $loc,
        public ?string $lastmod = null,
    ) {
        if (trim($this->loc) === '') {
            throw SeoInvalidArgumentException::emptyField('loc');
        }
        SitemapUrlMapper::toSitemapUrl($this->loc);
        if ($this->lastmod !== null && !SitemapUrlDTO::isValidLastmod($this->lastmod)) {
            throw SeoInvalidArgumentException::invalidValue('lastmod', 'must be YYYY-MM-DD or a full date and time with a time zone.');
        }
    }

    /**
     * @return array{loc: string, lastmod: ?string}
     */
    public function jsonSerialize(): array
    {
        return [
            'loc' => trim($this->loc),
            'lastmod' => $this->lastmod === null ? null : trim($this->lastmod),
        ];
    }
}
