<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use Maatify\Seo\JsonLd\Builder\AboutPageJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\CollectionPageJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\ContactPageJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\ProfilePageJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\SearchResultsPageJsonLdBuilder;

function assertSameValue13K(string $label, mixed $expected, mixed $actual): void
{
    if ($expected !== $actual) {
        fwrite(STDERR, "Assertion failed: {$label}\nExpected:\n" . var_export($expected, true) . "\nActual:\n" . var_export($actual, true) . "\n");
        exit(1);
    }
}

function assertTrueValue13K(string $label, bool $actual): void
{
    if (!$actual) {
        fwrite(STDERR, "Assertion failed: {$label}\n");
        exit(1);
    }
}

// 1. AboutPageJsonLdBuilder Tests
$aboutBuilder = new AboutPageJsonLdBuilder();
assertSameValue13K('AboutPage seeds defaults', [
    '@context' => 'https://schema.org',
    '@type' => 'AboutPage',
], $aboutBuilder->toArray());

$aboutSchema = $aboutBuilder
    ->setName('About Us')
    ->setUrl('https://example.com/about')
    ->setDescription('Learn more about us')
    ->setIsPartOf('https://example.com')
    ->setBreadcrumb('https://example.com/about#breadcrumb')
    ->setPrimaryImageOfPage('https://example.com/image.jpg')
    ->setDatePublished('2023-01-01')
    ->setDateModified('2023-10-01')
    ->setAbout('Our Company')
    ->setMainEntity(['@type' => 'Organization', 'name' => 'Acme Corp'])
    ->toArray();

assertSameValue13K('AboutPage full schema string normalization', [
    '@context' => 'https://schema.org',
    '@type' => 'AboutPage',
    'name' => 'About Us',
    'url' => 'https://example.com/about',
    'description' => 'Learn more about us',
    'isPartOf' => ['@type' => 'WebSite', 'url' => 'https://example.com'],
    'breadcrumb' => ['@type' => 'BreadcrumbList', '@id' => 'https://example.com/about#breadcrumb'],
    'primaryImageOfPage' => ['@type' => 'ImageObject', 'url' => 'https://example.com/image.jpg'],
    'datePublished' => '2023-01-01',
    'dateModified' => '2023-10-01',
    'about' => ['@type' => 'Thing', 'name' => 'Our Company'],
    'mainEntity' => ['@type' => 'Organization', 'name' => 'Acme Corp'],
], $aboutSchema);


// 2. ContactPageJsonLdBuilder Tests
$contactBuilder = new ContactPageJsonLdBuilder();
assertSameValue13K('ContactPage seeds defaults', [
    '@context' => 'https://schema.org',
    '@type' => 'ContactPage',
], $contactBuilder->toArray());

$contactSchema = $contactBuilder
    ->setName('Contact Us')
    ->setContactPoint('customer support')
    ->toArray();

assertSameValue13K('ContactPage string normalization', [
    '@context' => 'https://schema.org',
    '@type' => 'ContactPage',
    'name' => 'Contact Us',
    'mainEntity' => ['@type' => 'ContactPoint', 'contactType' => 'customer support'],
], $contactSchema);


// 3. CollectionPageJsonLdBuilder Tests
$collectionBuilder = new CollectionPageJsonLdBuilder();
assertSameValue13K('CollectionPage seeds defaults', [
    '@context' => 'https://schema.org',
    '@type' => 'CollectionPage',
], $collectionBuilder->toArray());

$collectionBuilder->setHasPart(['https://example.com/item1', 'https://example.com/item2']);
assertSameValue13K('CollectionPage setHasPart normalization', [
    ['@type' => 'WebPage', 'url' => 'https://example.com/item1'],
    ['@type' => 'WebPage', 'url' => 'https://example.com/item2'],
], $collectionBuilder->get('hasPart'));

$collectionBuilder->addHasPart(['@type' => 'ItemPage', 'url' => 'https://example.com/item3']);
assertSameValue13K('CollectionPage addHasPart preservation', [
    ['@type' => 'WebPage', 'url' => 'https://example.com/item1'],
    ['@type' => 'WebPage', 'url' => 'https://example.com/item2'],
    ['@type' => 'ItemPage', 'url' => 'https://example.com/item3'],
], $collectionBuilder->get('hasPart'));


// 4. ProfilePageJsonLdBuilder Tests
$profileBuilder = new ProfilePageJsonLdBuilder();
assertSameValue13K('ProfilePage seeds defaults', [
    '@context' => 'https://schema.org',
    '@type' => 'ProfilePage',
], $profileBuilder->toArray());

$profileBuilder->setMainEntity('Jane Doe');
assertSameValue13K('ProfilePage string normalization mainEntity', [
    '@type' => 'Person',
    'name' => 'Jane Doe',
], $profileBuilder->get('mainEntity'));


