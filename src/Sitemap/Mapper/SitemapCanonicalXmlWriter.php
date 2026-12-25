<?php

declare(strict_types=1);

namespace Maatify\Seo\Sitemap\Mapper;

use Maatify\Seo\Exception\SeoInvalidArgumentException;
use Maatify\Seo\Hreflang\Mapper\HreflangTagNormalizer;
use Maatify\Seo\Sitemap\DTO\SitemapAlternateUrlDTO;
use Maatify\Seo\Sitemap\DTO\SitemapImageDTO;
use Maatify\Seo\Sitemap\DTO\SitemapIndexEntryDTO;
use Maatify\Seo\Sitemap\DTO\SitemapNewsDTO;
use Maatify\Seo\Sitemap\DTO\SitemapUrlDTO;
use Maatify\Seo\Sitemap\DTO\SitemapVideoDTO;
use XMLWriter;

/** @internal */
final class SitemapCanonicalXmlWriter
{
    /**
     * @param array<mixed> $urls
     */
    public function renderUrlSet(array $urls): string
    {
        $writer = $this->createWriter();
        $normalizedUrls = [];
        $hasAlternates = false;
        $hasImages = false;
        $hasVideos = false;
        $hasNews = false;
        foreach ($urls as $url) {
            $normalizedUrl = $this->normalizeUrlEntry($url);
            if ($normalizedUrl['alternates'] !== []) {
                $hasAlternates = true;
            }
            if ($normalizedUrl['images'] !== []) {
                $hasImages = true;
            }
            if ($normalizedUrl['videos'] !== []) {
                $hasVideos = true;
            }
            if ($normalizedUrl['news'] !== []) {
                $hasNews = true;
            }
            $normalizedUrls[] = $normalizedUrl;
        }

        $writer->startElement('urlset');
        $writer->writeAttribute('xmlns', 'http://www.sitemaps.org/schemas/sitemap/0.9');
        if ($hasAlternates) {
            $writer->writeAttribute('xmlns:xhtml', 'http://www.w3.org/1999/xhtml');
        }
        if ($hasImages) {
            $writer->writeAttribute('xmlns:image', 'http://www.google.com/schemas/sitemap-image/1.1');
        }
        if ($hasVideos) {
            $writer->writeAttribute('xmlns:video', 'http://www.google.com/schemas/sitemap-video/1.1');
        }
        if ($hasNews) {
            $writer->writeAttribute('xmlns:news', 'http://www.google.com/schemas/sitemap-news/0.9');
        }

        foreach ($normalizedUrls as $url) {
            $this->writeUrlEntry($writer, $url, false);
        }

        $writer->endElement();
        $writer->endDocument();

        return $this->flushWriter($writer);
    }

    public function renderUrlEntry(mixed $url): string
    {
        $writer = $this->createWriter();
        $this->writeUrlEntry($writer, $this->normalizeUrlEntry($url), true);
        $writer->endDocument();

        return $this->flushWriter($writer);
    }

    /**
     * @param array<mixed> $entries
     */
    public function renderIndex(array $entries): string
    {
        $normalized = [];
        foreach ($entries as $entry) {
            $normalized[] = $this->normalizeIndexEntry($entry);
        }

        return $this->renderNormalizedIndex($normalized);
    }

    public function renderIndexEntry(mixed $entry): string
    {
        return $this->renderNormalizedIndexEntry($this->normalizeIndexEntry($entry));
    }

    /**
     * @param list<SitemapIndexEntryDTO> $entries
     */
    public function renderSharedIndex(array $entries): string
    {
        $normalized = [];
        foreach ($entries as $entry) {
            $normalized[] = $this->normalizeSharedIndexEntry($entry);
        }

        return $this->renderNormalizedIndex($normalized);
    }

    /**
     * @param list<array{loc: string, lastmod: ?string}> $entries
     */
    private function renderNormalizedIndex(array $entries): string
    {
        $writer = $this->createWriter();
        $writer->startElement('sitemapindex');
        $writer->writeAttribute('xmlns', 'http://www.sitemaps.org/schemas/sitemap/0.9');

        foreach ($entries as $entry) {
            $this->writeIndexEntry($writer, $entry);
        }

        $writer->endElement();
        $writer->endDocument();

        return $this->flushWriter($writer);
    }

