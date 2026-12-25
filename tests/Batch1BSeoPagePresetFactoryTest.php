<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use Maatify\Seo\Exception\SeoInvalidArgumentException;
use Maatify\Seo\Metadata\DTO\MetaTagsDTO;
use Maatify\Seo\JsonLd\DTO\JsonLdSchemaDTO;
use Maatify\Seo\Page\DTO\SeoPagePresetOutputDTO;
use Maatify\Seo\Page\Factory\SeoPagePresetFactory;
use Maatify\Seo\Robots\Builder\MetaRobotsBuilder;

$failures = 0;

function testBatch1BSeoPagePresetFactoryTestAssertSameValue(mixed $expected, mixed $actual, string $message): void
{
    global $failures;
    /** @var int $failures */
    if ($expected !== $actual) {
        $failures++;
        echo "FAIL: $message\n";
        echo '  Expected: ' . print_r($expected, true) . "\n";
        echo '  Actual:   ' . print_r($actual, true) . "\n";
    }
}

function testBatch1BSeoPagePresetFactoryTestAssertTrueValue(bool $actual, string $message): void
{
    testBatch1BSeoPagePresetFactoryTestAssertSameValue(true, $actual, $message);
}

function assertContainsValue(string $needle, string $haystack, string $message): void
{
    testBatch1BSeoPagePresetFactoryTestAssertTrueValue(str_contains($haystack, $needle), $message);
}

function assertThrowsSeoInvalidArgument(callable $callback, string $message): void
{
    global $failures;
    /** @var int $failures */
    try {
        $callback();
    } catch (SeoInvalidArgumentException) {
        return;
    }

    $failures++;
    echo "FAIL: $message\n  Expected SeoInvalidArgumentException.\n";
}

echo "Running Batch 1B SEO Page Preset Factory Tests...\n\n";

$generic = SeoPagePresetFactory::generic('About Us', 'About our company', [
    'canonicalBaseUrl' => 'https://example.com',
    'canonicalPath' => '/about',
    'queryParams' => ['utm_source' => 'x', 'page' => 2],
    'allowedQueryParams' => ['page'],
    'robots' => ['index', 'follow', 'max-image-preview:large'],
    'imageUrl' => 'https://example.com/about.jpg',
    'siteName' => 'Example',
    'locale' => 'en_US',
    'twitterSite' => '@example',
]);

testBatch1BSeoPagePresetFactoryTestAssertSameValue(MetaTagsDTO::class, $generic->metaTags::class, 'Generic preset builds MetaTagsDTO');
testBatch1BSeoPagePresetFactoryTestAssertSameValue('https://example.com/about?page=2', $generic->canonicalUrl, 'Generic preset uses CanonicalUrlBuilder behavior');
testBatch1BSeoPagePresetFactoryTestAssertSameValue('index, follow, max-image-preview:large', $generic->robots, 'Robots array uses MetaRobotsBuilder output');
assertContainsValue('property="og:title"', $generic->socialHtml, 'Social preview includes Open Graph fields');
assertContainsValue('name="twitter:card"', $generic->socialHtml, 'Social preview includes Twitter fields');
$fullSocial = SeoPagePresetFactory::generic('About "us"', "It's a description", [
    'canonicalUrl' => 'https://example.com/about?a=1&b=2',
    'imageUrl' => 'https://example.com/a.jpg',
    'siteName' => 'Example',
    'locale' => 'ar_EG',
    'twitterSite' => '@example',
    'twitterCreator' => '@jane',
]);
foreach (['og:site_name', 'og:locale', 'twitter:site', 'twitter:creator'] as $socialName) {
    assertContainsValue('="' . $socialName . '"', $fullSocial->html, 'Full HTML includes ' . $socialName);
}
$blankSocial = SeoPagePresetFactory::generic('About', ' ', ['imageUrl' => ' ', 'siteName' => ' ', 'twitterCard' => ' ']);
testBatch1BSeoPagePresetFactoryTestAssertSameValue(['og:title', 'og:type', 'twitter:title'], array_column($blankSocial->socialTags, 'name'), 'Blank social values render no tag');
foreach ([$generic, $fullSocial, $blankSocial] as $preset) {
    assertContainsValue("\n" . $preset->socialHtml . "\n", $preset->html, 'Full HTML contains the exact social HTML');
    testBatch1BSeoPagePresetFactoryTestAssertSameValue(count($preset->socialTags), preg_match_all('/<meta (?:property="og:|name="twitter:)/', $preset->html), 'Full HTML holds each social tag once');
}
assertContainsValue('<link rel="canonical" href="https://example.com/about?page=2">', $generic->html, 'Full HTML includes canonical link');

