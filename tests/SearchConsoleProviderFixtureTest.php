<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use Maatify\Seo\SearchConsole\Contract\SearchConsoleTransportInterface;
use Maatify\Seo\SearchConsole\DTO\SearchConsoleInspectionRequestDTO;
use Maatify\Seo\SearchConsole\DTO\SearchConsoleTransportResponseDTO;
use Maatify\Seo\SearchConsole\Mapper\SearchConsoleResponseMapper;
use Maatify\Seo\SearchConsole\Service\SearchConsoleInspectionService;

/*
 * Runs sanitized Google responses through the production service and mapper.
 * The provenance and the limits of the fixture are in the JSON file. The test needs no network.
 */

function assertSameFixture(string $label, mixed $expected, mixed $actual): void
{
    if ($expected !== $actual) {
        fwrite(STDERR, "Assertion failed: {$label}\nExpected:\n" . var_export($expected, true) . "\nActual:\n" . var_export($actual, true) . "\n");
        exit(1);
    }
}

$json = (string) file_get_contents(__DIR__ . '/Fixtures/SearchConsole/url-inspection.json');

/**
 * @var array{
 *     provenance: array{source_kind: string, contains_real_secrets: bool},
 *     cases: array<string, array{
 *         httpStatus: int,
 *         request: array{inspectionUrl: string, siteUrl: string},
 *         body: array{inspectionResult: array{
 *             inspectionResultLink: string,
 *             indexStatusResult: array<string, string|list<string>>,
 *             richResultsResult?: array{verdict: string, detectedItems: list<array{
 *                 richResultType: string,
 *                 items: list<array{name: string, issues: list<array{issueMessage: string, severity: string}>}>
 *             }>}
 *         }}
 *     }>
 * } $fixture
 */
$fixture = json_decode($json, true, 512, JSON_THROW_ON_ERROR);

assertSameFixture('source kind', 'REAL_PROVIDER_CAPTURE', $fixture['provenance']['source_kind']);
assertSameFixture('no real secrets', false, $fixture['provenance']['contains_real_secrets']);
// Every domain-like text in the decoded cases, also inside names and percent-encoded values.
$domains = [];
array_walk_recursive($fixture['cases'], static function (mixed $value) use (&$domains): void {
    if (!is_string($value)) {
        return;
    }
    preg_match_all('~(?:[a-z0-9_-]+\.)+[a-z][a-z0-9-]+~i', rawurldecode($value), $found);
    array_push($domains, ...$found[0]);
});
sort($domains);
assertSameFixture('placeholder domains only', ['example.com', 'search.google.com', 'www.example.com'], array_values(array_unique($domains)));
assertSameFixture(
    'cases',
    ['indexed_page', 'url_unknown_to_google', 'indexed_page_with_rich_results'],
    array_keys($fixture['cases']),
);

foreach ($fixture['cases'] as $name => $case) {
    $transport = new class (new SearchConsoleTransportResponseDTO($case['httpStatus'], $case['body'])) implements SearchConsoleTransportInterface {
        public function __construct(private readonly SearchConsoleTransportResponseDTO $response) {}

        public function inspect(SearchConsoleInspectionRequestDTO $request): SearchConsoleTransportResponseDTO
        {
            return $this->response;
        }
    };
    $result = (new SearchConsoleInspectionService($transport, new SearchConsoleResponseMapper()))->inspect(
        new SearchConsoleInspectionRequestDTO($case['request']['inspectionUrl'], $case['request']['siteUrl']),
    );

    $inspection = $case['body']['inspectionResult'];
    $status = $inspection['indexStatusResult'];
    $rich = $inspection['richResultsResult'] ?? null;
    assertSameFixture("{$name}: mapped result", [
        'provider_identity' => 'Google Search Console',
        'inspection_result_link' => $inspection['inspectionResultLink'],
        'index_status_result' => [
            'verdict' => $status['verdict'] ?? null,
            'coverage_state' => $status['coverageState'] ?? null,
            'robots_txt_state' => $status['robotsTxtState'] ?? null,
            'indexing_state' => $status['indexingState'] ?? null,
            'last_crawl_time' => $status['lastCrawlTime'] ?? null,
            'page_fetch_state' => $status['pageFetchState'] ?? null,
            'google_canonical' => $status['googleCanonical'] ?? null,
            'user_canonical' => $status['userCanonical'] ?? null,
            'crawled_as' => $status['crawledAs'] ?? null,
            'sitemap' => $status['sitemap'] ?? [],
            'referring_urls' => $status['referringUrls'] ?? [],
        ],
        'rich_results_result' => $rich === null ? null : [
            'verdict' => $rich['verdict'],
            'detected_items' => array_map(static fn(array $detected): array => [
                'rich_result_type' => $detected['richResultType'],
                'items' => array_map(static fn(array $item): array => [
                    'name' => $item['name'],
                    'issues' => array_map(static fn(array $issue): array => [
                        'issue_message' => $issue['issueMessage'],
                        'severity' => $issue['severity'],
                    ], $item['issues']),
                ], $detected['items']),
            ], $rich['detectedItems']),
        ],
    ], json_decode(json_encode($result, JSON_THROW_ON_ERROR), true, 512, JSON_THROW_ON_ERROR));
}

echo "Search Console provider fixture tests passed\n";