    /**
     * @param array{loc: string, lastmod: ?string} $entry
     */
    private function renderNormalizedIndexEntry(array $entry): string
    {
        $writer = $this->createWriter();
        $this->writeIndexEntry($writer, $entry);
        $writer->endDocument();

        return $this->flushWriter($writer);
    }

    /**
     * @return array{loc: string, lastmod: ?string}
     */
    private function normalizeIndexEntry(mixed $sitemap): array
    {
        if (!is_array($sitemap)) {
            throw SeoInvalidArgumentException::emptyField('sitemap');
        }

        if (array_is_list($sitemap)) {
            throw SeoInvalidArgumentException::emptyField('sitemap');
        }

        $loc = $sitemap['loc'] ?? null;
        if (!is_scalar($loc) || trim((string) $loc) === '') {
            throw SeoInvalidArgumentException::emptyField('loc');
        }

        $normalizedLoc = trim((string) $loc);
        if (filter_var($normalizedLoc, FILTER_VALIDATE_URL) === false) {
            throw SeoInvalidArgumentException::invalidUrl($normalizedLoc);
        }

        return [
            'loc' => $normalizedLoc,
            'lastmod' => $this->nullableIndexArrayString($sitemap, 'lastmod'),
        ];
    }

    /**
     * @return array{loc: string, lastmod: ?string}
     */
    private function normalizeSharedIndexEntry(SitemapIndexEntryDTO $entry): array
    {
        return $this->normalizeIndexValues($entry->loc, $entry->lastmod);
    }

    /**
     * @return array{loc: string, lastmod: ?string}
     */
    private function normalizeIndexValues(string $loc, ?string $lastmod): array
    {
        return [
            'loc' => trim($loc),
            'lastmod' => $lastmod === null ? null : trim($lastmod),
        ];
    }

    /**
     * @param array<mixed> $sitemap
     */
    private function nullableIndexArrayString(array $sitemap, string $field): ?string
    {
        if (!array_key_exists($field, $sitemap) || $sitemap[$field] === null) {
            return null;
        }

        if (!is_scalar($sitemap[$field])) {
            throw SeoInvalidArgumentException::emptyField($field);
        }

        $value = trim((string) $sitemap[$field]);
        if ($value === '') {
            return null;
        }

        if (!SitemapUrlDTO::isValidLastmod($value)) {
            throw SeoInvalidArgumentException::emptyField($field);
        }

        return $value;
    }

