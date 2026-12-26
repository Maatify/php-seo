<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use Maatify\Seo\Common\Service\HttpUrlValidator;
use Maatify\Seo\Exception\SeoErrorCode;
use Maatify\Seo\Exception\SeoInvalidArgumentException;
use Maatify\Seo\Hreflang\DTO\HreflangLinkDTO;
use Maatify\Seo\Robots\DTO\RobotsTxtDTO;
use Maatify\Seo\Sitemap\DTO\SitemapAlternateUrlDTO;
use Maatify\Seo\Sitemap\DTO\SitemapImageDTO;
use Maatify\Seo\Sitemap\DTO\SitemapIndexEntryDTO;
use Maatify\Seo\Sitemap\DTO\SitemapUrlDTO;
use Maatify\Seo\Sitemap\DTO\SitemapVideoDTO;
use Maatify\Seo\Sitemap\Mapper\SitemapIndexXmlStringRenderer;
use Maatify\Seo\Sitemap\Mapper\SitemapXmlStringRenderer;
use Maatify\Seo\Validation\Service\SeoMetaValidator;

function unicodeUrlAssertSame(string $label, mixed $expected, mixed $actual): void
{
    if ($expected !== $actual) {
        throw new RuntimeException(sprintf('Assertion failed: %s. Expected %s, got %s.', $label, var_export($expected, true), var_export($actual, true)));
    }
}

/** Returns the error code, or null when the surface accepts the URL. */
function unicodeUrlErrorCode(callable $surface, string $url): ?int
{
    try {
        $surface($url);
    } catch (SeoInvalidArgumentException $exception) {
        return $exception->getCode();
    }

    return null;
}

$htmlAndRobots = [
    'hreflang' => static fn(string $url) => new HreflangLinkDTO('ar', $url),
    'robots Sitemap' => static fn(string $url) => new RobotsTxtDTO(sitemaps: [$url]),
];
$sitemap = [
    'sitemap loc' => static fn(string $url) => new SitemapUrlDTO($url),
    'sitemap index loc' => static fn(string $url) => new SitemapIndexEntryDTO($url),
    'sitemap alternate' => static fn(string $url) => new SitemapAlternateUrlDTO('ar', $url),
    'image loc' => static fn(string $url) => new SitemapImageDTO($url),
    'image license' => static fn(string $url) => new SitemapImageDTO('https://example.com/a.jpg', license: $url),
    'video thumbnail' => static fn(string $url) => new SitemapVideoDTO($url, 'Title', 'Description', 'https://example.com/v.mp4'),
    'video content' => static fn(string $url) => new SitemapVideoDTO('https://example.com/t.jpg', 'Title', 'Description', $url),
    'video player' => static fn(string $url) => new SitemapVideoDTO('https://example.com/t.jpg', 'Title', 'Description', null, $url),
    'raw sitemap loc' => static fn(string $url) => (new SitemapXmlStringRenderer())->renderUrlset([['loc' => $url]]),
    'raw sitemap index loc' => static fn(string $url) => (new SitemapIndexXmlStringRenderer())->renderIndex([['loc' => $url]]),
];
foreach (['8x', '0_1', '0مور', '+8', '-1', '99999'] as $port) {
    foreach (["https://example.com:{$port}/a", "https://[::1]:{$port}/a", "https://user:pass@example.com:{$port}/a"] as $url) {
        unicodeUrlAssertSame("port {$port} is not a port in {$url}", false, HttpUrlValidator::isValid($url));
    }
}
foreach (['', ':', ':0', ':80', ':65535'] as $port) {
    foreach (["https://example.com{$port}/a", "https://[::1]{$port}/a", "https://user:pass@example.com{$port}/a:b", "https://مثال.example{$port}?a:b"] as $url) {
        unicodeUrlAssertSame("{$url} is valid", true, HttpUrlValidator::isValid($url));
    }
}

$isCanonicalValid = static fn(string $url): bool => SeoMetaValidator::validate([
    'title' => 'A valid page title',
    'description' => 'A description that is long enough to stay above the default lower limit.',
    'canonical' => $url,
])->isValid;

