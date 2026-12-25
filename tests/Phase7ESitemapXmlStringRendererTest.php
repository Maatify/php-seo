<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use Maatify\Seo\Exception\SeoExceptionInterface;
use Maatify\Seo\Exception\SeoInvalidArgumentException;
use Maatify\Seo\Sitemap\DTO\SitemapUrlDTO;
use Maatify\Seo\Sitemap\Service\SitemapGeneratorService;
use Maatify\Seo\Page\Builder\FluentSeoBuilder;
use Maatify\Seo\JsonLd\Mapper\JsonLdScriptRenderer;
use Maatify\Seo\Page\Mapper\SeoHeadHtmlRenderer;
use Maatify\Seo\JsonLd\Adapter\Spatie\SpatieSchemaAdapter;
use Maatify\Seo\Sitemap\Mapper\SitemapXmlStringRenderer;

function testPhase7ESitemapXmlStringRendererTestAssertSameValue(string $label, mixed $expected, mixed $actual): void
{
    if ($expected !== $actual) {
        fwrite(STDERR, "Assertion failed: {$label}\nExpected:\n" . var_export($expected, true) . "\nActual:\n" . var_export($actual, true) . "\n");
        exit(1);
    }
}

function testPhase7ESitemapXmlStringRendererTestAssertTrueValue(string $label, bool $actual): void
{
    if (!$actual) {
        fwrite(STDERR, "Assertion failed: {$label}\n");
        exit(1);
    }
}

function testPhase7ESitemapXmlStringRendererTestAssertThrowsSeoException(string $label, callable $callback): void
{
    try {
        $callback();
    } catch (SeoExceptionInterface $exception) {
        testPhase7ESitemapXmlStringRendererTestAssertTrueValue($label . ' uses invalid argument exception', $exception instanceof SeoInvalidArgumentException);
        return;
    } catch (RuntimeException $exception) {
        fwrite(STDERR, "Assertion failed: {$label}\nUnexpected raw RuntimeException: {$exception->getMessage()}\n");
        exit(1);
    }

    fwrite(STDERR, "Assertion failed: {$label}\nExpected SEO module exception.\n");
    exit(1);
}

final class Phase7EFakeSpatieSchema
{
    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return ['@type' => 'Article', 'headline' => 'Phase 7E unchanged'];
    }
}

$renderer = new SitemapXmlStringRenderer();
$xmlHeader = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";

$firstUrl = new SitemapUrlDTO(
    loc: 'https://example.com/articles/one',
    lastmod: '2026-07-01',
    changefreq: 'daily',
    priority: 0.8,
);
$secondUrl = [
    'loc' => 'https://example.com/articles/two',
    'lastmod' => '2026-07-02T10:00:00+00:00',
    'changefreq' => 'weekly',
    'priority' => '0.5',
];

testPhase7ESitemapXmlStringRendererTestAssertSameValue(
    'full sitemap XML output supports DTO and array entries',
    $xmlHeader
    . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"><url><loc>https://example.com/articles/one</loc><lastmod>2026-07-01</lastmod><changefreq>daily</changefreq><priority>0.8</priority></url><url><loc>https://example.com/articles/two</loc><lastmod>2026-07-02T10:00:00+00:00</lastmod><changefreq>weekly</changefreq><priority>0.5</priority></url></urlset>' . "\n",
    $renderer->renderUrlSet([$firstUrl, $secondUrl]),
);

testPhase7ESitemapXmlStringRendererTestAssertSameValue(
    'single URL entry renders as plain XML string',
    $xmlHeader
    . '<url><loc>https://example.com/articles/one</loc><lastmod>2026-07-01</lastmod><changefreq>daily</changefreq><priority>0.8</priority></url>' . "\n",
    $renderer->renderUrlEntry($firstUrl),
);

testPhase7ESitemapXmlStringRendererTestAssertSameValue(
    'multiple URL entries preserve input ordering deterministically',
    $xmlHeader
    . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"><url><loc>https://example.com/b</loc></url><url><loc>https://example.com/a</loc></url></urlset>' . "\n",
    $renderer->renderUrlSet([
        ['loc' => 'https://example.com/b'],
        ['loc' => 'https://example.com/a'],
    ]),
);

testPhase7ESitemapXmlStringRendererTestAssertSameValue(
    'XML special characters in a valid URL are escaped safely',
    $xmlHeader
    . '<url><loc>https://example.com/search?q=seo&amp;name=tag</loc><lastmod>2026-07-01T10:00:00+00:00</lastmod><changefreq>daily</changefreq><priority>0.7</priority></url>' . "\n",
    $renderer->renderUrlEntry([
        'loc' => 'https://example.com/search?q=seo&name=tag',
        'lastmod' => '2026-07-01T10:00:00+00:00',
        'changefreq' => 'daily',
        'priority' => 0.7,
    ]),
);