    /**
     * @return array{loc: string, lastmod: ?string, changefreq: ?string, priority: ?float, alternates: list<array{hreflang: string, url: string}>, images: list<array{loc: string, title: ?string, caption: ?string, geoLocation: ?string, license: ?string}>, videos: list<array{thumbnailLoc: string, title: string, description: string, contentLoc: ?string, playerLoc: ?string, duration: ?int, publicationDate: ?string}>, news: list<array{publicationName: string, publicationLanguage: string, publicationDate: string, title: string, access: ?string, genres: ?string, keywords: ?string, stockTickers: ?string}>}
     */
    private function normalizeUrlEntry(mixed $url): array
    {
        if ($url instanceof SitemapUrlDTO) {
            return [
                'loc' => trim($url->loc),
                'lastmod' => $this->nullableNonEmptyString($url->lastmod),
                'changefreq' => $this->nullableNonEmptyString($url->changefreq),
                'priority' => $url->priority,
                'alternates' => $this->normalizeDtoAlternates($url->alternates),
                'images' => $this->normalizeDtoImages($url->images),
                'videos' => $this->normalizeDtoVideos($url->videos),
                'news' => $this->normalizeDtoNews($url->news),
            ];
        }

        if (!is_array($url)) {
            throw SeoInvalidArgumentException::emptyField('url');
        }

        $loc = $url['loc'] ?? null;
        if (!is_scalar($loc) || trim((string) $loc) === '') {
            throw SeoInvalidArgumentException::emptyField('loc');
        }

        $normalizedLoc = trim((string) $loc);
        if (filter_var($normalizedLoc, FILTER_VALIDATE_URL) === false) {
            throw SeoInvalidArgumentException::invalidUrl($normalizedLoc);
        }

        $lastmod = $this->nullableArrayString($url, 'lastmod');
        if ($lastmod !== null && !SitemapUrlDTO::isValidLastmod($lastmod)) {
            throw SeoInvalidArgumentException::emptyField('lastmod');
        }

        $changefreq = $this->nullableArrayString($url, 'changefreq');
        if ($changefreq !== null && !in_array($changefreq, SitemapUrlDTO::allowedChangefreqValues(), true)) {
            throw SeoInvalidArgumentException::emptyField('changefreq');
        }

        $priority = $this->nullableArrayFloat($url, 'priority');
        if ($priority !== null && (!is_finite($priority) || $priority < 0.0 || $priority > 1.0)) {
            throw SeoInvalidArgumentException::emptyField('priority');
        }

        return [
            'loc' => $normalizedLoc,
            'lastmod' => $lastmod,
            'changefreq' => $changefreq,
            'priority' => $priority,
            'alternates' => $this->normalizeArrayAlternates($url),
            'images' => $this->normalizeArrayImages($url),
            'videos' => $this->normalizeArrayVideos($url),
            'news' => $this->normalizeArrayNews($url),
        ];
    }

    /**
     * @param list<SitemapAlternateUrlDTO> $alternates
     * @return list<array{hreflang: string, url: string}>
     */
    private function normalizeDtoAlternates(array $alternates): array
    {
        $normalized = [];
        foreach ($alternates as $alternate) {
            $normalized[] = $this->normalizeAlternateValues($alternate->hreflang, $alternate->url);
        }

        return $normalized;
    }

    /**
     * @param list<SitemapImageDTO> $images
     * @return list<array{loc: string, title: ?string, caption: ?string, geoLocation: ?string, license: ?string}>
     */
    private function normalizeDtoImages(array $images): array
    {
        $normalized = [];
        foreach ($images as $image) {
            $normalized[] = $this->normalizeImageValues(
                $image->loc,
                $image->title,
                $image->caption,
                $image->geoLocation,
                $image->license,
            );
        }

        return $normalized;
    }

    /**
     * @param list<SitemapVideoDTO> $videos
     * @return list<array{thumbnailLoc: string, title: string, description: string, contentLoc: ?string, playerLoc: ?string, duration: ?int, publicationDate: ?string}>
     */
    private function normalizeDtoVideos(array $videos): array
    {
        $normalized = [];
        foreach ($videos as $video) {
            $normalized[] = $this->normalizeVideoValues(
                $video->thumbnailLoc,
                $video->title,
                $video->description,
                $video->contentLoc,
                $video->playerLoc,
                $video->duration,
                $video->publicationDate,
            );
        }

        return $normalized;
    }

    /**
     * @param list<SitemapNewsDTO> $news
     * @return list<array{publicationName: string, publicationLanguage: string, publicationDate: string, title: string, access: ?string, genres: ?string, keywords: ?string, stockTickers: ?string}>
     */
    private function normalizeDtoNews(array $news): array
    {
        $normalized = [];
        foreach ($news as $newsEntry) {
            $normalized[] = $this->normalizeNewsValues(
                $newsEntry->publicationName,
                $newsEntry->publicationLanguage,
                $newsEntry->publicationDate,
                $newsEntry->title,
                $newsEntry->access,
                $newsEntry->genres,
                $newsEntry->keywords,
                $newsEntry->stockTickers,
            );
        }

        return $normalized;
    }

