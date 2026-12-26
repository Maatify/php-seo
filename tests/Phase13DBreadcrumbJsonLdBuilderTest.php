<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

require_once __DIR__ . '/../src/Exception/SeoExceptionInterface.php';
require_once __DIR__ . '/../src/JsonLd/Exception/JsonLdBuildException.php';
require_once __DIR__ . '/../src/JsonLd/Builder/JsonLdBuilderInterface.php';
require_once __DIR__ . '/../src/JsonLd/Builder/JsonLdBuilderTrait.php';
require_once __DIR__ . '/../src/JsonLd/Builder/AbstractJsonLdBuilder.php';
require_once __DIR__ . '/../src/JsonLd/Builder/BreadcrumbJsonLdBuilder.php';

use Maatify\Seo\Exception\SeoInvalidArgumentException;
use Maatify\Seo\JsonLd\Builder\BreadcrumbJsonLdBuilder;
use Maatify\Seo\JsonLd\DTO\BreadcrumbItemDTO;
use Maatify\Seo\JsonLd\DTO\BreadcrumbListDTO;

/**
 * @param array<string, mixed> $array
 * @return array{'@context': string, '@type': string, itemListElement: list<array{'@type': string, position: int, name: string, item: string}>}
 */
function phase13DBreadcrumbArray(array $array): array
{
    $context = $array['@context'] ?? null;
    $type = $array['@type'] ?? null;
    $items = $array['itemListElement'] ?? null;
    if (!is_string($context) || !is_string($type) || !is_array($items)) {
        throw new \RuntimeException('Breadcrumb output has an invalid top-level shape.');
    }

    $typedItems = [];
    foreach ($items as $item) {
        if (!is_array($item)
            || !is_string($item['@type'] ?? null)
            || !is_int($item['position'] ?? null)
            || !is_string($item['name'] ?? null)
            || !is_string($item['item'] ?? null)) {
            throw new \RuntimeException('Breadcrumb item has an invalid shape.');
        }

        $typedItems[] = [
            '@type' => $item['@type'],
            'position' => $item['position'],
            'name' => $item['name'],
            'item' => $item['item'],
        ];
    }

    return ['@context' => $context, '@type' => $type, 'itemListElement' => $typedItems];
}

function testPhase13DBreadcrumbJsonLdBuilderTestAssertSameValue(mixed $expected, mixed $actual, string $message): void
{
    if ($expected !== $actual) {
        throw new \RuntimeException("Test Failed: $message\nExpected: " . print_r($expected, true) . "\nActual: " . print_r($actual, true));
    }
}

function testEmptyBreadcrumbs(): void
{
    $builder = new BreadcrumbJsonLdBuilder();
    $array = phase13DBreadcrumbArray($builder->toArray());

    testPhase13DBreadcrumbJsonLdBuilderTestAssertSameValue('https://schema.org', $array['@context'], 'Context should be schema.org');
    testPhase13DBreadcrumbJsonLdBuilderTestAssertSameValue('BreadcrumbList', $array['@type'], 'Type should be BreadcrumbList');
    testPhase13DBreadcrumbJsonLdBuilderTestAssertSameValue([], $array['itemListElement'], 'itemListElement should be empty initially');
}

function testAddSingleItem(): void
{
    $builder = new BreadcrumbJsonLdBuilder();
    $builder->addItem('Home', 'https://example.com');

    $array = phase13DBreadcrumbArray($builder->toArray());
    testPhase13DBreadcrumbJsonLdBuilderTestAssertSameValue(1, count($array['itemListElement']), 'Should have 1 item');
    testPhase13DBreadcrumbJsonLdBuilderTestAssertSameValue('ListItem', $array['itemListElement'][0]['@type'], 'Item type should be ListItem');
    testPhase13DBreadcrumbJsonLdBuilderTestAssertSameValue(1, $array['itemListElement'][0]['position'], 'Position should be 1');
    testPhase13DBreadcrumbJsonLdBuilderTestAssertSameValue('Home', $array['itemListElement'][0]['name'], 'Name should be Home');
    testPhase13DBreadcrumbJsonLdBuilderTestAssertSameValue('https://example.com', $array['itemListElement'][0]['item'], 'Item url should be correct');
}