$robotsBuilder = (new MetaRobotsBuilder())->noIndex()->noFollow();
$noIndex = SeoPagePresetFactory::generic('Private', null, ['robots' => $robotsBuilder]);
testBatch1BSeoPagePresetFactoryTestAssertSameValue('noindex, nofollow', $noIndex->robots, 'Robots builder instance output is used');

$extra = new JsonLdSchemaDTO(['@context' => 'https://schema.org', '@type' => 'Thing', 'name' => 'Extra']);
$product = SeoPagePresetFactory::product('Blue Shirt', 'Cotton shirt', [
    'name' => 'Blue Shirt',
    'sku' => 'SKU-1',
    'brand' => 'Example Brand',
    'price' => '29.99',
    'currency' => 'USD',
], ['canonicalUrl' => 'https://example.com/products/blue-shirt', 'extraSchemas' => [$extra]]);
/** @var list<array<string, mixed>> $productSchemas */
$productSchemas = $product->toArray()['schemas'];
testBatch1BSeoPagePresetFactoryTestAssertSameValue('Product', $productSchemas[0]['@type'], 'Product preset includes Product JSON-LD schema');
testBatch1BSeoPagePresetFactoryTestAssertSameValue('Thing', $productSchemas[1]['@type'], 'Extra schemas are preserved');

$category = SeoPagePresetFactory::category('Shirts', 'All shirts', [
    ['url' => 'https://example.com/products/blue-shirt', 'name' => 'Blue Shirt'],
]);
testBatch1BSeoPagePresetFactoryTestAssertSameValue('ItemList', ((array) ((array) $category->toArray()['schemas'])[0])['@type'], 'Category preset includes ItemList JSON-LD schema');

$article = SeoPagePresetFactory::article('Launch News', 'Product launch', [
    'author' => 'Jane Doe',
    'datePublished' => '2026-07-04',
    'publisher' => 'Example',
], ['canonicalUrl' => 'https://example.com/news/launch']);
testBatch1BSeoPagePresetFactoryTestAssertSameValue('Article', ((array) ((array) $article->toArray()['schemas'])[0])['@type'], 'Article preset includes Article JSON-LD schema');

$articleData = ['author' => 'Jane Doe', 'datePublished' => '2026-07-04', 'dateModified' => '2026-07-05', 'section' => 'News'];
$articleTags = static fn(SeoPagePresetOutputDTO $preset): array => array_column(array_filter($preset->socialTags, static fn(array $tag): bool => str_starts_with($tag['name'], 'article:')), 'content', 'name');
testBatch1BSeoPagePresetFactoryTestAssertSameValue(['article:published_time' => '2026-07-04'], $articleTags($article), 'Article preset adds the published time');
testBatch1BSeoPagePresetFactoryTestAssertSameValue(
    ['article:published_time' => '2026-07-04', 'article:modified_time' => '2026-07-05', 'article:section' => 'News'],
    $articleTags(SeoPagePresetFactory::article('Launch News', null, $articleData)),
    'Article preset adds dates and section, and leaves out the author name',
);
testBatch1BSeoPagePresetFactoryTestAssertSameValue([], $articleTags(SeoPagePresetFactory::article('Launch News', null, $articleData, ['openGraphType' => 'website'])), 'article tags belong to the article type only');

$home = SeoPagePresetFactory::home('Example', 'Homepage', ['canonicalUrl' => 'https://example.com']);
testBatch1BSeoPagePresetFactoryTestAssertSameValue('WebSite', ((array) ((array) $home->toArray()['schemas'])[0])['@type'], 'Home preset includes WebSite JSON-LD schema');