    /**
     * @param array<mixed> $url
     * @return list<array{hreflang: string, url: string}>
     */
    private function normalizeArrayAlternates(array $url): array
    {
        if (!array_key_exists('alternates', $url) || $url['alternates'] === null) {
            return [];
        }

        if (!is_array($url['alternates']) || !$this->isListArray($url['alternates'])) {
            throw SeoInvalidArgumentException::emptyField('alternates');
        }

        $normalized = [];
        foreach ($url['alternates'] as $alternate) {
            if (!is_array($alternate) || $this->isListArray($alternate)) {
                throw SeoInvalidArgumentException::emptyField('alternates');
            }

            $hreflang = $alternate['hreflang'] ?? null;
            $alternateUrl = $alternate['url'] ?? null;
            if (!is_scalar($hreflang) || trim((string) $hreflang) === '') {
                throw SeoInvalidArgumentException::emptyField('hreflang');
            }
            if (!is_scalar($alternateUrl) || trim((string) $alternateUrl) === '') {
                throw SeoInvalidArgumentException::emptyField('url');
            }

            $normalized[] = $this->normalizeAlternateValues((string) $hreflang, (string) $alternateUrl);
        }

        return $normalized;
    }

    /**
     * @param array<mixed> $url
     * @return list<array{loc: string, title: ?string, caption: ?string, geoLocation: ?string, license: ?string}>
     */
    private function normalizeArrayImages(array $url): array
    {
        if (!array_key_exists('images', $url) || $url['images'] === null) {
            return [];
        }

        if (!is_array($url['images']) || !$this->isListArray($url['images'])) {
            throw SeoInvalidArgumentException::emptyField('images');
        }

        $normalized = [];
        foreach ($url['images'] as $image) {
            if (!is_array($image) || $this->isListArray($image)) {
                throw SeoInvalidArgumentException::emptyField('images');
            }

            $loc = $image['loc'] ?? null;
            if (!is_scalar($loc) || trim((string) $loc) === '') {
                throw SeoInvalidArgumentException::emptyField('loc');
            }

            $normalized[] = $this->normalizeImageValues(
                (string) $loc,
                $this->nullableArrayString($image, 'title'),
                $this->nullableArrayString($image, 'caption'),
                $this->nullableArrayString($image, 'geoLocation'),
                $this->nullableArrayString($image, 'license'),
            );
        }

        return $normalized;
    }

    /**
     * @param array<mixed> $url
     * @return list<array{thumbnailLoc: string, title: string, description: string, contentLoc: ?string, playerLoc: ?string, duration: ?int, publicationDate: ?string}>
     */
    private function normalizeArrayVideos(array $url): array
    {
        if (!array_key_exists('videos', $url) || $url['videos'] === null) {
            return [];
        }

        if (!is_array($url['videos']) || !$this->isListArray($url['videos'])) {
            throw SeoInvalidArgumentException::emptyField('videos');
        }

        $normalized = [];
        foreach ($url['videos'] as $video) {
            if (!is_array($video) || $this->isListArray($video)) {
                throw SeoInvalidArgumentException::emptyField('videos');
            }

            $thumbnailLoc = $video['thumbnailLoc'] ?? null;
            $title = $video['title'] ?? null;
            $description = $video['description'] ?? null;
            if (!is_scalar($thumbnailLoc) || trim((string) $thumbnailLoc) === '') {
                throw SeoInvalidArgumentException::emptyField('thumbnailLoc');
            }
            if (!is_scalar($title) || trim((string) $title) === '') {
                throw SeoInvalidArgumentException::emptyField('title');
            }
            if (!is_scalar($description) || trim((string) $description) === '') {
                throw SeoInvalidArgumentException::emptyField('description');
            }

            $normalized[] = $this->normalizeVideoValues(
                (string) $thumbnailLoc,
                (string) $title,
                (string) $description,
                $this->nullableArrayString($video, 'contentLoc'),
                $this->nullableArrayString($video, 'playerLoc'),
                $this->nullableArrayInt($video, 'duration'),
                $this->nullableArrayString($video, 'publicationDate'),
            );
        }

        return $normalized;
    }