function testAddMultipleItemsAndOrder(): void
{
    $builder = new BreadcrumbJsonLdBuilder();
    $builder->addItems([
        ['name' => 'Home', 'url' => 'https://example.com'],
        ['name' => 'Category', 'url' => 'https://example.com/category'],
    ]);
    $builder->addBreadcrumb('Product', 'https://example.com/category/product');

    $array = phase13DBreadcrumbArray($builder->toArray());
    testPhase13DBreadcrumbJsonLdBuilderTestAssertSameValue(3, count($array['itemListElement']), 'Should have 3 items');

    testPhase13DBreadcrumbJsonLdBuilderTestAssertSameValue(1, $array['itemListElement'][0]['position'], 'Item 1 position should be 1');
    testPhase13DBreadcrumbJsonLdBuilderTestAssertSameValue('Home', $array['itemListElement'][0]['name'], 'Item 1 name should be Home');

    testPhase13DBreadcrumbJsonLdBuilderTestAssertSameValue(2, $array['itemListElement'][1]['position'], 'Item 2 position should be 2');
    testPhase13DBreadcrumbJsonLdBuilderTestAssertSameValue('Category', $array['itemListElement'][1]['name'], 'Item 2 name should be Category');

    testPhase13DBreadcrumbJsonLdBuilderTestAssertSameValue(3, $array['itemListElement'][2]['position'], 'Item 3 position should be 3');
    testPhase13DBreadcrumbJsonLdBuilderTestAssertSameValue('Product', $array['itemListElement'][2]['name'], 'Item 3 name should be Product');
}

function testClearItems(): void
{
    $builder = new BreadcrumbJsonLdBuilder();
    $builder->addItem('Home', 'https://example.com');
    $builder->clearItems();

    $array = phase13DBreadcrumbArray($builder->toArray());
    testPhase13DBreadcrumbJsonLdBuilderTestAssertSameValue([], $array['itemListElement'], 'itemListElement should be empty after clear');
}

function assertBreadcrumbRejected(callable $callback, string $message): void
{
    try {
        $callback();
    } catch (SeoInvalidArgumentException) {
        return;
    }

    throw new \RuntimeException($message);
}

function testOnlyLastItemMayOmitUrl(): void
{
    $expected = [
        ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => 'https://example.com'],
        ['@type' => 'ListItem', 'position' => 2, 'name' => 'Product'],
    ];

    $builder = (new BreadcrumbJsonLdBuilder())->addItem('Home', 'https://example.com')->addItem('Product');
    testPhase13DBreadcrumbJsonLdBuilderTestAssertSameValue($expected, $builder->toArray()['itemListElement'], 'Builder omits the last item URL');
    $fromList = (new BreadcrumbJsonLdBuilder())->addItems([['name' => 'Home', 'url' => 'https://example.com'], ['name' => 'Product', 'url' => null]]);
    testPhase13DBreadcrumbJsonLdBuilderTestAssertSameValue($expected, $fromList->toArray()['itemListElement'], 'addItems omits the last item URL');
    assertBreadcrumbRejected(static fn() => $builder->addItem('Reviews', 'https://example.com/reviews'), 'Builder must reject an item after one without a URL');

    $home = new BreadcrumbItemDTO('Home', 'https://example.com', 1);
    $last = new BreadcrumbItemDTO('Product', null, 2);
    testPhase13DBreadcrumbJsonLdBuilderTestAssertSameValue($expected, (new BreadcrumbListDTO([$home, $last]))->jsonSerialize()['itemListElement'], 'DTO omits the last item URL');
    new BreadcrumbListDTO([$last, $home]);
    assertBreadcrumbRejected(static fn() => new BreadcrumbListDTO([new BreadcrumbItemDTO('Home', null, 1), new BreadcrumbItemDTO('Product', 'https://example.com/p', 2)]), 'DTO list must reject a missing URL before the last item');
    assertBreadcrumbRejected(static fn() => new BreadcrumbListDTO([$home, new BreadcrumbItemDTO('Shop', 'https://example.com/shop', 1)]), 'DTO list must reject a repeated position');
    if (count(iterator_to_array(new BreadcrumbListDTO([new BreadcrumbItemDTO('Shop', 'https://example.com/shop', 5), $home]))) !== 2) {
        throw new RuntimeException('DTO list must accept gaps and any input order');
    }
    assertBreadcrumbRejected(static fn() => new BreadcrumbItemDTO('Product', ' ', 2), 'A blank URL stays rejected');
}

try {
    testEmptyBreadcrumbs();
    testAddSingleItem();
    testAddMultipleItemsAndOrder();
    testClearItems();
    testOnlyLastItemMayOmitUrl();
    echo "BreadcrumbJsonLdBuilderTest passed successfully.\n";
} catch (\Throwable $e) {
    echo $e->getMessage() . "\n";
    exit(1);
}