$accepted = [
    'https://example.com/ar/منتج?لون=أحمر#وصف',
    'https://my_host.example.com/',
    'HTTP://example.com:8080/?filter[color]=red',
    'https://user:pass@example.com/',
    'https://[::1]/page',
];
$rejected = [
    'mailto:a@b.com',
    'ftp://example.com/file',
    'javascript://example.com/%0aalert(1)',
    '/relative',
    'https://',
    'https:///path',
    'https://example.com/a b',
    "https://example.com/\xff",
    "https://example.com/\u{85}",
    "https://exam\u{a0}ple.com/",
    "https://exam\u{ad}ple.com/",
    'https://example.com:99999/',
    'https://[::_1]/',
    "https://[\u{e9}::1]/",
    "https://example.com\u{ff0f}page",
];
foreach ([...$htmlAndRobots, ...$sitemap] as $name => $surface) {
    foreach ($accepted as $url) {
        unicodeUrlAssertSame($name . ' accepts ' . $url, null, unicodeUrlErrorCode($surface, $url));
    }
    foreach ($rejected as $url) {
        unicodeUrlAssertSame($name . ' rejects ' . json_encode($url, JSON_INVALID_UTF8_SUBSTITUTE), SeoErrorCode::INVALID_URL, unicodeUrlErrorCode($surface, $url));
    }
}
foreach ($accepted as $url) {
    unicodeUrlAssertSame('canonical accepts ' . $url, true, $isCanonicalValid($url));
}
foreach ($rejected as $url) {
    unicodeUrlAssertSame('canonical rejects ' . json_encode($url, JSON_INVALID_UTF8_SUBSTITUTE), false, $isCanonicalValid($url));
}

// A Unicode host is valid in HTML and robots.txt; a sitemap needs its Punycode form.
$unicodeHost = 'https://مثال.com/';
foreach ($htmlAndRobots as $name => $surface) {
    unicodeUrlAssertSame($name . ' accepts a Unicode host', null, unicodeUrlErrorCode($surface, $unicodeHost));
}
unicodeUrlAssertSame('canonical accepts a Unicode host', true, $isCanonicalValid($unicodeHost));
foreach ($sitemap as $name => $surface) {
    unicodeUrlAssertSame($name . ' asks for a Punycode host', SeoErrorCode::INVALID_URL, unicodeUrlErrorCode($surface, $unicodeHost));
    unicodeUrlAssertSame($name . ' accepts a Punycode host', null, unicodeUrlErrorCode($surface, 'https://xn--mgbh0fb.com/'));
}

$message = null;
try {
    new SitemapUrlDTO($unicodeHost);
} catch (SeoInvalidArgumentException $exception) {
    $message = $exception->getMessage();
}
unicodeUrlAssertSame('the message explains the Punycode form', 'URL [https://مثال.com/] is invalid: a non-ASCII host must be given in its Punycode (xn--) form.', $message);
unicodeUrlAssertSame('only the host needs Punycode', 1, substr_count((new SitemapXmlStringRenderer())->renderUrlset([new SitemapUrlDTO('https://é@example.com/')]), 'https://%C3%A9@example.com/'));

// Sitemaps carry percent-encoded URLs; existing encoding and ASCII characters stay as given.
$url = 'https://example.com/منتج?q=%20[a]&b=é';
$encoded = 'https://example.com/%D9%85%D9%86%D8%AA%D8%AC?q=%20[a]&amp;b=%C3%A9';
$entry = new SitemapUrlDTO(
    loc: $url,
    alternates: [new SitemapAlternateUrlDTO('ar', $url)],
    images: [new SitemapImageDTO($url, license: $url)],
    videos: [new SitemapVideoDTO($url, 'Title', 'Description', $url, $url)],
);
$raw = [
    'loc' => $url,
    'alternates' => [['hreflang' => 'ar', 'url' => $url]],
    'images' => [['loc' => $url, 'license' => $url]],
    'videos' => [['thumbnailLoc' => $url, 'title' => 'Title', 'description' => 'Description', 'contentLoc' => $url, 'playerLoc' => $url]],
];
unicodeUrlAssertSame('the DTO keeps the given URL', $url, $entry->loc);
foreach (['DTO' => $entry, 'raw array' => $raw] as $name => $value) {
    $xml = (new SitemapXmlStringRenderer())->renderUrlset([$value]);
    unicodeUrlAssertSame($name . ' encodes all seven URLs', 7, substr_count($xml, $encoded));
    unicodeUrlAssertSame($name . ' output is ASCII', 0, preg_match('/[^\x00-\x7F]/', $xml));
}
foreach (['DTO' => new SitemapIndexEntryDTO($url), 'raw array' => ['loc' => $url]] as $name => $value) {
    unicodeUrlAssertSame($name . ' index encodes loc', 1, substr_count((new SitemapIndexXmlStringRenderer())->renderIndex([$value]), '<loc>' . $encoded . '</loc>'));
}

echo "Unicode HTTP URL tests passed.\n";