    /**
     * @param array<mixed> $url
     * @return list<array{publicationName: string, publicationLanguage: string, publicationDate: string, title: string, access: ?string, genres: ?string, keywords: ?string, stockTickers: ?string}>
     */
    private function normalizeArrayNews(array $url): array
    {
        if (!array_key_exists('news', $url) || $url['news'] === null) {
            return [];
        }

        if (!is_array($url['news']) || !$this->isListArray($url['news'])) {
            throw SeoInvalidArgumentException::emptyField('news');
        }

        $normalized = [];
        foreach ($url['news'] as $newsEntry) {
            if (!is_array($newsEntry) || $this->isListArray($newsEntry)) {
                throw SeoInvalidArgumentException::emptyField('news');
            }

            $publicationName = $newsEntry['publicationName'] ?? null;
            $publicationLanguage = $newsEntry['publicationLanguage'] ?? null;
            $publicationDate = $newsEntry['publicationDate'] ?? null;
            $title = $newsEntry['title'] ?? null;
            if (!is_scalar($publicationName) || trim((string) $publicationName) === '') {
                throw SeoInvalidArgumentException::emptyField('publicationName');
            }
            if (!is_scalar($publicationLanguage) || trim((string) $publicationLanguage) === '') {
                throw SeoInvalidArgumentException::emptyField('publicationLanguage');
            }
            if (!is_scalar($publicationDate) || trim((string) $publicationDate) === '') {
                throw SeoInvalidArgumentException::emptyField('publicationDate');
            }
            if (!is_scalar($title) || trim((string) $title) === '') {
                throw SeoInvalidArgumentException::emptyField('title');
            }

            $normalized[] = $this->normalizeNewsValues(
                (string) $publicationName,
                (string) $publicationLanguage,
                (string) $publicationDate,
                (string) $title,
                $this->nullableArrayString($newsEntry, 'access'),
                $this->nullableArrayString($newsEntry, 'genres'),
                $this->nullableArrayString($newsEntry, 'keywords'),
                $this->nullableArrayString($newsEntry, 'stockTickers'),
            );
        }

        return $normalized;
    }

    /**
     * @return array{hreflang: string, url: string}
     */
    private function normalizeAlternateValues(string $hreflang, string $url): array
    {
        $hreflang = trim($hreflang);
        $url = trim($url);
        if ($hreflang === '') {
            throw SeoInvalidArgumentException::emptyField('hreflang');
        }
        if ($url === '') {
            throw SeoInvalidArgumentException::emptyField('url');
        }
        if (!HreflangTagNormalizer::isStrictDomainCompatible($hreflang)) {
            throw SeoInvalidArgumentException::emptyField('hreflang');
        }
        if (filter_var($url, FILTER_VALIDATE_URL) === false) {
            throw SeoInvalidArgumentException::invalidUrl($url);
        }

        return [
            'hreflang' => HreflangTagNormalizer::normalize($hreflang),
            'url' => $url,
        ];
    }

    /**
     * @return array{loc: string, title: ?string, caption: ?string, geoLocation: ?string, license: ?string}
     */
    private function normalizeImageValues(
        string $loc,
        ?string $title,
        ?string $caption,
        ?string $geoLocation,
        ?string $license,
    ): array {
        $loc = trim($loc);
        if ($loc === '') {
            throw SeoInvalidArgumentException::emptyField('loc');
        }
        if (filter_var($loc, FILTER_VALIDATE_URL) === false) {
            throw SeoInvalidArgumentException::invalidUrl($loc);
        }

        $license = $this->nullableNonEmptyString($license);
        if ($license !== null && filter_var($license, FILTER_VALIDATE_URL) === false) {
            throw SeoInvalidArgumentException::invalidUrl($license);
        }

        return [
            'loc' => $loc,
            'title' => $this->nullableNonEmptyString($title),
            'caption' => $this->nullableNonEmptyString($caption),
            'geoLocation' => $this->nullableNonEmptyString($geoLocation),
            'license' => $license,
        ];
    }