// 5. SearchResultsPageJsonLdBuilder Tests
$searchBuilder = new SearchResultsPageJsonLdBuilder();
assertSameValue13K('SearchResultsPage seeds defaults', [
    '@context' => 'https://schema.org',
    '@type' => 'SearchResultsPage',
], $searchBuilder->toArray());

$searchBuilder->setQuery('json-ld');
assertSameValue13K('SearchResultsPage query', ['@type' => 'SearchAction', 'query' => 'json-ld'], $searchBuilder->get('mainEntity'));

$searchBuilder->setItemListElement(['https://example.com/r1', 'https://example.com/r2']);
assertSameValue13K('SearchResultsPage setItemListElement', [
    ['@type' => 'ItemList', 'itemListElement' => [
        ['@type' => 'ListItem', 'position' => 1, 'item' => 'https://example.com/r1'],
        ['@type' => 'ListItem', 'position' => 2, 'item' => 'https://example.com/r2'],
    ]],
    ['@type' => 'SearchAction', 'query' => 'json-ld'],
], $searchBuilder->get('mainEntity'));

$searchBuilder->addResult('https://example.com/r3', 'Result 3');
$searchBuilder->addResult(['@type' => 'ListItem', 'item' => 'https://example.com/r4']);
assertSameValue13K('SearchResultsPage addResult', [
    ['@type' => 'ItemList', 'itemListElement' => [
        ['@type' => 'ListItem', 'position' => 1, 'item' => 'https://example.com/r1'],
        ['@type' => 'ListItem', 'position' => 2, 'item' => 'https://example.com/r2'],
        ['@type' => 'ListItem', 'position' => 3, 'item' => 'https://example.com/r3', 'name' => 'Result 3'],
        ['@type' => 'ListItem', 'item' => 'https://example.com/r4', 'position' => 4],
    ]],
    ['@type' => 'SearchAction', 'query' => 'json-ld'],
], $searchBuilder->get('mainEntity'));
assertSameValue13K('SearchResultsPage has only properties of its type', ['@context', '@type', 'mainEntity'], array_keys($searchBuilder->toArray()));
assertSameValue13K('SearchResultsPage results without a query', [
    '@type' => 'ItemList',
    'itemListElement' => [['@type' => 'ListItem', 'position' => 1, 'item' => 'https://example.com/r1']],
], (new SearchResultsPageJsonLdBuilder())->addResult('https://example.com/r1')->get('mainEntity'));

// 6. The added entities stay next to the entity that the caller set.
$product = ['@type' => 'Product', 'name' => 'Desk'];
$contactPoint = ['@type' => 'ContactPoint', 'contactType' => 'support'];
$itemList = ['@type' => 'ItemList', 'itemListElement' => [['@type' => 'ListItem', 'position' => 1, 'item' => 'https://example.com/r1']]];
$searchAction = ['@type' => 'SearchAction', 'query' => 'desk'];
assertSameValue13K('main entity, then results and query', [$product, $itemList, $searchAction], (new SearchResultsPageJsonLdBuilder())->setMainEntity($product)->addResult('https://example.com/r1')->setQuery('desk')->get('mainEntity'));
assertSameValue13K('query and results, then main entity', [$product, $itemList, $searchAction], (new SearchResultsPageJsonLdBuilder())->setQuery('desk')->addResult('https://example.com/r1')->setMainEntity($product)->get('mainEntity'));
assertSameValue13K('a list of main entities and a query', [$product, $product, $searchAction], (new SearchResultsPageJsonLdBuilder())->setMainEntity([$product, $product])->setQuery('desk')->get('mainEntity'));
assertSameValue13K('set() works as setMainEntity()', [$product, $searchAction], (new SearchResultsPageJsonLdBuilder())->setQuery('desk')->set('mainEntity', $product)->get('mainEntity'));
assertSameValue13K('a second query replaces the first', $searchAction, (new SearchResultsPageJsonLdBuilder())->setQuery('chair')->setQuery('desk')->get('mainEntity'));
assertSameValue13K('remove() clears the results', $itemList, (new SearchResultsPageJsonLdBuilder())->setMainEntity($product)->addResult('https://example.com/old')->remove('mainEntity')->addResult('https://example.com/r1')->get('mainEntity'));
assertSameValue13K('remove() leaves no main entity', false, (new SearchResultsPageJsonLdBuilder())->setQuery('desk')->remove('mainEntity')->has('mainEntity'));
assertSameValue13K('main entity, then contact point', [$product, $contactPoint], (new ContactPageJsonLdBuilder())->setMainEntity($product)->setContactPoint('support')->get('mainEntity'));
assertSameValue13K('contact points, then main entity', [$product, $contactPoint, $contactPoint], (new ContactPageJsonLdBuilder())->setContactPoint(['support', 'support'])->setMainEntity($product)->get('mainEntity'));
assertSameValue13K('other properties are not affected', 'Search', (new SearchResultsPageJsonLdBuilder())->setQuery('desk')->setName('Search')->get('name'));

echo "Phase 13K Page Type JSON-LD builders tests passed.\n";
