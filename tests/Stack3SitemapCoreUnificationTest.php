<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use Maatify\Seo\Exception\SeoErrorCode;
use Maatify\Seo\Exception\SeoInvalidArgumentException;
use Maatify\Seo\Sitemap\DTO\SitemapAlternateUrlDTO;
use Maatify\Seo\Sitemap\DTO\SitemapGenerationResultDTO;
use Maatify\Seo\Sitemap\DTO\SitemapImageDTO;
use Maatify\Seo\Sitemap\DTO\SitemapIndexEntryDTO;
use Maatify\Seo\Sitemap\DTO\SitemapNewsDTO;
use Maatify\Seo\Sitemap\DTO\SitemapUrlDTO;
use Maatify\Seo\Sitemap\DTO\SitemapVideoDTO;
use Maatify\Seo\Sitemap\Service\SitemapGeneratorService;
use Maatify\Seo\Sitemap\Mapper\SitemapIndexXmlStringRenderer;
use Maatify\Seo\Sitemap\Mapper\SitemapXmlStringRenderer;

function stack3IsInstanceOf(mixed $value, string $class): bool
{
    return $value instanceof $class;
}

function stack3AssertSame(string $label, mixed $expected, mixed $actual): void
{
    if ($expected !== $actual) {
        throw new RuntimeException("Assertion failed: {$label}\nExpected:\n" . var_export($expected, true) . "\nActual:\n" . var_export($actual, true));
    }
}

function stack3AssertTrue(string $label, bool $actual): void
{
    if (!$actual) {
        throw new RuntimeException("Assertion failed: {$label}");
    }
}

function stack3AssertThrows(string $label, callable $callback, ?string $message = null): void
{
    try {
        $callback();
    } catch (Throwable $exception) {
        stack3AssertSame($label . ' exception class', SeoInvalidArgumentException::class, get_class($exception));
        if ($message !== null) {
            stack3AssertSame($label . ' exception message', $message, $exception->getMessage());
        }

        return;
    }

    throw new RuntimeException("Assertion failed: {$label}\nExpected SeoInvalidArgumentException.");
}

/** @param list<string> $parameterTypes */
function stack3AssertSignature(string $class, string $method, array $parameterTypes, string $returnType): void
{
    $reflection = new ReflectionMethod($class, $method);
    $parameters = $reflection->getParameters();
    stack3AssertSame($class . '::' . $method . ' parameter count', count($parameterTypes), count($parameters));
    foreach ($parameterTypes as $index => $expectedType) {
        stack3AssertSame(
            $class . '::' . $method . ' parameter ' . $index,
            $expectedType,
            stack3ReflectionTypeName($parameters[$index]->getType()),
        );
    }

    stack3AssertSame(
        $class . '::' . $method . ' return type',
        $returnType,
        stack3ReflectionTypeName($reflection->getReturnType()),
    );
}

function stack3ReflectionTypeName(?ReflectionType $type): ?string
{
    return $type instanceof ReflectionNamedType ? $type->getName() : null;
}

$xmlHeader = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
$urlRenderer = new SitemapXmlStringRenderer();
$indexRenderer = new SitemapIndexXmlStringRenderer();

stack3AssertSignature(SitemapGeneratorService::class, 'generateUrlSitemap', ['array'], 'Maatify\\Seo\\Sitemap\\DTO\\SitemapGenerationResultDTO');
stack3AssertSignature(SitemapGeneratorService::class, 'generateSitemapIndex', ['array'], 'Maatify\\Seo\\Sitemap\\DTO\\SitemapGenerationResultDTO');
stack3AssertSignature(SitemapXmlStringRenderer::class, 'renderUrlSet', ['array'], 'string');
stack3AssertSignature(SitemapXmlStringRenderer::class, 'renderUrlEntry', ['mixed'], 'string');
stack3AssertSignature(SitemapIndexXmlStringRenderer::class, 'renderIndex', ['array'], 'string');
stack3AssertSignature(SitemapIndexXmlStringRenderer::class, 'renderEntry', ['mixed'], 'string');

