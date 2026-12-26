<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use Maatify\Seo\SearchConsole\DTO\SearchConsoleInspectionRequestDTO;
use Maatify\Seo\SearchConsole\DTO\SearchConsoleTransportResponseDTO;
use Maatify\Seo\SearchConsole\Exception\SearchConsoleInvalidRequestException;
use Maatify\Seo\SearchConsole\Exception\SearchConsoleMalformedResponseException;
use Maatify\Seo\SearchConsole\Exception\SearchConsoleTransportException;
use Maatify\Seo\SearchConsole\Mapper\SearchConsoleResponseMapper;
use Maatify\Seo\SearchConsole\Service\SearchConsoleInspectionService;
use Maatify\Seo\SearchConsole\Contract\SearchConsoleTransportInterface;

function assertSameValue22(string $label, mixed $expected, mixed $actual): void
{
    if ($expected !== $actual) {
        fwrite(STDERR, "Assertion failed: {$label}\nExpected:\n" . var_export($expected, true) . "\nActual:\n" . var_export($actual, true) . "\n");
        exit(1);
    }
}

function assertTrueValue22(string $label, bool $actual): void
{
    if (!$actual) {
        fwrite(STDERR, "Assertion failed: {$label}\n");
        exit(1);
    }
}

function assertFalseValue22(string $label, bool $actual): void
{
    if ($actual) {
        fwrite(STDERR, "Assertion failed: {$label}\n");
        exit(1);
    }
}

function assertNotInstanceOf22(string $class, mixed $actual, string $label): void
{
    assertTrueValue22($label, !$actual instanceof $class);
}

/**
 * @return array{
 *     inspectionResult: array{
 *         inspectionResultLink: string,
 *         indexStatusResult: array{
 *             verdict: string,
 *             coverageState: string,
 *             robotsTxtState: string,
 *             indexingState: string,
 *             lastCrawlTime: string,
 *             pageFetchState: string,
 *             googleCanonical: string,
 *             userCanonical: string,
 *             crawledAs: string
 *         },
 *         richResultsResult: array{
 *             verdict: string,
 *             detectedItems: list<array{
 *                 richResultType: string,
 *                 items: list<array{
 *                     name: ?string,
 *                     issues: list<array{issueMessage: string, severity: string}>
 *                 }>
 *             }>
 *         }
 *     }
 * }
 */
function phase22BaseResponse(): array
{
    return [
        'inspectionResult' => [
            'inspectionResultLink' => 'https://search.google.com/search-console/inspect?resource_id=example',
            'indexStatusResult' => [
                'verdict' => 'PASS',
                'coverageState' => 'Submitted and indexed',
                'robotsTxtState' => 'ALLOWED',
                'indexingState' => 'INDEXING_ALLOWED',
                'lastCrawlTime' => '2026-09-08T12:00:00Z',
                'pageFetchState' => 'SUCCESSFUL',
                'googleCanonical' => 'https://example.com/articles/search-console',
                'userCanonical' => 'https://example.com/articles/search-console',
                'crawledAs' => 'MOBILE',
            ],
            'richResultsResult' => [
                'verdict' => 'PASS',
                'detectedItems' => [
                    [
                        'richResultType' => 'Article',
                        'items' => [
                            [
                                'name' => 'Search Console guide',
                                'issues' => [],
                            ],
                        ],
                    ],
                ],
            ],
        ],
    ];
}

/** @param array<string, mixed> $body */
function phase22Service(array $body, int $httpStatus = 200): Phase22FakeTransport
{
    return new Phase22FakeTransport(new SearchConsoleTransportResponseDTO($httpStatus, $body));
}

final class Phase22FakeTransport implements SearchConsoleTransportInterface
{
    public int $calls = 0;
    public ?SearchConsoleInspectionRequestDTO $receivedRequest = null;

    /**
     * @param ?SearchConsoleTransportResponseDTO $response
     */
    public function __construct(
        private ?SearchConsoleTransportResponseDTO $response,
        private ?\Throwable $failure = null,
    ) {}

    public function inspect(SearchConsoleInspectionRequestDTO $request): SearchConsoleTransportResponseDTO
    {
        $this->calls++;
        $this->receivedRequest = $request;

        if ($this->failure !== null) {
            throw $this->failure;
        }
        if ($this->response === null) {
            throw new \LogicException('Test transport response is missing.');
        }

        return $this->response;
    }
}

