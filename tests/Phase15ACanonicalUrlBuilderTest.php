<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use Maatify\Seo\Exception\SeoInvalidArgumentException;
use Maatify\Seo\Metadata\Builder\CanonicalUrlBuilder;

final class Phase15ATestFailureCounter
{
    public static int $count = 0;
}

function phase15AIsString(mixed $value): bool
{
    return is_string($value);
}

function testPhase15ACanonicalUrlBuilderTestAssertSameValue(mixed $expected, mixed $actual, string $message): void
{
    if ($expected !== $actual) {
        Phase15ATestFailureCounter::$count++;
        echo "FAIL: $message\n";
        echo "  Expected: " . print_r($expected, true) . "\n";
        echo "  Actual:   " . print_r($actual, true) . "\n";
    }
}

function testPhase15ACanonicalUrlBuilderTestAssertTrueValue(bool $actual, string $message): void
{
    testPhase15ACanonicalUrlBuilderTestAssertSameValue(true, $actual, $message);
}

function testPhase15ACanonicalUrlBuilderTestAssertFalseValue(bool $actual, string $message): void
{
    testPhase15ACanonicalUrlBuilderTestAssertSameValue(false, $actual, $message);
}

echo "Running Phase 15A Canonical URL Builder Tests...\n\n";

// 1. Constructor and base URL
$builder = new CanonicalUrlBuilder();
testPhase15ACanonicalUrlBuilderTestAssertSameValue('', $builder->build(), 'Empty builder should return empty string');

$builder = new CanonicalUrlBuilder('https://example.com');
testPhase15ACanonicalUrlBuilderTestAssertSameValue('https://example.com', $builder->build(), 'Constructor with baseUrl should build it');

$builder = new CanonicalUrlBuilder();
$builder->setBaseUrl('https://example.com/');
testPhase15ACanonicalUrlBuilderTestAssertSameValue('https://example.com/', $builder->build(), 'setBaseUrl should keep its trailing slash when no path');

$builder = new CanonicalUrlBuilder('https://example.com/shop/');
testPhase15ACanonicalUrlBuilderTestAssertSameValue('https://example.com/shop/', $builder->build(), 'A base path should keep its trailing slash');
testPhase15ACanonicalUrlBuilderTestAssertSameValue('https://example.com/shop/?page=2', $builder->addQueryParam('page', 2)->build(), 'A base path should keep its trailing slash before a query');

testPhase15ACanonicalUrlBuilderTestAssertSameValue('', (new CanonicalUrlBuilder())->toHtml(), 'No URL should render no tag');
testPhase15ACanonicalUrlBuilderTestAssertSameValue('', (new CanonicalUrlBuilder(' '))->toHtml(), 'A blank URL should render no tag');

$builder = (new CanonicalUrlBuilder('https://example.com'))->setPath('/a#f')->addQueryParam('p', 2);
testPhase15ACanonicalUrlBuilderTestAssertSameValue('https://example.com/a?p=2#f', $builder->build(), 'The query should come before the fragment');
testPhase15ACanonicalUrlBuilderTestAssertSameValue('https://example.com/a?x=1&p=2#f?', $builder->setPath('/a?x=1#f?')->build(), 'The query should join the query before the fragment');

// 2. Path behavior
$builder = new CanonicalUrlBuilder('https://example.com');
$builder->setPath('about-us');
testPhase15ACanonicalUrlBuilderTestAssertSameValue('https://example.com/about-us', $builder->build(), 'Path should be appended');

$builder = new CanonicalUrlBuilder('https://example.com/');
$builder->setPath('/about-us/');
testPhase15ACanonicalUrlBuilderTestAssertSameValue('https://example.com/about-us/', $builder->build(), 'Duplicate slashes should be normalized');

$builder = new CanonicalUrlBuilder('https://example.com');
$builder->setPath('');
testPhase15ACanonicalUrlBuilderTestAssertSameValue('https://example.com', $builder->build(), 'Empty path should only return baseUrl');

$builder = new CanonicalUrlBuilder();
$builder->setPath('https://another.com/page');
testPhase15ACanonicalUrlBuilderTestAssertSameValue('https://another.com/page', $builder->build(), 'No baseUrl with absolute URL path should return path');

$builder = new CanonicalUrlBuilder();
$builder->setPath('/relative/path');
testPhase15ACanonicalUrlBuilderTestAssertSameValue('/relative/path', $builder->build(), 'No baseUrl with relative path should return path');

foreach ([
    'fragment' => ['https://example.com/a#top', 'b', 'https://example.com/a/b#top'],
    'query' => ['https://example.com/a?x=1', 'b', 'https://example.com/a/b?x=1'],
    'query and fragment' => ['https://example.com/a/?x=1/2#top/3', '/b/', 'https://example.com/a/b/?x=1/2#top/3'],
    'path with its own query and fragment' => ['https://example.com/?x=1#top', 'b?y=2#end', 'https://example.com/b?y=2&x=1#end'],
    'fragment with a question mark' => ['https://example.com#a?b', 'c', 'https://example.com/c#a?b'],
    'question mark without a query' => ['https://example.com/a?', 'b', 'https://example.com/a/b'],
    'no path' => ['https://example.com/a?x=1#top', '', 'https://example.com/a?x=1#top'],
] as $suffixLabel => [$suffixBase, $suffixPath, $suffixExpected]) {
    testPhase15ACanonicalUrlBuilderTestAssertSameValue($suffixExpected, (new CanonicalUrlBuilder($suffixBase))->setPath($suffixPath)->build(), "The path should come before the base URL suffix: {$suffixLabel}");
}
testPhase15ACanonicalUrlBuilderTestAssertSameValue(
    'https://example.com/a/b?x=1&p=2#top',
    (new CanonicalUrlBuilder('https://example.com/a?x=1#top'))->setPath('b')->addQueryParam('p', 2)->build(),
    'Query parameters should follow the query of the base URL',
);