$publicFacadePaths = [
    __DIR__ . '/../src/Sitemap/Service/SitemapGeneratorService.php',
    __DIR__ . '/../src/Sitemap/Mapper/SitemapXmlStringRenderer.php',
    __DIR__ . '/../src/Sitemap/Mapper/SitemapIndexXmlStringRenderer.php',
];
foreach ($publicFacadePaths as $path) {
    $source = file_get_contents($path);
    stack3AssertTrue('public facade source is readable: ' . basename($path), is_string($source));
    stack3AssertTrue('public facade has no XMLWriter implementation: ' . basename($path), !str_contains((string) $source, 'XMLWriter'));
}
$generatorSource = file_get_contents(__DIR__ . '/../src/Sitemap/Service/SitemapGeneratorService.php');
stack3AssertTrue('SitemapGeneratorService has no Page dependency', is_string($generatorSource) && !str_contains($generatorSource, 'Maatify\\Seo\\Page\\'));
$canonicalWriterSource = file_get_contents(__DIR__ . '/../src/Sitemap/Mapper/SitemapCanonicalXmlWriter.php');
stack3AssertTrue('canonical writer uses the Sitemap mapper namespace', is_string($canonicalWriterSource) && str_contains($canonicalWriterSource, 'namespace Maatify\\Seo\\Sitemap\\Mapper;'));
stack3AssertTrue('canonical writer has no Page dependency', is_string($canonicalWriterSource) && !str_contains($canonicalWriterSource, 'Maatify\\Seo\\Page\\'));
$xmlWriterImplementationFiles = [];
$sourceIterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(__DIR__ . '/../src'));
foreach ($sourceIterator as $sourceFile) {
    if (!$sourceFile instanceof SplFileInfo || !$sourceFile->isFile() || $sourceFile->getExtension() !== 'php') {
        continue;
    }

    $source = file_get_contents($sourceFile->getPathname());
    if (is_string($source) && str_contains($source, 'use XMLWriter;')) {
        $xmlWriterImplementationFiles[] = $sourceFile->getPathname();
    }
}
stack3AssertSame(
    'canonical internal writer is the sole XMLWriter implementation file',
    [__DIR__ . '/../src/Sitemap/Mapper/SitemapCanonicalXmlWriter.php'],
    $xmlWriterImplementationFiles,
);

$extendedUrl = new SitemapUrlDTO(
    loc: 'https://example.com/articles/extended',
    lastmod: '2026-07-01T10:00:00+00:00',
    changefreq: 'daily',
    priority: 0.7,
    alternates: [
        new SitemapAlternateUrlDTO('en', 'https://example.com/en/articles/extended'),
        new SitemapAlternateUrlDTO('x-default', 'https://example.com/articles/extended'),
    ],
    images: [
        new SitemapImageDTO(
            'https://cdn.example.com/extended.jpg',
            'صورة & <featured>',
            'Caption "with" markup',
            'Cairo',
            'https://example.com/license',
        ),
    ],
    videos: [
        new SitemapVideoDTO(
            'https://cdn.example.com/extended-thumb.jpg',
            'Video <main>',
            'Description & details',
            'https://cdn.example.com/extended.mp4',
            'https://example.com/player?id=1',
            120,
            '2026-07-01T11:00:00+00:00',
        ),
    ],
    news: [
        new SitemapNewsDTO('Example Daily', 'en', '2026-07-01', 'First story & more'),
        new SitemapNewsDTO('Example Tribune', 'ar', '2026-07-02', 'ثاني خبر <مميز>'),
    ],
);