$request = new SearchConsoleInspectionRequestDTO(
    inspectionUrl: 'https://example.com/articles/search-console',
    siteUrl: 'sc-domain:example.com',
    languageCode: 'en-US',
);

$transport = phase22Service(phase22BaseResponse());
$service = new SearchConsoleInspectionService($transport, new SearchConsoleResponseMapper());
$result = $service->inspect($request);
assertSameValue22('provider identity', 'Google Search Console', $result->providerIdentity);
assertSameValue22('indexed verdict', 'PASS', $result->indexStatusResult->verdict);
assertSameValue22('rich results verdict', 'PASS', $result->richResultsResult?->verdict);
assertSameValue22('transport called once', 1, $transport->calls);
assertSameValue22('request forwarded', $request, $transport->receivedRequest);

$canonicalResponse = phase22BaseResponse();
$canonicalResponse['inspectionResult']['indexStatusResult']['googleCanonical'] = 'https://example.com/google-selected';
$canonicalResponse['inspectionResult']['indexStatusResult']['userCanonical'] = 'https://example.com/user-declared';
$canonicalResult = (new SearchConsoleInspectionService(phase22Service($canonicalResponse), new SearchConsoleResponseMapper()))->inspect($request);
assertSameValue22('Google-selected canonical', 'https://example.com/google-selected', $canonicalResult->indexStatusResult->googleCanonical);
assertSameValue22('user-declared canonical', 'https://example.com/user-declared', $canonicalResult->indexStatusResult->userCanonical);
$canonicalJson = $canonicalResult->indexStatusResult->jsonSerialize();
assertSameValue22('serialized canonicals', ['https://example.com/google-selected', 'https://example.com/user-declared'], [
    $canonicalJson['google_canonical'],
    $canonicalJson['user_canonical'],
]);

$paddedTransport = phase22Service(phase22BaseResponse());
(new SearchConsoleInspectionService($paddedTransport, new SearchConsoleResponseMapper()))->inspect(
    new SearchConsoleInspectionRequestDTO(" https://example.com/page\n", "\tsc-domain:example.com ", ' en-US '),
);
assertSameValue22(
    'transport receives the trimmed values',
    ['https://example.com/page', 'sc-domain:example.com', 'en-US'],
    [$paddedTransport->receivedRequest?->inspectionUrl, $paddedTransport->receivedRequest?->siteUrl, $paddedTransport->receivedRequest?->languageCode],
);

foreach ([
    'https://example.com/',
    'https://example.com/articles/',
    'sc-domain:example.com',
    'sc-domain:articles.example.com',
] as $validSiteUrl) {
    $validSiteTransport = phase22Service(phase22BaseResponse());
    $validSiteResult = (new SearchConsoleInspectionService($validSiteTransport, new SearchConsoleResponseMapper()))->inspect(
        new SearchConsoleInspectionRequestDTO(
            inspectionUrl: $validSiteUrl === 'sc-domain:articles.example.com' ? 'https://articles.example.com/search-console' : 'https://example.com/articles/search-console',
            siteUrl: $validSiteUrl,
        ),
    );
    assertSameValue22('valid site property result', 'Google Search Console', $validSiteResult->providerIdentity);
    assertSameValue22('valid site property reaches transport', 1, $validSiteTransport->calls);
}

foreach ([
    'non-ASCII path' => ['https://example.com/مقال?q=é#x', 'https://example.com/%D9%85%D9%82%D8%A7%D9%84?q=%C3%A9#x', 'https://example.com/'],
    'encoded path' => ['https://example.com/%D9%85', 'https://example.com/%D9%85', 'https://example.com/'],
    'underscore in the host' => ['https://my_shop.example.com/a', 'https://my_shop.example.com/a', 'https://my_shop.example.com/'],
    'property with a non-ASCII path' => ['https://example.com/مقال/a', 'https://example.com/%D9%85%D9%82%D8%A7%D9%84/a', 'https://example.com/مقال/'],
] as $urlLabel => [$inspectionUrl, $sentInspectionUrl, $urlSite]) {
    $urlTransport = phase22Service(phase22BaseResponse());
    (new SearchConsoleInspectionService($urlTransport, new SearchConsoleResponseMapper()))->inspect(
        new SearchConsoleInspectionRequestDTO($inspectionUrl, $urlSite, 'ar'),
    );
    assertSameValue22("sent URLs: {$urlLabel}", [$sentInspectionUrl, $urlSite, 'ar'], [
        $urlTransport->receivedRequest?->inspectionUrl,
        $urlTransport->receivedRequest?->siteUrl,
        $urlTransport->receivedRequest?->languageCode,
    ]);
}