    /**
     * @return array{thumbnailLoc: string, title: string, description: string, contentLoc: ?string, playerLoc: ?string, duration: ?int, publicationDate: ?string}
     */
    private function normalizeVideoValues(
        string $thumbnailLoc,
        string $title,
        string $description,
        ?string $contentLoc,
        ?string $playerLoc,
        ?int $duration,
        ?string $publicationDate,
    ): array {
        $thumbnailLoc = trim($thumbnailLoc);
        if ($thumbnailLoc === '') {
            throw SeoInvalidArgumentException::emptyField('thumbnailLoc');
        }
        if (filter_var($thumbnailLoc, FILTER_VALIDATE_URL) === false) {
            throw SeoInvalidArgumentException::invalidUrl($thumbnailLoc);
        }

        $title = trim($title);
        if ($title === '') {
            throw SeoInvalidArgumentException::emptyField('title');
        }

        $description = trim($description);
        if ($description === '') {
            throw SeoInvalidArgumentException::emptyField('description');
        }

        $contentLoc = $this->nullableNonEmptyString($contentLoc);
        if ($contentLoc !== null && filter_var($contentLoc, FILTER_VALIDATE_URL) === false) {
            throw SeoInvalidArgumentException::invalidUrl($contentLoc);
        }

        $playerLoc = $this->nullableNonEmptyString($playerLoc);
        if ($playerLoc !== null && filter_var($playerLoc, FILTER_VALIDATE_URL) === false) {
            throw SeoInvalidArgumentException::invalidUrl($playerLoc);
        }

        if ($contentLoc === null && $playerLoc === null) {
            throw SeoInvalidArgumentException::emptyField('contentLoc');
        }

        if ($duration !== null && $duration <= 0) {
            throw SeoInvalidArgumentException::invalidValue('duration', 'must be greater than 0.');
        }

        $publicationDate = $this->nullableNonEmptyString($publicationDate);
        if ($publicationDate !== null && !self::isValidVideoPublicationDate($publicationDate)) {
            throw SeoInvalidArgumentException::emptyField('publicationDate');
        }

        return [
            'thumbnailLoc' => $thumbnailLoc,
            'title' => $title,
            'description' => $description,
            'contentLoc' => $contentLoc,
            'playerLoc' => $playerLoc,
            'duration' => $duration,
            'publicationDate' => $publicationDate,
        ];
    }

    /**
     * @return array{publicationName: string, publicationLanguage: string, publicationDate: string, title: string, access: ?string, genres: ?string, keywords: ?string, stockTickers: ?string}
     */
    private function normalizeNewsValues(
        string $publicationName,
        string $publicationLanguage,
        string $publicationDate,
        string $title,
        ?string $access,
        ?string $genres,
        ?string $keywords,
        ?string $stockTickers,
    ): array {
        $publicationName = trim($publicationName);
        if ($publicationName === '') {
            throw SeoInvalidArgumentException::emptyField('publicationName');
        }
        $publicationLanguage = trim($publicationLanguage);
        if ($publicationLanguage === '') {
            throw SeoInvalidArgumentException::emptyField('publicationLanguage');
        }
        $publicationDate = trim($publicationDate);
        if ($publicationDate === '') {
            throw SeoInvalidArgumentException::emptyField('publicationDate');
        }
        $title = trim($title);
        if ($title === '') {
            throw SeoInvalidArgumentException::emptyField('title');
        }

        return [
            'publicationName' => $publicationName,
            'publicationLanguage' => $publicationLanguage,
            'publicationDate' => $publicationDate,
            'title' => $title,
            'access' => $this->nullableNonEmptyString($access),
            'genres' => $this->nullableNonEmptyString($genres),
            'keywords' => $this->nullableNonEmptyString($keywords),
            'stockTickers' => $this->nullableNonEmptyString($stockTickers),
        ];
    }

    /**
     * @param array<mixed> $value
     */
    private function isListArray(array $value): bool
    {
        return array_is_list($value);
    }

