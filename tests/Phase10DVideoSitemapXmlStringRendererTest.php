<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use Maatify\Seo\Exception\SeoExceptionInterface;
use Maatify\Seo\Exception\SeoInvalidArgumentException;
use Maatify\Seo\Sitemap\DTO\SitemapAlternateUrlDTO;
use Maatify\Seo\Sitemap\DTO\SitemapImageDTO;
use Maatify\Seo\Sitemap\DTO\SitemapUrlDTO;
use Maatify\Seo\Sitemap\DTO\SitemapVideoDTO;
use Maatify\Seo\Sitemap\Mapper\SitemapXmlStringRenderer;

function assertSameValue10D(string $label, mixed $expected, mixed $actual): void
{
    if ($expected !== $actual) {
        fwrite(STDERR, "Assertion failed: {$label}\nExpected:\n" . var_export($expected, true) . "\nActual:\n" . var_export($actual, true) . "\n");
        exit(1);
    }
}

function assertTrueValue10D(string $label, bool $actual): void
{
    if (!$actual) {
        fwrite(STDERR, "Assertion failed: {$label}\n");
        exit(1);
    }
}

function assertThrowsSeoException10D(string $label, callable $callback): void
{
    try {
        $callback();
    } catch (SeoExceptionInterface $exception) {
        assertTrueValue10D($label . ' uses invalid argument exception', $exception instanceof SeoInvalidArgumentException);
        return;
    } catch (RuntimeException $exception) {
        fwrite(STDERR, "Assertion failed: {$label}\nUnexpected raw RuntimeException: {$exception->getMessage()}\n");
        exit(1);
    }

    fwrite(STDERR, "Assertion failed: {$label}\nExpected SEO module exception.\n");
    exit(1);
}

$renderer = new SitemapXmlStringRenderer();
$xmlHeader = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";

$dtoUrl = new SitemapUrlDTO(
    loc: 'https://example.com/video-page',
    videos: [
        new SitemapVideoDTO(
            thumbnailLoc: 'https://cdn.example.com/videos/thumb.jpg',
            title: 'Video title',
            description: 'Video description',
            contentLoc: 'https://cdn.example.com/videos/video.mp4',
        ),
    ],
);

$validAtomVideo = new SitemapVideoDTO(
    thumbnailLoc: 'https://cdn.example.com/videos/valid-atom-thumb.jpg',
    title: 'Valid ATOM video',
    description: 'Valid ATOM publication date',
    contentLoc: 'https://cdn.example.com/videos/valid-atom.mp4',
    publicationDate: '2026-07-02T10:00:00+00:00',
);
assertSameValue10D(
    'valid ATOM video publication date remains accepted',
    '2026-07-02T10:00:00+00:00',
    $validAtomVideo->publicationDate,
);

$arrayUrl = [
    'loc' => 'https://example.com/video-page-2',
    'videos' => [[
        'thumbnailLoc' => 'https://cdn.example.com/videos/thumb-2.jpg',
        'title' => 'Video title 2',
        'description' => 'Video description 2',
        'contentLoc' => null,
        'playerLoc' => 'https://player.example.com/videos/2',
        'duration' => 120,
        'publicationDate' => '2026-07-01',
    ]],
];

assertSameValue10D(
    'DTO URL entry renders video sitemap tags with local namespace',
    $xmlHeader
    . '<url xmlns:video="http://www.google.com/schemas/sitemap-video/1.1"><loc>https://example.com/video-page</loc><video:video><video:thumbnail_loc>https://cdn.example.com/videos/thumb.jpg</video:thumbnail_loc><video:title>Video title</video:title><video:description>Video description</video:description><video:content_loc>https://cdn.example.com/videos/video.mp4</video:content_loc></video:video></url>' . "\n",
    $renderer->renderUrlEntry($dtoUrl),
);