foreach ([
    ['https://example.com/a', 'http://example.com/', false],
    ['https://www.example.com/a', 'https://example.com/', false],
    ['https://example.com:8443/a', 'https://example.com/', false],
    ['https://example.com/a', 'https://example.com/blog/', false],
    ['https://example.com/blog/../a', 'https://example.com/blog/', false],
    ['https://example.com/blog', 'https://example.com/blog/', false],
    ['https://EXAMPLE.com:443/blog/a', 'https://example.com/blog/', true],
    ['https://example.com?q=1', 'https://example.com/', true],
    ['https://example.com/%d9%85/a', 'https://example.com/م/', true],
    ['https://example.com/~user/a', 'https://example.com/%7Euser/', true],
    ['https://xn--mgbh0fb.example/a', 'https://مثال.example/', true],
    ['http://m.example.com:8080/a', 'sc-domain:Example.com', true],
    ['https://notexample.com/a', 'sc-domain:example.com', false],
    ['https://example.com/a', 'sc-domain:m.example.com', false],
    ['https://example.com./a', 'https://example.com/', false],
    ['https://example.com/a', 'https://example.com./', false],
    ['https://example.com./a', 'https://example.com./', true],
    ['https://example.com./a', 'sc-domain:example.com', false],
    ['https://my_shop.example.com/a', 'sc-domain:my_shop.example.com', true],
    ['https://xn--mgbh0fb.example/a', 'sc-domain:xn--mgbh0fb.example', true],
] as [$inspectionUrl, $propertyUrl, $isUnderProperty]) {
    $propertyTransport = phase22Service(phase22BaseResponse());
    $propertyMessage = '';
    try {
        (new SearchConsoleInspectionService($propertyTransport, new SearchConsoleResponseMapper()))->inspect(new SearchConsoleInspectionRequestDTO($inspectionUrl, $propertyUrl));
    } catch (SearchConsoleInvalidRequestException $exception) {
        $propertyMessage = $exception->getMessage();
    }
    assertSameValue22("{$inspectionUrl} under {$propertyUrl}", $isUnderProperty ? 1 : 0, $propertyTransport->calls);
    assertSameValue22("{$inspectionUrl} message for {$propertyUrl}", !$isUnderProperty, str_contains($propertyMessage, 'under the siteUrl property'));
}

foreach (['en' => true, 'de-CH' => true, 'zh-Hant-TW' => true, 'es-419' => true, 'not a language!' => false, 'en_US' => false, 'en-' => false, 'e' => false, 'عربي' => false] as $languageCode => $isLanguageTag) {
    $languageTransport = phase22Service(phase22BaseResponse());
    try {
        (new SearchConsoleInspectionService($languageTransport, new SearchConsoleResponseMapper()))->inspect(new SearchConsoleInspectionRequestDTO('https://example.com/a', 'https://example.com/', $languageCode));
    } catch (SearchConsoleInvalidRequestException $exception) {
        assertTrueValue22('a wrong language code names its field', str_contains($exception->getMessage(), 'languageCode'));
    }
    assertSameValue22("language code {$languageCode}", $isLanguageTag ? 1 : 0, $languageTransport->calls);
}

$unicodeHostMessage = '';
$unicodeHostTransport = phase22Service(phase22BaseResponse());
try {
    (new SearchConsoleInspectionService($unicodeHostTransport, new SearchConsoleResponseMapper()))->inspect(
        new SearchConsoleInspectionRequestDTO('https://مثال.example/a', 'https://example.com/'),
    );
} catch (SearchConsoleInvalidRequestException $exception) {
    $unicodeHostMessage = $exception->getMessage();
}
foreach (['sc-domain:مثال.example' => 'Punycode', 'sc-domain:-shop.example.com' => 'property is required', 'sc-domain:my shop.example.com' => 'property is required'] as $wrongProperty => $expectedMessage) {
    $wrongPropertyMessage = '';
    try {
        (new SearchConsoleInspectionService($unicodeHostTransport, new SearchConsoleResponseMapper()))->inspect(new SearchConsoleInspectionRequestDTO('https://example.com/a', $wrongProperty));
    } catch (SearchConsoleInvalidRequestException $exception) {
        $wrongPropertyMessage = $exception->getMessage();
    }
    assertTrueValue22("rejected property {$wrongProperty}", str_contains($wrongPropertyMessage, $expectedMessage) && $unicodeHostTransport->calls === 0);
}
assertTrueValue22('a non-ASCII host must be Punycode', str_contains($unicodeHostMessage, 'Punycode') && $unicodeHostTransport->calls === 0);