    /**
     * @param array<mixed> $url
     */
    private function nullableArrayString(array $url, string $field): ?string
    {
        if (!array_key_exists($field, $url) || $url[$field] === null) {
            return null;
        }

        if (!is_scalar($url[$field])) {
            throw SeoInvalidArgumentException::emptyField($field);
        }

        return $this->nullableNonEmptyString((string) $url[$field]);
    }

    /**
     * @param array<mixed> $url
     */
    private function nullableArrayFloat(array $url, string $field): ?float
    {
        if (!array_key_exists($field, $url) || $url[$field] === null || $url[$field] === '') {
            return null;
        }

        if (!is_int($url[$field]) && !is_float($url[$field]) && !is_string($url[$field])) {
            throw SeoInvalidArgumentException::emptyField($field);
        }

        if (!is_numeric($url[$field])) {
            throw SeoInvalidArgumentException::emptyField($field);
        }

        return (float) $url[$field];
    }

    /**
     * @param array<mixed> $url
     */
    private function nullableArrayInt(array $url, string $field): ?int
    {
        if (!array_key_exists($field, $url) || $url[$field] === null || $url[$field] === '') {
            return null;
        }

        if (!is_int($url[$field]) && !is_string($url[$field])) {
            throw SeoInvalidArgumentException::emptyField($field);
        }

        if (filter_var($url[$field], FILTER_VALIDATE_INT) === false) {
            throw SeoInvalidArgumentException::emptyField($field);
        }

        return (int) $url[$field];
    }

    private function nullableNonEmptyString(?string $value): ?string
    {
        if ($value === null || trim($value) === '') {
            return null;
        }

        return trim($value);
    }

    private static function isValidVideoPublicationDate(string $value): bool
    {
        return preg_match('/\.\d+(?:Z|[+-]\d{2}:\d{2})\z/', $value) !== 1
            && SitemapUrlDTO::isValidLastmod($value);
    }