assertSameValue10D(
    'array URL entry renders video sitemap tags with local namespace',
    $xmlHeader
    . '<url xmlns:video="http://www.google.com/schemas/sitemap-video/1.1"><loc>https://example.com/video-page-2</loc><video:video><video:thumbnail_loc>https://cdn.example.com/videos/thumb-2.jpg</video:thumbnail_loc><video:title>Video title 2</video:title><video:description>Video description 2</video:description><video:player_loc>https://player.example.com/videos/2</video:player_loc><video:duration>120</video:duration><video:publication_date>2026-07-01</video:publication_date></video:video></url>' . "\n",
    $renderer->renderUrlEntry($arrayUrl),
);

assertSameValue10D(
    'one URL entry renders multiple videos in input order',
    $xmlHeader
    . '<url xmlns:video="http://www.google.com/schemas/sitemap-video/1.1"><loc>https://example.com/video-library</loc><video:video><video:thumbnail_loc>https://cdn.example.com/videos/library-one.jpg</video:thumbnail_loc><video:title>Library video one</video:title><video:description>First library video</video:description><video:content_loc>https://cdn.example.com/videos/library-one.mp4</video:content_loc></video:video><video:video><video:thumbnail_loc>https://cdn.example.com/videos/library-two.jpg</video:thumbnail_loc><video:title>Library video two</video:title><video:description>Second library video</video:description><video:content_loc>https://cdn.example.com/videos/library-two.mp4</video:content_loc></video:video></url>' . "\n",
    $renderer->renderUrlEntry([
        'loc' => 'https://example.com/video-library',
        'videos' => [
            [
                'thumbnailLoc' => 'https://cdn.example.com/videos/library-one.jpg',
                'title' => 'Library video one',
                'description' => 'First library video',
                'contentLoc' => 'https://cdn.example.com/videos/library-one.mp4',
            ],
            [
                'thumbnailLoc' => 'https://cdn.example.com/videos/library-two.jpg',
                'title' => 'Library video two',
                'description' => 'Second library video',
                'contentLoc' => 'https://cdn.example.com/videos/library-two.mp4',
            ],
        ],
    ]),
);

assertSameValue10D(
    'full URL set with videos declares video namespace once on urlset',
    $xmlHeader
    . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:video="http://www.google.com/schemas/sitemap-video/1.1"><url><loc>https://example.com/video-page</loc><video:video><video:thumbnail_loc>https://cdn.example.com/videos/thumb.jpg</video:thumbnail_loc><video:title>Video title</video:title><video:description>Video description</video:description><video:content_loc>https://cdn.example.com/videos/video.mp4</video:content_loc></video:video></url><url><loc>https://example.com/video-page-2</loc><video:video><video:thumbnail_loc>https://cdn.example.com/videos/thumb-2.jpg</video:thumbnail_loc><video:title>Video title 2</video:title><video:description>Video description 2</video:description><video:player_loc>https://player.example.com/videos/2</video:player_loc><video:duration>120</video:duration><video:publication_date>2026-07-01</video:publication_date></video:video></url></urlset>' . "\n",
    $renderer->renderUrlSet([$dtoUrl, $arrayUrl]),
);

assertSameValue10D(
    'full URL set without videos remains unchanged and omits video namespace',
    $xmlHeader
    . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"><url><loc>https://example.com/plain</loc></url></urlset>' . "\n",
    $renderer->renderUrlSet([['loc' => 'https://example.com/plain']]),
);

$combinedUrl = new SitemapUrlDTO(
    loc: 'https://example.com/en/video-product',
    alternates: [new SitemapAlternateUrlDTO('en', 'https://example.com/en/video-product')],
    images: [new SitemapImageDTO('https://cdn.example.com/products/product-1.jpg', 'Product 1')],
    videos: [new SitemapVideoDTO('https://cdn.example.com/videos/thumb.jpg', 'Video title', 'Video description', 'https://cdn.example.com/videos/video.mp4')],
);