$errorBody = phase22BaseResponse();
$errorBody['inspectionResult']['richResultsResult']['verdict'] = 'FAIL';
$errorBody['inspectionResult']['richResultsResult']['detectedItems'][0]['items'][0]['issues'] = [
    ['issueMessage' => 'Missing author', 'severity' => 'ERROR'],
];
$errorResult = (new SearchConsoleInspectionService(phase22Service($errorBody), new SearchConsoleResponseMapper()))->inspect($request);
assertSameValue22('rich-result error verdict', 'FAIL', $errorResult->richResultsResult?->verdict);
assertSameValue22('rich-result error severity', 'ERROR', $errorResult->richResultsResult?->detectedItems[0]->items[0]->issues[0]->severity);

$warningBody = phase22BaseResponse();
$warningBody['inspectionResult']['richResultsResult']['verdict'] = 'PASS';
$warningBody['inspectionResult']['richResultsResult']['detectedItems'][0]['items'][0]['issues'] = [
    ['issueMessage' => 'Image could be larger', 'severity' => 'WARNING'],
];
$warningResult = (new SearchConsoleInspectionService(phase22Service($warningBody), new SearchConsoleResponseMapper()))->inspect($request);
assertSameValue22('rich-result warning verdict', 'PASS', $warningResult->richResultsResult?->verdict);
assertSameValue22('rich-result warning severity', 'WARNING', $warningResult->richResultsResult?->detectedItems[0]->items[0]->issues[0]->severity);

$multipleBody = phase22BaseResponse();
$multipleBody['inspectionResult']['richResultsResult']['detectedItems'][] = [
    'richResultType' => 'Breadcrumbs',
    'items' => [
        ['name' => 'Home path', 'issues' => []],
        ['name' => null, 'issues' => []],
    ],
];
$multipleResult = (new SearchConsoleInspectionService(phase22Service($multipleBody), new SearchConsoleResponseMapper()))->inspect($request);
assertSameValue22('multiple rich-result types', 2, count($multipleResult->richResultsResult->detectedItems ?? []));
assertSameValue22('multiple items', 2, count($multipleResult->richResultsResult?->detectedItems[1]->items ?? []));

$withoutRichResults = phase22BaseResponse();
unset($withoutRichResults['inspectionResult']['richResultsResult']);
$withoutRichResult = (new SearchConsoleInspectionService(phase22Service($withoutRichResults), new SearchConsoleResponseMapper()))->inspect($request);
assertSameValue22('absent rich-results section remains null', null, $withoutRichResult->richResultsResult);

assertSameValue22('coverage state', 'Submitted and indexed', $result->indexStatusResult->coverageState);
assertSameValue22('robots state', 'ALLOWED', $result->indexStatusResult->robotsTxtState);
assertSameValue22('indexing state', 'INDEXING_ALLOWED', $result->indexStatusResult->indexingState);
assertSameValue22('last crawl time', '2026-09-08T12:00:00Z', $result->indexStatusResult->lastCrawlTime);
assertSameValue22('page fetch state', 'SUCCESSFUL', $result->indexStatusResult->pageFetchState);
assertSameValue22('google canonical', 'https://example.com/articles/search-console', $result->indexStatusResult->googleCanonical);
assertSameValue22('user canonical', 'https://example.com/articles/search-console', $result->indexStatusResult->userCanonical);
assertSameValue22('crawled as', 'MOBILE', $result->indexStatusResult->crawledAs);
assertSameValue22('absent sitemap and referring URLs are empty lists', [[], []], [$result->indexStatusResult->sitemap, $result->indexStatusResult->referringUrls]);