testPhase7ESitemapXmlStringRendererTestAssertSameValue(
    'null and empty optional fields are omitted safely',
    $xmlHeader
    . '<url><loc>https://example.com/minimal</loc></url>' . "\n",
    $renderer->renderUrlEntry([
        'loc' => 'https://example.com/minimal',
        'lastmod' => null,
        'changefreq' => '',
        'priority' => '',
    ]),
);

testPhase7ESitemapXmlStringRendererTestAssertSameValue(
    'raw array priority lower boundary remains valid',
    $xmlHeader
    . '<url><loc>https://example.com/priority-zero</loc><priority>0.0</priority></url>' . "\n",
    $renderer->renderUrlEntry([
        'loc' => 'https://example.com/priority-zero',
        'priority' => 0.0,
    ]),
);

testPhase7ESitemapXmlStringRendererTestAssertSameValue(
    'raw array priority upper boundary remains valid',
    $xmlHeader
    . '<url><loc>https://example.com/priority-one</loc><priority>1.0</priority></url>' . "\n",
    $renderer->renderUrlEntry([
        'loc' => 'https://example.com/priority-one',
        'priority' => 1.0,
    ]),
);

testPhase7ESitemapXmlStringRendererTestAssertThrowsSeoException('typed NAN priority throws module exception', static fn() => new SitemapUrlDTO(
    'https://example.com/nan-typed-priority',
    priority: NAN,
));

testPhase7ESitemapXmlStringRendererTestAssertThrowsSeoException('raw array NAN priority throws module exception', static fn() => $renderer->renderUrlEntry([
    'loc' => 'https://example.com/nan-raw-priority',
    'priority' => NAN,
]));

foreach (SitemapUrlDTO::allowedChangefreqValues() as $changefreq) {
    testPhase7ESitemapXmlStringRendererTestAssertTrueValue(
        'raw array allowed changefreq remains valid: ' . $changefreq,
        str_contains(
            $renderer->renderUrlEntry([
                'loc' => 'https://example.com/changefreq-' . $changefreq,
                'changefreq' => $changefreq,
            ]),
            '<changefreq>' . $changefreq . '</changefreq>',
        ),
    );
}

testPhase7ESitemapXmlStringRendererTestAssertTrueValue(
    'raw array entry with all child collections remains compatible',
    (static function () use ($renderer): bool {
        $xml = $renderer->renderUrlEntry([
            'loc' => 'https://example.com/extended',
            'alternates' => [['hreflang' => 'en', 'url' => 'https://example.com/en/extended']],
            'images' => [['loc' => 'https://cdn.example.com/extended.jpg']],
            'videos' => [[
                'thumbnailLoc' => 'https://cdn.example.com/extended-thumb.jpg',
                'title' => 'Extended video',
                'description' => 'Extended video description',
                'contentLoc' => 'https://cdn.example.com/extended.mp4',
            ]],
            'news' => [[
                'publicationName' => 'Example Daily',
                'publicationLanguage' => 'en',
                'publicationDate' => '2026-07-01',
                'title' => 'Extended news',
            ]],
        ]);

        return str_contains($xml, 'xmlns:xhtml="http://www.w3.org/1999/xhtml"')
            && str_contains($xml, 'xmlns:image="http://www.google.com/schemas/sitemap-image/1.1"')
            && str_contains($xml, 'xmlns:video="http://www.google.com/schemas/sitemap-video/1.1"')
            && str_contains($xml, 'xmlns:news="http://www.google.com/schemas/sitemap-news/0.9"')
            && str_contains($xml, '<xhtml:link')
            && str_contains($xml, '<image:image>')
            && str_contains($xml, '<video:video>')
            && str_contains($xml, '<news:news>');
    })(),
);

testPhase7ESitemapXmlStringRendererTestAssertSameValue(
    'empty URL set renders safely',
    $xmlHeader
    . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"/>' . "\n",
    $renderer->renderUrlSet([]),
);

testPhase7ESitemapXmlStringRendererTestAssertThrowsSeoException('invalid URL entry throws existing module exception style', static function () use ($renderer): void {
    $renderer->renderUrlEntry(['lastmod' => '2026-07-01']);
});

testPhase7ESitemapXmlStringRendererTestAssertThrowsSeoException('invalid raw array loc throws existing module exception style', static function () use ($renderer): void {
    $renderer->renderUrlEntry(['loc' => 'not-a-url']);
});

testPhase7ESitemapXmlStringRendererTestAssertThrowsSeoException('invalid raw array date-only lastmod throws module exception', static function () use ($renderer): void {
    $renderer->renderUrlEntry([
        'loc' => 'https://example.com/invalid-date',
        'lastmod' => '2026-02-31',
    ]);
});