$rendererXml = $urlRenderer->renderUrlSet([$extendedUrl]);
$generatorResult = (new SitemapGeneratorService())->generateUrlSitemap([$extendedUrl]);
stack3AssertSame('Generator and Web renderer share exact extended URL XML', $rendererXml, $generatorResult->xml);
stack3AssertSame('Generator keeps URL entry count and result type', ['xml' => $rendererXml, 'entry_count' => 1, 'type' => 'urlset'], $generatorResult->jsonSerialize());
stack3AssertTrue('extended URL output has all conditional namespaces in canonical order', str_contains(
    $rendererXml,
    '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1" xmlns:video="http://www.google.com/schemas/sitemap-video/1.1" xmlns:news="http://www.google.com/schemas/sitemap-news/0.9">',
));
foreach (['<xhtml:link', '<image:image>', '<video:video>', '<news:news>'] as $element) {
    stack3AssertTrue('extended URL output contains ' . $element, str_contains($rendererXml, $element));
}
stack3AssertTrue(
    'canonical child order is alternates, images, videos, news',
    strpos($rendererXml, '<xhtml:link') < strpos($rendererXml, '<image:image')
    && strpos($rendererXml, '<image:image') < strpos($rendererXml, '<video:video')
    && strpos($rendererXml, '<video:video') < strpos($rendererXml, '<news:news'),
);
stack3AssertTrue(
    'multiple News DTOs preserve deterministic order',
    strpos($rendererXml, '<news:title>First story &amp; more</news:title>') < strpos($rendererXml, '<news:title>ثاني خبر &lt;مميز&gt;</news:title>'),
);
stack3AssertTrue(
    'XMLWriter escapes Unicode and XML special characters',
    str_contains($rendererXml, '<image:title>صورة &amp; &lt;featured&gt;</image:title>')
    && str_contains($rendererXml, '<video:title>Video &lt;main&gt;</video:title>')
    && str_contains($rendererXml, '<video:player_loc>https://example.com/player?id=1</video:player_loc>'),
);