$discoveryBody = phase22BaseResponse();
$discoveryBody['inspectionResult']['indexStatusResult'] += [
    'sitemap' => ['https://example.com/sitemap.xml', 'https://example.com/news.xml'],
    'referringUrls' => ['https://example.com/'],
];
$discoveryStatus = (new SearchConsoleInspectionService(phase22Service($discoveryBody), new SearchConsoleResponseMapper()))->inspect($request)->indexStatusResult;
assertSameValue22('sitemaps', ['https://example.com/sitemap.xml', 'https://example.com/news.xml'], $discoveryStatus->sitemap);
assertSameValue22('referring URLs', ['https://example.com/'], $discoveryStatus->referringUrls);
assertSameValue22('serialized discovery data', [$discoveryStatus->sitemap, $discoveryStatus->referringUrls], [$discoveryStatus->jsonSerialize()['sitemap'], $discoveryStatus->jsonSerialize()['referring_urls']]);

foreach (['sitemap' => 'https://example.com/sitemap.xml', 'referringUrls' => [7]] as $listField => $unusableList) {
    $listFailure = '';
    try {
        (new SearchConsoleResponseMapper())->map(['inspectionResult' => ['indexStatusResult' => [$listField => $unusableList]]]);
    } catch (SearchConsoleMalformedResponseException $exception) {
        $listFailure = $exception->getMessage();
    }
    assertTrueValue22("unusable {$listField} is rejected", str_contains($listFailure, 'indexStatusResult.' . $listField));
}

$optionalBody = phase22BaseResponse();
unset(
    $optionalBody['inspectionResult']['inspectionResultLink'],
    $optionalBody['inspectionResult']['indexStatusResult']['coverageState'],
    $optionalBody['inspectionResult']['indexStatusResult']['lastCrawlTime'],
    $optionalBody['inspectionResult']['indexStatusResult']['googleCanonical'],
);
$optionalResult = (new SearchConsoleInspectionService(phase22Service($optionalBody), new SearchConsoleResponseMapper()))->inspect($request);
assertSameValue22('optional inspection link', null, $optionalResult->inspectionResultLink);
assertSameValue22('optional coverage state', null, $optionalResult->indexStatusResult->coverageState);
assertSameValue22('optional crawl time', null, $optionalResult->indexStatusResult->lastCrawlTime);
assertSameValue22('optional google canonical', null, $optionalResult->indexStatusResult->googleCanonical);

$unknownBody = phase22BaseResponse();
$unknownBody['inspectionResult']['indexStatusResult']['verdict'] = 'FUTURE_VERDICT';
$unknownBody['inspectionResult']['indexStatusResult']['robotsTxtState'] = 'FUTURE_ROBOTS_STATE';
$unknownBody['inspectionResult']['richResultsResult']['verdict'] = 'FUTURE_RICH_VERDICT';
$unknownBody['inspectionResult']['richResultsResult']['detectedItems'][0]['items'][0]['issues'] = [
    ['issueMessage' => 'Provider-defined issue', 'severity' => 'FUTURE_SEVERITY'],
];
$unknownResult = (new SearchConsoleInspectionService(phase22Service($unknownBody), new SearchConsoleResponseMapper()))->inspect($request);
assertSameValue22('unknown index verdict preserved', 'FUTURE_VERDICT', $unknownResult->indexStatusResult->verdict);
assertSameValue22('unknown state preserved', 'FUTURE_ROBOTS_STATE', $unknownResult->indexStatusResult->robotsTxtState);
assertSameValue22('unknown rich verdict preserved', 'FUTURE_RICH_VERDICT', $unknownResult->richResultsResult?->verdict);
assertSameValue22('unknown severity preserved', 'FUTURE_SEVERITY', $unknownResult->richResultsResult?->detectedItems[0]->items[0]->issues[0]->severity);

$malformedCaught = false;
try {
    (new SearchConsoleInspectionService(
        phase22Service(['inspectionResult' => ['indexStatusResult' => 'not-an-object']]),
        new SearchConsoleResponseMapper(),
    ))->inspect($request);
} catch (SearchConsoleMalformedResponseException $exception) {
    $malformedCaught = str_contains($exception->getMessage(), 'indexStatusResult');
}
assertTrueValue22('malformed provider response throws dedicated exception', $malformedCaught);

// `{}` decodes to an empty array. As in the Merchant Center mapper, it is an object without fields.
$emptyObjectBody = ['inspectionResult' => ['indexStatusResult' => [], 'richResultsResult' => ['verdict' => 'PASS', 'detectedItems' => [['richResultType' => 'Article', 'items' => [[]]]]]]];
$emptyObjectResult = (new SearchConsoleInspectionService(phase22Service($emptyObjectBody), new SearchConsoleResponseMapper()))->inspect($request);
assertSameValue22('empty index status object maps to empty fields', [], array_filter($emptyObjectResult->indexStatusResult->jsonSerialize()));
assertSameValue22('empty rich-result item maps to null name', null, $emptyObjectResult->richResultsResult?->detectedItems[0]->items[0]->name);

