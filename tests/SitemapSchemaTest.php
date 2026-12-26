<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use Maatify\Seo\Sitemap\DTO\SitemapAlternateUrlDTO;
use Maatify\Seo\Sitemap\DTO\SitemapImageDTO;
use Maatify\Seo\Sitemap\DTO\SitemapIndexEntryDTO;
use Maatify\Seo\Sitemap\DTO\SitemapNewsDTO;
use Maatify\Seo\Sitemap\DTO\SitemapUrlDTO;
use Maatify\Seo\Sitemap\DTO\SitemapVideoDTO;
use Maatify\Seo\Sitemap\Mapper\SitemapIndexXmlStringRenderer;
use Maatify\Seo\Sitemap\Mapper\SitemapXmlStringRenderer;
use Maatify\Seo\Sitemap\Service\SitemapGeneratorService;

/*
 * Checks the rendered Sitemap and Sitemap index against the element order and value rules of the published schemas.
 * The files in Fixtures/SitemapSchema restate those rules, so the test needs no network.
 * To check them against the published files, pass the path of a schema that imports those files as the first argument,
 * and the path of the published siteindex.xsd as the second.
 */

if (!extension_loaded('dom')) {
    fwrite(STDERR, "This test needs the dom extension.\n");
    exit(1);
}

/** @return list<string> */
function sitemapSchemaErrors(string $xml, string $schema): array
{
    libxml_use_internal_errors(true);
    libxml_clear_errors();
    $document = new DOMDocument();
    $isValid = $document->loadXML($xml) && $document->schemaValidate($schema);
    $errors = array_map(static fn(LibXMLError $error): string => trim($error->message), libxml_get_errors());

    return $isValid ? [] : ($errors === [] ? ['The document is not valid.'] : $errors);
}

function assertSitemapSchema(string $label, bool $expectValid, string $xml, string $schema): void
{
    $errors = sitemapSchemaErrors($xml, $schema);
    if (($errors === []) !== $expectValid) {
        fwrite(STDERR, "Assertion failed: {$label}\n" . ($expectValid ? implode("\n", $errors) : 'Expected a schema error.') . "\n{$xml}\n");
        exit(1);
    }
}

$schema = $argv[1] ?? __DIR__ . '/Fixtures/SitemapSchema/all.xsd';
$indexSchema = $argv[2] ?? __DIR__ . '/Fixtures/SitemapSchema/siteindex.xsd';
$renderer = new SitemapXmlStringRenderer();
$page = 'https://example.com/page';
$fullImage = new SitemapImageDTO('https://cdn.example.com/a.jpg', 'Title', 'Caption', 'Cairo, Egypt', 'https://example.com/license');
$fullVideo = new SitemapVideoDTO(
    thumbnailLoc: 'https://cdn.example.com/thumb.jpg',
    title: 'Title',
    description: 'Description',
    contentLoc: 'https://cdn.example.com/video.mp4',
    playerLoc: 'https://cdn.example.com/player',
    duration: 600,
    publicationDate: '2026-07-01T10:00:00+02:00',
    expirationDate: '2027-07-01',
    rating: 4.5,
    viewCount: 12,
    familyFriendly: true,
    countries: ['EG', 'SA'],
    countryRelationship: 'deny',
    platforms: ['web', 'tv'],
    requiresSubscription: false,
    uploader: 'Uploader',
    uploaderInfo: 'https://example.com/uploader',
    live: false,
    tags: ['one', 'two'],
);
$fullNews = new SitemapNewsDTO('Example Daily', 'en', '2026-07-01T10:00:00+02:00', 'Title', 'Subscription', 'Blog, Opinion', 'one, two', 'NASDAQ:A, NASDAQ:B');
$alternates = [new SitemapAlternateUrlDTO('en', $page), new SitemapAlternateUrlDTO('ar', 'https://example.com/ar/page')];