testPhase7ESitemapXmlStringRendererTestAssertThrowsSeoException('invalid raw array calendar ATOM lastmod throws module exception', static function () use ($renderer): void {
    $renderer->renderUrlEntry([
        'loc' => 'https://example.com/invalid-atom-date',
        'lastmod' => '2026-02-31T10:00:00+00:00',
    ]);
});

testPhase7ESitemapXmlStringRendererTestAssertThrowsSeoException('invalid raw array changefreq throws module exception', static function () use ($renderer): void {
    $renderer->renderUrlEntry([
        'loc' => 'https://example.com/invalid-changefreq',
        'changefreq' => 'invalid',
    ]);
});

testPhase7ESitemapXmlStringRendererTestAssertThrowsSeoException('negative raw array priority throws module exception', static function () use ($renderer): void {
    $renderer->renderUrlEntry([
        'loc' => 'https://example.com/negative-priority',
        'priority' => -0.1,
    ]);
});

testPhase7ESitemapXmlStringRendererTestAssertThrowsSeoException('raw array priority above one throws module exception', static function () use ($renderer): void {
    $renderer->renderUrlEntry([
        'loc' => 'https://example.com/high-priority',
        'priority' => 1.1,
    ]);
});

testPhase7ESitemapXmlStringRendererTestAssertThrowsSeoException('raw array priority above one integer throws module exception', static function () use ($renderer): void {
    $renderer->renderUrlEntry([
        'loc' => 'https://example.com/high-integer-priority',
        'priority' => 2,
    ]);
});

testPhase7ESitemapXmlStringRendererTestAssertThrowsSeoException('non-numeric raw array priority throws module exception', static function () use ($renderer): void {
    $renderer->renderUrlEntry([
        'loc' => 'https://example.com/non-numeric-priority',
        'priority' => 'not-a-number',
    ]);
});

testPhase7ESitemapXmlStringRendererTestAssertThrowsSeoException('non-array non-DTO URL entry throws existing module exception style', static function () use ($renderer): void {
    $renderer->renderUrlEntry('https://example.com/raw-string');
});

$generatorOutput = (new SitemapGeneratorService())->generateUrlSitemap([$firstUrl])->xml;
testPhase7ESitemapXmlStringRendererTestAssertSameValue(
    'existing sitemap generator behavior remains unchanged',
    $xmlHeader
    . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"><url><loc>https://example.com/articles/one</loc><lastmod>2026-07-01</lastmod><changefreq>daily</changefreq><priority>0.8</priority></url></urlset>' . "\n",
    $generatorOutput,
);

testPhase7ESitemapXmlStringRendererTestAssertSameValue(
    'existing Phase 7A renderer behavior remains unchanged',
    '<script type="application/ld+json">{"@type":"WebPage"}</script>',
    (new JsonLdScriptRenderer())->render(['@type' => 'WebPage']),
);

testPhase7ESitemapXmlStringRendererTestAssertSameValue(
    'existing Phase 7C fluent builder behavior remains unchanged',
    '<title>Phase 7E check</title>' . "\n"
    . '<meta name="robots" content="index,follow">' . "\n"
    . '<script type="application/ld+json">{"@type":"WebPage"}</script>',
    (new FluentSeoBuilder())
        ->title('Phase 7E check')
        ->schema(['@type' => 'WebPage'])
        ->render(new SeoHeadHtmlRenderer()),
);

testPhase7ESitemapXmlStringRendererTestAssertSameValue(
    'existing Phase 7D Spatie adapter behavior remains unchanged',
    ['@type' => 'Article', 'headline' => 'Phase 7E unchanged'],
    (new SpatieSchemaAdapter())->toJsonLdSchemaDTO(new Phase7EFakeSpatieSchema())->jsonSerialize(),
);

foreach ([[0.85, '0.85'], [0.25, '0.25'], [0.8, '0.8'], [0.1 + 0.2, '0.3'], [0.123456, '0.123456'], [0.0, '0.0'], [1.0, '1.0']] as [$priority, $expectedPriority]) {
    foreach ([new SitemapUrlDTO('https://example.com/p', priority: $priority), ['loc' => 'https://example.com/p', 'priority' => $priority]] as $priorityEntry) {
        $priorityXml = (new SitemapXmlStringRenderer())->renderUrlEntry($priorityEntry);
        preg_match('~<priority>(.*)</priority>~', $priorityXml, $priorityMatch);
        testPhase7ESitemapXmlStringRendererTestAssertSameValue('priority ' . $expectedPriority, $expectedPriority, $priorityMatch[1] ?? null);
    }
}

echo "Phase 7E sitemap XML string renderer tests passed.\n";