foreach ([
    'inspectionResult.indexStatusResult' => ['inspectionResult' => []],
    'richResultsResult.verdict' => ['inspectionResult' => ['indexStatusResult' => [], 'richResultsResult' => []]],
    'issues.0.issueMessage' => ['inspectionResult' => ['indexStatusResult' => [], 'richResultsResult' => ['verdict' => 'FAIL', 'detectedItems' => [['richResultType' => 'Article', 'items' => [['issues' => [[]]]]]]]]],
] as $missingPath => $incompleteBody) {
    $missingFieldMessage = '';
    try {
        (new SearchConsoleInspectionService(phase22Service($incompleteBody), new SearchConsoleResponseMapper()))->inspect($request);
    } catch (SearchConsoleMalformedResponseException $exception) {
        $missingFieldMessage = $exception->getMessage();
    }
    assertTrueValue22("empty object still needs its required field {$missingPath}", str_contains($missingFieldMessage, $missingPath));
}

$nonTwoHundredCaught = false;
try {
    (new SearchConsoleInspectionService(
        phase22Service(['error' => ['status' => 'PERMISSION_DENIED']], 403),
        new SearchConsoleResponseMapper(),
    ))->inspect($request);
} catch (SearchConsoleTransportException $exception) {
    $nonTwoHundredCaught = $exception->httpStatus === 403 && $exception->getMeta()['provider_status'] === 'PERMISSION_DENIED';
}
assertTrueValue22('non-2xx response throws provider exception', $nonTwoHundredCaught);

$invalidInspectionTransport = phase22Service(phase22BaseResponse());
try {
    (new SearchConsoleInspectionService($invalidInspectionTransport, new SearchConsoleResponseMapper()))->inspect(
        new SearchConsoleInspectionRequestDTO('not-a-url', 'https://example.com/'),
    );
    assertTrueValue22('invalid inspection URL throws', false);
} catch (SearchConsoleInvalidRequestException) {
    assertSameValue22('invalid inspection URL does not call transport', 0, $invalidInspectionTransport->calls);
}

$invalidSiteTransport = phase22Service(phase22BaseResponse());
foreach ([
    'https://example.com',
    'https://example.com/blog',
    'sc-domain:',
    'sc-domain:example..com',
] as $invalidSiteUrl) {
    try {
        (new SearchConsoleInspectionService($invalidSiteTransport, new SearchConsoleResponseMapper()))->inspect(
            new SearchConsoleInspectionRequestDTO('https://example.com/', $invalidSiteUrl),
        );
        assertTrueValue22('invalid site property throws', false);
    } catch (SearchConsoleInvalidRequestException) {
        assertSameValue22('invalid site property does not call transport', 0, $invalidSiteTransport->calls);
    }
}

$transportFailure = new SearchConsoleTransportException('transport unavailable');
$failureTransport = new Phase22FakeTransport(null, $transportFailure);
$failureService = new SearchConsoleInspectionService($failureTransport, new SearchConsoleResponseMapper());
$sameFailure = false;
try {
    $failureService->inspect($request);
} catch (SearchConsoleTransportException $exception) {
    $sameFailure = $exception === $transportFailure;
}
assertTrueValue22('transport failure is propagated without hidden retry or wrapping', $sameFailure);
assertSameValue22('transport failure called once', 1, $failureTransport->calls);

$serviceConstructor = (new ReflectionClass(SearchConsoleInspectionService::class))->getConstructor();
$constructorTypes = [];
if ($serviceConstructor !== null) {
    foreach ($serviceConstructor->getParameters() as $parameter) {
        $type = $parameter->getType();
        $constructorTypes[] = $type instanceof ReflectionNamedType ? $type->getName() : null;
    }
}
assertSameValue22(
    'inspection service depends only on external transport and mapper',
    [SearchConsoleTransportInterface::class, SearchConsoleResponseMapper::class],
    $constructorTypes,
);
assertNotInstanceOf22(
    \Maatify\Seo\Validation\DTO\SeoValidationResultDTO::class,
    $result,
    'external result is not the core validation DTO',
);

echo "Phase 22 Search Console external verification tests passed.\n";
