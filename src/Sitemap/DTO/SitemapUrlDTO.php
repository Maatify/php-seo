<?php

declare(strict_types=1);

namespace Maatify\Seo\Sitemap\DTO;

use Maatify\Seo\Exception\SeoInvalidArgumentException;
use Maatify\Seo\Sitemap\Mapper\SitemapUrlMapper;

final readonly class SitemapUrlDTO implements \JsonSerializable
{
    /** @var list<SitemapAlternateUrlDTO> */
    public array $alternates;

    /** @var list<SitemapImageDTO> */
    public array $images;

    /** @var list<SitemapVideoDTO> */
    public array $videos;

    /** @var list<SitemapNewsDTO> */
    public array $news;

    /**
     * @param array<mixed> $alternates
     * @param array<mixed> $images
     * @param array<mixed> $videos
     * @param array<mixed> $news
     */
    public function __construct(
        public string $loc,
        public ?string $lastmod = null,
        public ?string $changefreq = null,
        public ?float $priority = null,
        array $alternates = [],
        array $images = [],
        array $videos = [],
        array $news = [],
    ) {
        if (trim($this->loc) === '') {
            throw SeoInvalidArgumentException::emptyField('loc');
        }
        SitemapUrlMapper::toSitemapUrl($this->loc);
        if ($this->lastmod !== null && !self::isValidLastmod($this->lastmod)) {
            throw SeoInvalidArgumentException::invalidValue('lastmod', 'must be YYYY-MM-DD or a full date and time with a time zone.');
        }
        if ($this->changefreq !== null && !in_array($this->changefreq, self::allowedChangefreqValues(), true)) {
            throw SeoInvalidArgumentException::invalidValue('changefreq', 'must be always, hourly, daily, weekly, monthly, yearly, or never.');
        }
        if ($this->priority !== null && (!is_finite($this->priority) || $this->priority < 0.0 || $this->priority > 1.0)) {
            throw SeoInvalidArgumentException::invalidValue('priority', 'must be from 0.0 to 1.0.');
        }

        $validAlternates = [];
        foreach ($alternates as $alternate) {
            if (!$alternate instanceof SitemapAlternateUrlDTO) {
                throw SeoInvalidArgumentException::invalidValue('alternates', 'must contain only SitemapAlternateUrlDTO objects.');
            }

            $validAlternates[] = $alternate;
        }

        $this->alternates = $validAlternates;

        $validImages = [];
        foreach ($images as $image) {
            if (!$image instanceof SitemapImageDTO) {
                throw SeoInvalidArgumentException::invalidValue('images', 'must contain only SitemapImageDTO objects.');
            }

            $validImages[] = $image;
        }

        $this->images = $validImages;

        $validVideos = [];
        foreach ($videos as $video) {
            if (!$video instanceof SitemapVideoDTO) {
                throw SeoInvalidArgumentException::invalidValue('videos', 'must contain only SitemapVideoDTO objects.');
            }

            $validVideos[] = $video;
        }

        $this->videos = $validVideos;

        $validNews = [];
        foreach ($news as $newsEntry) {
            if (!$newsEntry instanceof SitemapNewsDTO) {
                throw SeoInvalidArgumentException::invalidValue('news', 'must contain only SitemapNewsDTO objects.');
            }

            $validNews[] = $newsEntry;
        }

        $this->news = $validNews;
    }

    public static function isValidLastmod(string $lastmod): bool
    {
        $value = trim($lastmod);
        if ($value === '') {
            return false;
        }

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) === 1) {
            $parts = explode('-', $value);

            return checkdate((int) $parts[1], (int) $parts[2], (int) $parts[0]);
        }

        if (preg_match('/\A(\d{4}-\d{2}-\d{2})T(\d{2}):(\d{2}):(\d{2})(?:\.(\d+))?(Z|[+-]\d{2}:\d{2})\z/', $value, $matches) !== 1) {
            return false;
        }

        $dateParts = explode('-', $matches[1]);
        if (!checkdate((int) $dateParts[1], (int) $dateParts[2], (int) $dateParts[0])) {
            return false;
        }

        $timezoneToken = (string) $matches[6];
        if (!self::isValidTimezone($timezoneToken)) {
            return false;
        }
        $timezone = $timezoneToken === 'Z' ? '+00:00' : $timezoneToken;
        $parsed = \DateTimeImmutable::createFromFormat(
            '!Y-m-d\\TH:i:sP',
            $matches[1] . 'T' . $matches[2] . ':' . $matches[3] . ':' . $matches[4] . $timezone,
        );
        $errors = \DateTimeImmutable::getLastErrors();

        return $parsed instanceof \DateTimeImmutable
            && ($errors === false || ($errors['warning_count'] === 0 && $errors['error_count'] === 0));
    }

    /**
     * @return list<string>
     */
    public static function allowedChangefreqValues(): array
    {
        return ['always', 'hourly', 'daily', 'weekly', 'monthly', 'yearly', 'never'];
    }

    private static function isValidTimezone(string $timezone): bool
    {
        if ($timezone === 'Z') {
            return true;
        }

        if (preg_match('/\A[+-](\d{2}):(\d{2})\z/', $timezone, $matches) !== 1) {
            return false;
        }

        // XML Schema limits a time zone offset to 14:00.
        return ((int) $matches[1] <= 13 && (int) $matches[2] <= 59) || ($matches[1] === '14' && $matches[2] === '00');
    }

    /**
     * @return array{loc: string, lastmod: ?string, changefreq: ?string, priority: ?float, alternates: list<array{hreflang: string, url: string}>, images: list<array{loc: string, title: ?string, caption: ?string, geoLocation: ?string, license: ?string}>, videos: list<array{thumbnailLoc: string, title: string, description: string, contentLoc: ?string, playerLoc: ?string, duration: ?int, publicationDate: ?string, expirationDate: ?string, rating: ?float, viewCount: ?int, familyFriendly: ?bool, countries: list<string>, countryRelationship: string, platforms: list<string>, platformRelationship: string, requiresSubscription: ?bool, uploader: ?string, uploaderInfo: ?string, live: ?bool, tags: list<string>}>, news: list<array{publicationName: string, publicationLanguage: string, publicationDate: string, title: string, access: ?string, genres: ?string, keywords: ?string, stockTickers: ?string}>}
     */
    public function jsonSerialize(): array
    {
        $alternates = [];
        foreach ($this->alternates as $alternate) {
            $alternates[] = $alternate->jsonSerialize();
        }
        $images = [];
        foreach ($this->images as $image) {
            $images[] = $image->jsonSerialize();
        }
        $videos = [];
        foreach ($this->videos as $video) {
            $videos[] = $video->jsonSerialize();
        }
        $news = [];
        foreach ($this->news as $newsEntry) {
            $news[] = $newsEntry->jsonSerialize();
        }

        return [
            'loc' => trim($this->loc),
            'lastmod' => $this->lastmod === null ? null : trim($this->lastmod),
            'changefreq' => $this->changefreq,
            'priority' => $this->priority,
            'alternates' => $alternates,
            'images' => $images,
            'videos' => $videos,
            'news' => $news,
        ];
    }
}