$breadcrumb = SeoPagePresetFactory::breadcrumb('Blue Shirt', 'Cotton shirt', [
    ['name' => 'Home', 'url' => 'https://example.com'],
    ['name' => 'Shirts', 'url' => 'https://example.com/shirts'],
]);
testBatch1BSeoPagePresetFactoryTestAssertSameValue('BreadcrumbList', ((array) ((array) $breadcrumb->toArray()['schemas'])[1])['@type'], 'Breadcrumb-enabled preset includes BreadcrumbList JSON-LD schema');

assertThrowsSeoInvalidArgument(static fn() => SeoPagePresetFactory::generic('', 'Missing title'), 'Empty title is rejected');
assertThrowsSeoInvalidArgument(static fn() => SeoPagePresetFactory::product('Bad Product', null, []), 'Broken product required data is rejected');
assertThrowsSeoInvalidArgument(static fn() => SeoPagePresetFactory::article('Bad Article', null, ['author' => 'Jane']), 'Broken article required data is rejected');
/** @phpstan-ignore argument.type */
assertThrowsSeoInvalidArgument(static fn() => SeoPagePresetFactory::breadcrumb('Bad Breadcrumb', null, [['name' => 'Home']]), 'Invalid breadcrumb shape is rejected');
$openBreadcrumb = (array) ((array) SeoPagePresetFactory::breadcrumb('Shirt', null, [
    ['name' => 'Home', 'url' => 'https://example.com'],
    ['name' => 'Shirt', 'url' => null],
])->toArray()['schemas'])[1];
testBatch1BSeoPagePresetFactoryTestAssertSameValue([
    ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => 'https://example.com'],
    ['@type' => 'ListItem', 'position' => 2, 'name' => 'Shirt'],
], $openBreadcrumb['itemListElement'], 'Last breadcrumb may have a null url');
assertThrowsSeoInvalidArgument(static fn() => SeoPagePresetFactory::breadcrumb('Bad Breadcrumb', null, [['name' => 'Home', 'url' => null], ['name' => 'Shirt', 'url' => 'https://example.com/shirt']]), 'Only the last breadcrumb may have a null url');
assertThrowsSeoInvalidArgument(static fn() => SeoPagePresetFactory::generic('Bad Query', null, ['canonicalBaseUrl' => 'https://example.com', 'queryParams' => ['nested' => ['bad']]]), 'Invalid canonical query parameter values are rejected');
assertThrowsSeoInvalidArgument(static fn() => SeoPagePresetFactory::generic('Bad Allowed Query', null, ['canonicalBaseUrl' => 'https://example.com', 'allowedQueryParams' => ['page', 1]]), 'Invalid allowed query parameter lists are rejected');
assertThrowsSeoInvalidArgument(static fn() => SeoPagePresetFactory::product('Bad Image Product', null, ['name' => 'Product', 'image' => ['ok.jpg', 123]]), 'Invalid product image lists are rejected');
assertThrowsSeoInvalidArgument(static fn() => SeoPagePresetFactory::article('Bad Publisher', null, ['author' => 'Jane', 'datePublished' => '2026-07-04', 'publisher' => []]), 'Invalid article publisher data is rejected');
assertThrowsSeoInvalidArgument(static fn() => SeoPagePresetFactory::article('Bad Article Image', null, ['author' => 'Jane', 'datePublished' => '2026-07-04', 'image' => ['ok.jpg', 123]]), 'Invalid article image lists are rejected');

testBatch1BSeoPagePresetFactoryTestAssertTrueValue(!str_contains($generic->html, 'Illuminate\\') && !str_contains($generic->html, 'Symfony\\') && !str_contains($generic->html, 'Response'), 'Preset output has no framework or HTTP coupling');

echo "\n";
/** @var int $failures */
if ($failures > 0) {
    echo "FAILED with $failures errors.\n";
    exit(1);
}

echo "SUCCESS: All tests passed.\n";
exit(0);