$xmlByLabel = [];
foreach ([
    'URL only' => new SitemapUrlDTO($page),
    'every core field' => new SitemapUrlDTO($page, '2026-07-01T10:00:00+02:00', 'daily', 0.8),
    'language versions' => new SitemapUrlDTO($page, alternates: $alternates),
    'required image fields' => new SitemapUrlDTO($page, images: [new SitemapImageDTO('https://cdn.example.com/a.jpg')]),
    'every image field' => new SitemapUrlDTO($page, images: [$fullImage]),
    'required video fields' => new SitemapUrlDTO($page, videos: [new SitemapVideoDTO('https://cdn.example.com/thumb.jpg', 'Title', 'Description', 'https://cdn.example.com/video.mp4')]),
    'every video field' => new SitemapUrlDTO($page, videos: [$fullVideo]),
    'required news fields' => new SitemapUrlDTO($page, news: [new SitemapNewsDTO('Example Daily', 'zh-cn', '2026-07-01', 'Title')]),
    'every news field' => new SitemapUrlDTO($page, news: [$fullNews]),
    'every extension' => new SitemapUrlDTO($page, '2026-07-01', 'weekly', 1.0, $alternates, [$fullImage, $fullImage], [$fullVideo, $fullVideo], [$fullNews]),
] as $label => $url) {
    $xmlByLabel[$label] = $renderer->renderUrlSet([$url]);
    assertSitemapSchema($label, true, $xmlByLabel[$label], $schema);
}

// The schema must reject the defects that this test exists to find.
$swap = static function (string $xml, string $first, string $second): string {
    $pattern = sprintf('#(<%1$s>.*?</%1$s>)(.*?)(<%2$s>.*?</%2$s>)#s', preg_quote($first, '#'), preg_quote($second, '#'));
    $swapped = preg_replace($pattern, '$3$2$1', $xml, 1, $count);
    if (!is_string($swapped) || $count !== 1) {
        throw new RuntimeException("The elements {$first} and {$second} were not found in this order.");
    }

    return $swapped;
};
assertSitemapSchema('image title before caption', false, $swap($xmlByLabel['every image field'], 'image:caption', 'image:title'), $schema);
assertSitemapSchema('news access after the date', false, $swap($xmlByLabel['every news field'], 'news:access', 'news:publication_date'), $schema);
assertSitemapSchema('video duration after the rating', false, $swap($xmlByLabel['every video field'], 'video:duration', 'video:rating'), $schema);
assertSitemapSchema('priority before the change frequency', false, $swap($xmlByLabel['every core field'], 'changefreq', 'priority'), $schema);
assertSitemapSchema('uppercase news language', false, str_replace('<news:language>en<', '<news:language>EN<', $xmlByLabel['every news field']), $schema);
assertSitemapSchema('unknown element', false, str_replace('video:live>', 'video:unknown>', $xmlByLabel['every video field']), $schema);

$indexEntries = [
    new SitemapIndexEntryDTO('https://example.com/sitemap-1.xml', '2026-07-01T10:00:00+02:00'),
    new SitemapIndexEntryDTO('https://example.com/sitemap-2.xml', '2026-07-01'),
    new SitemapIndexEntryDTO('https://example.com/sitemap-3.xml'),
];
$indexXml = (new SitemapGeneratorService())->generateSitemapIndex($indexEntries)->xml;
assertSitemapSchema('generated index', true, $indexXml, $indexSchema);
assertSitemapSchema('rendered index', true, (new SitemapIndexXmlStringRenderer())->renderIndex($indexEntries), $indexSchema);
assertSitemapSchema('index date before the location', false, $swap($indexXml, 'loc', 'lastmod'), $indexSchema);
assertSitemapSchema('index with a URL field', false, str_replace('</loc></sitemap>', '</loc><priority>0.5</priority></sitemap>', $indexXml), $indexSchema);
assertSitemapSchema('index with another date format', false, str_replace('>2026-07-01<', '>01/07/2026<', $indexXml), $indexSchema);
assertSitemapSchema('URL set in place of an index', false, $xmlByLabel['URL only'], $indexSchema);

echo "Sitemap schema tests passed.\n";