$rawUrl = [
    'loc' => 'https://example.com/raw?q=seo&lang=ar',
    'lastmod' => '2026-07-03',
    'changefreq' => 'weekly',
    'priority' => '0.5',
    'alternates' => [['hreflang' => 'ar', 'url' => 'https://example.com/ar/raw']],
    'images' => [['loc' => 'https://cdn.example.com/raw.jpg', 'title' => 'Raw image']],
    'videos' => [[
        'thumbnailLoc' => 'https://cdn.example.com/raw-thumb.jpg',
        'title' => 'Raw video',
        'description' => 'Raw description',
        'contentLoc' => 'https://cdn.example.com/raw.mp4',
    ]],
    'news' => [
        ['publicationName' => 'Raw Daily', 'publicationLanguage' => 'en', 'publicationDate' => 'as-provided', 'title' => 'Raw news'],
    ],
];
$mixedXml = $urlRenderer->renderUrlSet([$extendedUrl, $rawUrl]);
stack3AssertTrue('Web renderer retains raw associative URL compatibility', str_contains($mixedXml, '<loc>https://example.com/raw?q=seo&amp;lang=ar</loc>'));
stack3AssertSame('empty Web URL set remains an empty urlset', $xmlHeader . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"/>' . "\n", $urlRenderer->renderUrlSet([]));
stack3AssertTrue('minimal standalone URL has no unused child namespaces', !str_contains($urlRenderer->renderUrlEntry(['loc' => 'https://example.com/minimal']), 'xmlns:xhtml'));
stack3AssertSame(
    'fractional second is accepted by strict URL contract',
    true,
    SitemapUrlDTO::isValidLastmod('2026-07-01T10:00:00.123+00:00'),
);
stack3AssertThrows('Web renderer rejects list-shaped raw URL entry', static fn() => $urlRenderer->renderUrlEntry(['https://example.com/not-an-entry']));
stack3AssertThrows('Generator rejects raw-array URL entry', static fn() => (new SitemapGeneratorService())->generateUrlSitemap([['loc' => 'https://example.com/raw']]), 'Field [urls] is invalid: must contain only SitemapUrlDTO objects.');
stack3AssertThrows('Generator rejects empty URL input', static fn() => (new SitemapGeneratorService())->generateUrlSitemap([]), 'Field [urls] must not be empty.');

$indexEntry = new SitemapIndexEntryDTO('https://example.com/web.xml', '2026-07-01');
$webIndexXml = $indexRenderer->renderIndex([$indexEntry, ['loc' => 'https://example.com/raw-index.xml']]);
stack3AssertSame(
    'index DTO and raw entry retain exact index shape',
    $xmlHeader . '<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"><sitemap><loc>https://example.com/web.xml</loc><lastmod>2026-07-01</lastmod></sitemap><sitemap><loc>https://example.com/raw-index.xml</loc></sitemap></sitemapindex>' . "\n",
    $webIndexXml,
);
stack3AssertSame('empty Web index remains an empty sitemapindex', $xmlHeader . '<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"/>' . "\n", $indexRenderer->renderIndex([]));
stack3AssertSame('index DTO serialization remains stable', ['loc' => 'https://example.com/web.xml', 'lastmod' => '2026-07-01'], $indexEntry->jsonSerialize());
stack3AssertThrows('index DTO reports an invalid URL', static fn() => new SitemapIndexEntryDTO('not-a-url'), 'URL [not-a-url] is invalid.');
stack3AssertTrue('index DTO accepts fractional seconds', stack3IsInstanceOf(new SitemapIndexEntryDTO('https://example.com/web.xml', '2026-07-01T10:00:00.123+00:00'), SitemapIndexEntryDTO::class));

$generatorIndexResult = (new SitemapGeneratorService())->generateSitemapIndex([$indexEntry]);
stack3AssertSame('Generator index XML equals renderer index XML for the same DTO', $indexRenderer->renderIndex([$indexEntry]), $generatorIndexResult->xml);
stack3AssertSame('Generator index result preserves result shape and URL entry count', ['xml' => $generatorIndexResult->xml, 'entry_count' => 1, 'type' => 'sitemapindex'], $generatorIndexResult->jsonSerialize());
stack3AssertThrows('Generator rejects raw-array index entry', static fn() => (new SitemapGeneratorService())->generateSitemapIndex([['loc' => 'https://example.com/raw-index.xml']]), 'Field [entries] is invalid: must contain only SitemapIndexEntryDTO objects.');
stack3AssertThrows('Generator rejects empty index input', static fn() => (new SitemapGeneratorService())->generateSitemapIndex([]), 'Field [entries] must not be empty.');

$invalidTextUrls = static fn(string $text): array => [
    'image:title' => new SitemapUrlDTO('https://example.com/p', images: [new SitemapImageDTO('https://example.com/a.jpg', $text)]),
    'video:description' => new SitemapUrlDTO('https://example.com/p', videos: [new SitemapVideoDTO('https://example.com/a.jpg', 'Title', $text, 'https://example.com/a.mp4')]),
    'news:title' => new SitemapUrlDTO('https://example.com/p', news: [new SitemapNewsDTO('Example', 'en', '2026-07-01', $text)]),
];
$invalidTexts = [
    'control character' => "a\x0Bb",
    'NUL' => "a\0b",
    'truncated UTF-8' => substr('عنوان', 0, 5),
    'Latin-1 bytes' => "Caf\xE9 news",
    'noncharacter' => "a\u{FFFE}b",
];
foreach ($invalidTexts as $kind => $text) {
    foreach ($invalidTextUrls($text) as $element => $url) {
        $message = "Field [{$element}] is invalid: must be valid UTF-8 and contain only characters allowed in XML 1.0.";
        stack3AssertThrows("Generator rejects {$kind} in {$element}", static fn() => (new SitemapGeneratorService())->generateUrlSitemap([$url]), $message);
        stack3AssertThrows("Renderer rejects {$kind} in {$element}", static fn() => $urlRenderer->renderUrlEntry($url), $message);
    }
}
stack3AssertThrows('Renderer rejects invalid text in raw news arrays', static fn() => $urlRenderer->renderUrlSet([[
    'loc' => 'https://example.com/p',
    'news' => [['publicationName' => 'Example', 'publicationLanguage' => 'en', 'publicationDate' => '2026-07-01', 'title' => "a\x0Bb"]],
]]), 'Field [news:title] is invalid: must be valid UTF-8 and contain only characters allowed in XML 1.0.');

$validText = "عنوان <b> & \"x\" 😀\t\n\u{E000}\u{FFFD}";
foreach ($invalidTextUrls($validText) as $element => $url) {
    $document = simplexml_load_string((new SitemapGeneratorService())->generateUrlSitemap([$url])->xml);
    if ($document === false) {
        throw new RuntimeException("Assertion failed: valid text keeps {$element} well-formed");
    }
    $document->registerXPathNamespace('x', ['image' => 'http://www.google.com/schemas/sitemap-image/1.1', 'video' => 'http://www.google.com/schemas/sitemap-video/1.1', 'news' => 'http://www.google.com/schemas/sitemap-news/0.9'][strtok($element, ':')]);
    stack3AssertSame("valid text round-trips in {$element}", $validText, (string) ($document->xpath('//x:' . explode(':', $element)[1])[0] ?? ''));
}

// A value that is not empty must not be reported as empty.
$page = 'https://example.com/';
$urlEntry = static fn(array $fields) => static fn() => (new SitemapXmlStringRenderer())->renderUrlEntry(['loc' => $page] + $fields);
$indexEntry = static fn(array $fields) => static fn() => (new SitemapIndexXmlStringRenderer())->renderEntry(['loc' => $page] + $fields);
$videoFields = ['thumbnailLoc' => $page . 'v.jpg', 'title' => 'Title', 'description' => 'Text', 'contentLoc' => $page . 'v.mp4'];
$dateReason = 'must be YYYY-MM-DD or a full date and time with a time zone.';
$invalidValueCases = [
    ['lastmod', $dateReason, static fn() => new SitemapUrlDTO($page, '2026-13-45')],
    ['changefreq', 'must be always, hourly, daily, weekly, monthly, yearly, or never.', static fn() => new SitemapUrlDTO($page, changefreq: 'often')],
    ['priority', 'must be from 0.0 to 1.0.', static fn() => new SitemapUrlDTO($page, priority: 7.0)],
    ['images', 'must contain only SitemapImageDTO objects.', static fn() => new SitemapUrlDTO($page, images: ['x'])],
    ['lastmod', $dateReason, static fn() => new SitemapIndexEntryDTO($page, '2026-13-45')],
    ['hreflang', 'must be a language code such as en, en-US, or x-default.', static fn() => new SitemapAlternateUrlDTO('english!', $page)],
    ['publicationDate', $dateReason, static fn() => new SitemapVideoDTO($page, 'Title', 'Text', $page, publicationDate: 'today')],
    ['type', 'must be urlset or sitemapindex.', static fn() => new SitemapGenerationResultDTO('<x/>', 1, 'other')],
    ['lastmod', $dateReason, $urlEntry(['lastmod' => '2026-13-45'])],
    ['lastmod', 'must be a string.', $urlEntry(['lastmod' => ['2026-01-01']])],
    ['changefreq', 'must be always, hourly, daily, weekly, monthly, yearly, or never.', $urlEntry(['changefreq' => 'often'])],
    ['priority', 'must be from 0.0 to 1.0.', $urlEntry(['priority' => 7])],
    ['priority', 'must be a number.', $urlEntry(['priority' => 'high'])],
    ['priority', 'must be a number.', $urlEntry(['priority' => true])],
    ['hreflang', 'must be a language code such as en, en-US, or x-default.', $urlEntry(['alternates' => [['hreflang' => 'english!', 'url' => $page]]])],
    ['images', 'must be a list of associative arrays.', $urlEntry(['images' => 'x'])],
    ['images', 'must be a list of associative arrays.', $urlEntry(['images' => ['x']])],
    ['loc', 'must be a string.', $urlEntry(['images' => [['loc' => ['x']]]])],
    ['duration', 'must be a whole number.', $urlEntry(['videos' => [['duration' => '1.5'] + $videoFields]])],
    ['duration', 'must be a whole number.', $urlEntry(['videos' => [['duration' => 1.5] + $videoFields]])],
    ['url', 'must be an array or a SitemapUrlDTO.', static fn() => (new SitemapXmlStringRenderer())->renderUrlEntry('x')],
    ['lastmod', $dateReason, $indexEntry(['lastmod' => '2026-13-45'])],
    ['lastmod', 'must be a string.', $indexEntry(['lastmod' => ['2026-01-01']])],
    ['sitemap', 'must be an associative array.', static fn() => (new SitemapIndexXmlStringRenderer())->renderEntry([$page])],
];
foreach ($invalidValueCases as $caseIndex => [$invalidField, $invalidReason, $invalidCall]) {
    $invalidFailure = null;
    try {
        $invalidCall();
    } catch (SeoInvalidArgumentException $exception) {
        $invalidFailure = [$exception->getMessage(), $exception->getCode()];
    }
    stack3AssertSame("invalid value case {$caseIndex}", ["Field [{$invalidField}] is invalid: {$invalidReason}", SeoErrorCode::INVALID_VALUE], $invalidFailure);
}
foreach ([[], ['loc' => null], ['loc' => ' ']] as $emptyLocEntry) {
    stack3AssertThrows('a missing or blank loc is still empty', static fn() => (new SitemapXmlStringRenderer())->renderUrlEntry($emptyLocEntry), 'Field [loc] must not be empty.');
}

echo "Stack 3 sitemap core unification tests passed.\n";