assertSameValue10D(
    'URL entry with alternates images and videos declares all local namespaces',
    $xmlHeader
    . '<url xmlns:xhtml="http://www.w3.org/1999/xhtml" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1" xmlns:video="http://www.google.com/schemas/sitemap-video/1.1"><loc>https://example.com/en/video-product</loc><xhtml:link rel="alternate" hreflang="en" href="https://example.com/en/video-product"/><image:image><image:loc>https://cdn.example.com/products/product-1.jpg</image:loc><image:title>Product 1</image:title></image:image><video:video><video:thumbnail_loc>https://cdn.example.com/videos/thumb.jpg</video:thumbnail_loc><video:title>Video title</video:title><video:description>Video description</video:description><video:content_loc>https://cdn.example.com/videos/video.mp4</video:content_loc></video:video></url>' . "\n",
    $renderer->renderUrlEntry($combinedUrl),
);

assertSameValue10D(
    'URL set with alternates images and videos declares all namespaces',
    $xmlHeader
    . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1" xmlns:video="http://www.google.com/schemas/sitemap-video/1.1"><url><loc>https://example.com/en/video-product</loc><xhtml:link rel="alternate" hreflang="en" href="https://example.com/en/video-product"/><image:image><image:loc>https://cdn.example.com/products/product-1.jpg</image:loc><image:title>Product 1</image:title></image:image><video:video><video:thumbnail_loc>https://cdn.example.com/videos/thumb.jpg</video:thumbnail_loc><video:title>Video title</video:title><video:description>Video description</video:description><video:content_loc>https://cdn.example.com/videos/video.mp4</video:content_loc></video:video></url></urlset>' . "\n",
    $renderer->renderUrlSet([$combinedUrl]),
);

assertSameValue10D(
    'XML special characters in video fields are escaped safely',
    $xmlHeader
    . '<url xmlns:video="http://www.google.com/schemas/sitemap-video/1.1"><loc>https://example.com/search</loc><video:video><video:thumbnail_loc>https://cdn.example.com/thumb.jpg?x=1&amp;y=2</video:thumbnail_loc><video:title>Video &amp; &lt;tag&gt;</video:title><video:description>Description &quot;quoted&quot; &amp; safe</video:description><video:content_loc>https://cdn.example.com/video.mp4?x=1&amp;y=2</video:content_loc></video:video></url>' . "\n",
    $renderer->renderUrlEntry([
        'loc' => 'https://example.com/search',
        'videos' => [[
            'thumbnailLoc' => 'https://cdn.example.com/thumb.jpg?x=1&y=2',
            'title' => 'Video & <tag>',
            'description' => 'Description "quoted" & safe',
            'contentLoc' => 'https://cdn.example.com/video.mp4?x=1&y=2',
        ]],
    ]),
);

$videoOptions = [
    'publicationDate' => '2026-07-01',
    'expirationDate' => '2027-07-01T10:00:00+03:00',
    'rating' => 4.25,
    'viewCount' => 0,
    'familyFriendly' => false,
    'countries' => ['eg', 'SA'],
    'countryRelationship' => 'deny',
    'platforms' => ['web', 'TV'],
    'requiresSubscription' => true,
    'uploader' => 'Tom & Co',
    'uploaderInfo' => 'https://example.com/users/tom?a=1&b=2',
    'live' => true,
    'tags' => ['steak', 'صيف'],
];
$requiredVideoFields = ['thumbnailLoc' => 'https://cdn.example.com/t.jpg', 'title' => 'Title', 'description' => 'Description', 'contentLoc' => 'https://cdn.example.com/v.mp4'];
$optionalVideoXml = $xmlHeader
    . '<url xmlns:video="http://www.google.com/schemas/sitemap-video/1.1"><loc>https://example.com/v</loc><video:video><video:thumbnail_loc>https://cdn.example.com/t.jpg</video:thumbnail_loc><video:title>Title</video:title><video:description>Description</video:description><video:content_loc>https://cdn.example.com/v.mp4</video:content_loc>'
    . '<video:expiration_date>2027-07-01T10:00:00+03:00</video:expiration_date><video:rating>4.25</video:rating><video:view_count>0</video:view_count><video:publication_date>2026-07-01</video:publication_date><video:tag>steak</video:tag><video:tag>صيف</video:tag><video:family_friendly>no</video:family_friendly><video:restriction relationship="deny">EG SA</video:restriction><video:requires_subscription>yes</video:requires_subscription><video:uploader info="https://example.com/users/tom?a=1&amp;b=2">Tom &amp; Co</video:uploader><video:platform relationship="allow">web tv</video:platform><video:live>yes</video:live></video:video></url>' . "\n";