    /**
     * @param array{loc: string, lastmod: ?string, changefreq: ?string, priority: ?float, alternates: list<array{hreflang: string, url: string}>, images: list<array{loc: string, title: ?string, caption: ?string, geoLocation: ?string, license: ?string}>, videos: list<array{thumbnailLoc: string, title: string, description: string, contentLoc: ?string, playerLoc: ?string, duration: ?int, publicationDate: ?string}>, news: list<array{publicationName: string, publicationLanguage: string, publicationDate: string, title: string, access: ?string, genres: ?string, keywords: ?string, stockTickers: ?string}>} $url
     */
    private function writeUrlEntry(XMLWriter $writer, array $url, bool $declareAlternateNamespace): void
    {
        $writer->startElement('url');
        if ($declareAlternateNamespace && $url['alternates'] !== []) {
            $writer->writeAttribute('xmlns:xhtml', 'http://www.w3.org/1999/xhtml');
        }
        if ($declareAlternateNamespace && $url['images'] !== []) {
            $writer->writeAttribute('xmlns:image', 'http://www.google.com/schemas/sitemap-image/1.1');
        }
        if ($declareAlternateNamespace && $url['videos'] !== []) {
            $writer->writeAttribute('xmlns:video', 'http://www.google.com/schemas/sitemap-video/1.1');
        }
        if ($declareAlternateNamespace && $url['news'] !== []) {
            $writer->writeAttribute('xmlns:news', 'http://www.google.com/schemas/sitemap-news/0.9');
        }
        $this->writeTextElement($writer, 'loc', $url['loc']);

        if ($url['lastmod'] !== null) {
            $this->writeTextElement($writer, 'lastmod', $url['lastmod']);
        }
        if ($url['changefreq'] !== null) {
            $this->writeTextElement($writer, 'changefreq', $url['changefreq']);
        }
        if ($url['priority'] !== null) {
            $this->writeTextElement($writer, 'priority', number_format($url['priority'], 1, '.', ''));
        }
        foreach ($url['alternates'] as $alternate) {
            $writer->startElement('xhtml:link');
            $writer->writeAttribute('rel', 'alternate');
            $writer->writeAttribute('hreflang', $alternate['hreflang']);
            $writer->writeAttribute('href', $alternate['url']);
            $writer->endElement();
        }
        foreach ($url['images'] as $image) {
            $writer->startElement('image:image');
            $this->writeTextElement($writer, 'image:loc', $image['loc']);
            if ($image['title'] !== null) {
                $this->writeTextElement($writer, 'image:title', $image['title']);
            }
            if ($image['caption'] !== null) {
                $this->writeTextElement($writer, 'image:caption', $image['caption']);
            }
            if ($image['geoLocation'] !== null) {
                $this->writeTextElement($writer, 'image:geo_location', $image['geoLocation']);
            }
            if ($image['license'] !== null) {
                $this->writeTextElement($writer, 'image:license', $image['license']);
            }
            $writer->endElement();
        }
        foreach ($url['videos'] as $video) {
            $writer->startElement('video:video');
            $this->writeTextElement($writer, 'video:thumbnail_loc', $video['thumbnailLoc']);
            $this->writeTextElement($writer, 'video:title', $video['title']);
            $this->writeTextElement($writer, 'video:description', $video['description']);
            if ($video['contentLoc'] !== null) {
                $this->writeTextElement($writer, 'video:content_loc', $video['contentLoc']);
            }
            if ($video['playerLoc'] !== null) {
                $this->writeTextElement($writer, 'video:player_loc', $video['playerLoc']);
            }
            if ($video['duration'] !== null) {
                $this->writeTextElement($writer, 'video:duration', (string) $video['duration']);
            }
            if ($video['publicationDate'] !== null) {
                $this->writeTextElement($writer, 'video:publication_date', $video['publicationDate']);
            }
            $writer->endElement();
        }
        foreach ($url['news'] as $newsEntry) {
            $writer->startElement('news:news');
            $writer->startElement('news:publication');
            $this->writeTextElement($writer, 'news:name', $newsEntry['publicationName']);
            $this->writeTextElement($writer, 'news:language', $newsEntry['publicationLanguage']);
            $writer->endElement();
            $this->writeTextElement($writer, 'news:publication_date', $newsEntry['publicationDate']);
            $this->writeTextElement($writer, 'news:title', $newsEntry['title']);
            if ($newsEntry['access'] !== null) {
                $this->writeTextElement($writer, 'news:access', $newsEntry['access']);
            }
            if ($newsEntry['genres'] !== null) {
                $this->writeTextElement($writer, 'news:genres', $newsEntry['genres']);
            }
            if ($newsEntry['keywords'] !== null) {
                $this->writeTextElement($writer, 'news:keywords', $newsEntry['keywords']);
            }
            if ($newsEntry['stockTickers'] !== null) {
                $this->writeTextElement($writer, 'news:stock_tickers', $newsEntry['stockTickers']);
            }
            $writer->endElement();
        }

        $writer->endElement();
    }

    /**
     * @param array{loc: string, lastmod: ?string} $entry
     */
    private function writeIndexEntry(XMLWriter $writer, array $entry): void
    {
        $writer->startElement('sitemap');
        $this->writeTextElement($writer, 'loc', $entry['loc']);

        if ($entry['lastmod'] !== null) {
            $this->writeTextElement($writer, 'lastmod', $entry['lastmod']);
        }

        $writer->endElement();
    }

    private function writeTextElement(XMLWriter $writer, string $name, string $value): void
    {
        // XMLWriter escapes markup but writes characters that XML 1.0 forbids, which makes the whole document unreadable.
        if (preg_match('/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u', $value) !== 0) {
            throw SeoInvalidArgumentException::invalidValue($name, 'must be valid UTF-8 and contain only characters allowed in XML 1.0.');
        }

        $writer->writeElement($name, $value);
    }

    private function createWriter(): XMLWriter
    {
        $writer = new XMLWriter();
        $writer->openMemory();
        $writer->startDocument('1.0', 'UTF-8');

        return $writer;
    }

    private function flushWriter(XMLWriter $writer): string
    {
        $xml = $writer->outputMemory();
        if ($xml === '') {
            throw SeoInvalidArgumentException::emptyField('xml');
        }

        return $xml;
    }
}
