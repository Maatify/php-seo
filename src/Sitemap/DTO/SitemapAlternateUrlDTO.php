<?php

declare(strict_types=1);

namespace Maatify\Seo\Sitemap\DTO;

use Maatify\Seo\Exception\SeoInvalidArgumentException;
use Maatify\Seo\Hreflang\Mapper\HreflangTagNormalizer;
use Maatify\Seo\Sitemap\Mapper\SitemapUrlMapper;

final readonly class SitemapAlternateUrlDTO implements \JsonSerializable
{
    public function __construct(
        public string $hreflang,
        public string $url,
    ) {
        if (trim($this->hreflang) === '') {
            throw SeoInvalidArgumentException::emptyField('hreflang');
        }
        if (!self::isValidHreflang($this->hreflang)) {
            throw SeoInvalidArgumentException::invalidValue('hreflang', 'must be a language code such as en, en-US, or x-default.');
        }
        if (trim($this->url) === '') {
            throw SeoInvalidArgumentException::emptyField('url');
        }
        SitemapUrlMapper::toSitemapUrl($this->url);
    }

    /**
     * @return array{hreflang: string, url: string}
     */
    public function jsonSerialize(): array
    {
        return [
            'hreflang' => HreflangTagNormalizer::normalize($this->hreflang),
            'url' => trim($this->url),
        ];
    }

    private static function isValidHreflang(string $hreflang): bool
    {
        return HreflangTagNormalizer::isStrictDomainCompatible($hreflang);
    }
}