$optionalVideo = new SitemapVideoDTO(...($requiredVideoFields + $videoOptions));
assertSameValue10D('DTO optional video tags follow the schema order', $optionalVideoXml, $renderer->renderUrlEntry(new SitemapUrlDTO(loc: 'https://example.com/v', videos: [$optionalVideo])));
assertSameValue10D('array optional video tags match the DTO output', $optionalVideoXml, $renderer->renderUrlEntry(['loc' => 'https://example.com/v', 'videos' => [$requiredVideoFields + $videoOptions]]));
assertSameValue10D('serialized optional video tags match the DTO output', $optionalVideoXml, $renderer->renderUrlEntry((new SitemapUrlDTO(loc: 'https://example.com/v', videos: [$optionalVideo]))->jsonSerialize()));
assertSameValue10D('a tiny video rating stays a plain decimal', true, str_contains($renderer->renderUrlEntry(['loc' => 'https://example.com/v', 'videos' => [['rating' => 0.00001] + $requiredVideoFields]]), '<video:rating>0.00001</video:rating>'));
foreach ([
    ['expirationDate' => '2027-07'],
    ['rating' => 5.1],
    ['rating' => -0.1],
    ['rating' => NAN],
    ['viewCount' => -1],
    ['countries' => ['Egypt']],
    ['countries' => [' ']],
    ['countries' => ['EG'], 'countryRelationship' => 'block'],
    ['platforms' => ['desktop']],
    ['platforms' => ['web'], 'platformRelationship' => 'Allow'],
    ['uploader' => str_repeat('ص', 256)],
    ['uploaderInfo' => 'https://example.com/tom'],
    ['uploader' => 'Tom', 'uploaderInfo' => '/tom'],
    ['tags' => array_fill(0, 33, 'tag')],
    ['tags' => [1]],
] as $invalidVideoOptions) {
    $invalidVideoLabel = 'invalid video option ' . implode(', ', array_keys($invalidVideoOptions));
    assertThrowsSeoException10D($invalidVideoLabel . ' in a DTO', static fn() => (new ReflectionClass(SitemapVideoDTO::class))->newInstanceArgs($requiredVideoFields + $invalidVideoOptions));
    assertThrowsSeoException10D($invalidVideoLabel . ' in an array', static fn() => $renderer->renderUrlEntry(['loc' => 'https://example.com/v', 'videos' => [$requiredVideoFields + $invalidVideoOptions]]));
}
foreach (['familyFriendly' => 'yes', 'requiresSubscription' => 1, 'live' => 'no', 'tags' => 'steak'] as $videoField => $wrongType) {
    assertThrowsSeoException10D("array video {$videoField} with a wrong type", static fn() => $renderer->renderUrlEntry(['loc' => 'https://example.com/v', 'videos' => [[$videoField => $wrongType] + $requiredVideoFields]]));
}
new SitemapVideoDTO(...($requiredVideoFields + ['uploader' => str_repeat('ص', 255), 'tags' => array_fill(0, 32, 'tag')]));