// 3. Query params
$builder = new CanonicalUrlBuilder('https://example.com/page');
$builder->setQueryParams(['sort' => 'asc', 'page' => 2]);
testPhase15ACanonicalUrlBuilderTestAssertSameValue('https://example.com/page?sort=asc&page=2', $builder->build(), 'setQueryParams should add queries');

$builder->addQueryParam('filter', 'new');
testPhase15ACanonicalUrlBuilderTestAssertSameValue('https://example.com/page?sort=asc&page=2&filter=new', $builder->build(), 'addQueryParam should add one param');

$builder->addQueryParam('sort', 'desc');
testPhase15ACanonicalUrlBuilderTestAssertSameValue('https://example.com/page?sort=desc&page=2&filter=new', $builder->build(), 'addQueryParam should replace existing param');

$builder->removeQueryParam('page');
testPhase15ACanonicalUrlBuilderTestAssertSameValue('https://example.com/page?sort=desc&filter=new', $builder->build(), 'removeQueryParam should remove one param');

$builder->preserveQueryParams(['sort']);
testPhase15ACanonicalUrlBuilderTestAssertSameValue('https://example.com/page?sort=desc', $builder->build(), 'preserveQueryParams should keep only allowed keys');

$builder->clearQueryParams();
testPhase15ACanonicalUrlBuilderTestAssertSameValue('https://example.com/page', $builder->build(), 'clearQueryParams should remove all params');

$builder->setQueryParams(['a' => 'b', 'c' => null, 'd' => 'e']);
testPhase15ACanonicalUrlBuilderTestAssertSameValue('https://example.com/page?a=b&d=e', $builder->build(), 'Null values should be omitted');

$builder->setQueryParams(['is_active' => true, 'is_admin' => false]);
testPhase15ACanonicalUrlBuilderTestAssertSameValue('https://example.com/page?is_active=1&is_admin=0', $builder->build(), 'Boolean true becomes 1, false becomes 0');

$builder->setQueryParams(['q' => 'hello world', 'path' => 'a/b/c', 'emoji' => '🚀']);
testPhase15ACanonicalUrlBuilderTestAssertSameValue('https://example.com/page?q=hello%20world&path=a%2Fb%2Fc&emoji=%F0%9F%9A%80', $builder->build(), 'RFC3986 query encoding');

$builder = new CanonicalUrlBuilder('https://example.com/page?existing=1');
$builder->setQueryParams(['new' => 2]);
testPhase15ACanonicalUrlBuilderTestAssertSameValue('https://example.com/page?existing=1&new=2', $builder->build(), 'Builder should handle baseUrl with existing query string properly');

// 4. Output
$builder = new CanonicalUrlBuilder('https://example.com/page');
$builder->setQueryParams(['q' => 'test"escape']);
$expectedHtml = '<link rel="canonical" href="https://example.com/page?q=test%22escape">';
testPhase15ACanonicalUrlBuilderTestAssertSameValue($expectedHtml, $builder->toHtml(), 'toHtml should escape quotes and output link tag');

// Link header value for files such as a PDF
testPhase15ACanonicalUrlBuilderTestAssertSameValue(
    '<https://www.example.com/downloads/white-paper.pdf>; rel="canonical"',
    (new CanonicalUrlBuilder('https://www.example.com'))->setPath('/downloads/white-paper.pdf')->toLinkHeader(),
    'toLinkHeader should match the format that Google documents',
);
testPhase15ACanonicalUrlBuilderTestAssertSameValue(
    '<https://example.com/%D9%85%D9%84%D9%81,%3Ca%3E%22.pdf?a=1&b=2>; rel="canonical"',
    (new CanonicalUrlBuilder('https://example.com/ملف,<a>".pdf?a=1&b=2'))->toLinkHeader(),
    'toLinkHeader should encode characters that a header or its URL cannot hold',
);
testPhase15ACanonicalUrlBuilderTestAssertSameValue('', (new CanonicalUrlBuilder(' '))->toLinkHeader(), 'toLinkHeader should be empty without a URL');
foreach (['/page', "https://example.com/a\r\nX-Injected: 1", 'https://مثال.example/a.pdf'] as $badUrl) {
    $rejected = false;
    try {
        (new CanonicalUrlBuilder($badUrl))->toLinkHeader();
    } catch (SeoInvalidArgumentException) {
        $rejected = true;
    }
    testPhase15ACanonicalUrlBuilderTestAssertTrueValue($rejected, 'toLinkHeader should reject ' . json_encode($badUrl));
}

// 5. Architectural guarantees
$isStringOnly = phase15AIsString($builder->build()) && phase15AIsString($builder->toHtml());
testPhase15ACanonicalUrlBuilderTestAssertTrueValue($isStringOnly, 'Output remains strings only');

echo "\n";
if (Phase15ATestFailureCounter::$count > 0) {
    echo "FAILED with " . Phase15ATestFailureCounter::$count . " errors.\n";
    exit(1);
}

echo "SUCCESS: All tests passed.\n";
exit(0);