assertThrowsSeoException10D('empty video thumbnailLoc throws module exception', static fn() => new SitemapVideoDTO(' ', 'Title', 'Description', 'https://cdn.example.com/video.mp4'));
assertThrowsSeoException10D('invalid video thumbnail URL format throws module exception', static fn() => new SitemapVideoDTO('not-a-url', 'Title', 'Description', 'https://cdn.example.com/video.mp4'));
assertThrowsSeoException10D('empty video title throws module exception', static fn() => new SitemapVideoDTO('https://cdn.example.com/thumb.jpg', ' ', 'Description', 'https://cdn.example.com/video.mp4'));
assertThrowsSeoException10D('empty video description throws module exception', static fn() => new SitemapVideoDTO('https://cdn.example.com/thumb.jpg', 'Title', ' ', 'https://cdn.example.com/video.mp4'));
assertThrowsSeoException10D('missing contentLoc and playerLoc throws module exception', static fn() => new SitemapVideoDTO('https://cdn.example.com/thumb.jpg', 'Title', 'Description'));
assertThrowsSeoException10D('invalid contentLoc throws module exception', static fn() => new SitemapVideoDTO('https://cdn.example.com/thumb.jpg', 'Title', 'Description', 'not-a-url'));
assertThrowsSeoException10D('invalid playerLoc throws module exception', static fn() => new SitemapVideoDTO('https://cdn.example.com/thumb.jpg', 'Title', 'Description', null, 'not-a-url'));
assertThrowsSeoException10D('invalid duration throws module exception', static fn() => new SitemapVideoDTO('https://cdn.example.com/thumb.jpg', 'Title', 'Description', 'https://cdn.example.com/video.mp4', duration: 0));
assertThrowsSeoException10D('invalid publication date throws module exception', static fn() => new SitemapVideoDTO('https://cdn.example.com/thumb.jpg', 'Title', 'Description', 'https://cdn.example.com/video.mp4', publicationDate: '2026-02-31'));
assertThrowsSeoException10D('invalid calendar ATOM publication date throws module exception', static fn() => new SitemapVideoDTO('https://cdn.example.com/thumb.jpg', 'Title', 'Description', 'https://cdn.example.com/video.mp4', publicationDate: '2026-02-31T10:00:00+00:00'));
assertThrowsSeoException10D('non-list videos throws module exception', static fn() => $renderer->renderUrlEntry([
    'loc' => 'https://example.com/video',
    'videos' => ['first' => ['thumbnailLoc' => 'https://cdn.example.com/thumb.jpg']],
]));
assertThrowsSeoException10D('invalid video entry shape throws module exception', static fn() => $renderer->renderUrlEntry([
    'loc' => 'https://example.com/video',
    'videos' => [['https://cdn.example.com/thumb.jpg']],
]));
assertThrowsSeoException10D('array video with invalid duration throws module exception', static fn() => $renderer->renderUrlEntry([
    'loc' => 'https://example.com/video',
    'videos' => [['thumbnailLoc' => 'https://cdn.example.com/thumb.jpg', 'title' => 'Title', 'description' => 'Description', 'contentLoc' => 'https://cdn.example.com/video.mp4', 'duration' => '1.5']],
]));

assertSameValue10D(
    'empty optional video strings normalize away',
    $xmlHeader
    . '<url xmlns:video="http://www.google.com/schemas/sitemap-video/1.1"><loc>https://example.com/video</loc><video:video><video:thumbnail_loc>https://cdn.example.com/thumb.jpg</video:thumbnail_loc><video:title>Title</video:title><video:description>Description</video:description><video:content_loc>https://cdn.example.com/video.mp4</video:content_loc></video:video></url>' . "\n",
    $renderer->renderUrlEntry([
        'loc' => 'https://example.com/video',
        'videos' => [['thumbnailLoc' => 'https://cdn.example.com/thumb.jpg', 'title' => 'Title', 'description' => 'Description', 'contentLoc' => 'https://cdn.example.com/video.mp4', 'playerLoc' => '', 'publicationDate' => ' ']],
    ]),
);

assertTrueValue10D(
    'renderer returns XML string only',
    testRuntimeIsString($renderer->renderUrlSet([$dtoUrl])) && str_starts_with($renderer->renderUrlSet([$dtoUrl]), $xmlHeader),
);

echo "Phase 10D video sitemap XML string renderer tests passed.\n";
