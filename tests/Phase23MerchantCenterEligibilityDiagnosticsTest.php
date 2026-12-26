<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use Maatify\Seo\MerchantCenter\DTO\MerchantCenterAggregateRequestDTO;
use Maatify\Seo\MerchantCenter\DTO\MerchantCenterAggregateStatusListResultDTO;
use Maatify\Seo\MerchantCenter\DTO\MerchantCenterProductRequestDTO;
use Maatify\Seo\MerchantCenter\DTO\MerchantCenterProductStatusResultDTO;
use Maatify\Seo\MerchantCenter\DTO\MerchantCenterTransportResponseDTO;
use Maatify\Seo\MerchantCenter\Exception\MerchantCenterInvalidRequestException;
use Maatify\Seo\MerchantCenter\Exception\MerchantCenterMalformedResponseException;
use Maatify\Seo\MerchantCenter\Exception\MerchantCenterTransportException;
use Maatify\Seo\MerchantCenter\Mapper\MerchantCenterResponseMapper;
use Maatify\Seo\MerchantCenter\Service\MerchantCenterDiagnosticsService;
use Maatify\Seo\MerchantCenter\Contract\MerchantCenterTransportInterface;

function assertSameValue23(mixed $expected, mixed $actual, string $label): void
{
    if ($expected !== $actual) {
        fwrite(STDERR, "Assertion failed: {$label}\n");
        exit(1);
    }
}

function assertTrueValue23(bool $condition, string $label): void
{
    if (!$condition) {
        fwrite(STDERR, "Assertion failed: {$label}\n");
        exit(1);
    }
}

function assertInstanceOf23(string $expectedClass, mixed $actual, string $label): void
{
    assertTrueValue23($actual instanceof $expectedClass, $label);
}

function assertNotInstanceOf23(string $class, mixed $actual, string $label): void
{
    assertTrueValue23(!$actual instanceof $class, $label);
}

/**
 * @return array{
 *     name: string,
 *     productStatus: array{
 *         destinationStatuses: list<array{
 *             reportingContext: string,
 *             approvedCountries: list<string>,
 *             pendingCountries: list<string>,
 *             disapprovedCountries: list<string>
 *         }>,
 *         itemLevelIssues: list<array{
 *             code: string,
 *             severity: string,
 *             resolution: string,
 *             attribute: ?string,
 *             reportingContext: string,
 *             description: ?string,
 *             detail: ?string,
 *             documentation: ?string,
 *             applicableCountries: list<string>
 *         }>,
 *         creationDate: string,
 *         lastUpdateDate: string,
 *         googleExpirationDate: string
 *     }
 * }
 */
function phase23ProductResponse(): array
{
    return [
        'name' => 'accounts/123/products/en~US~sku123',
        'productStatus' => [
            'destinationStatuses' => [
                [
                    'reportingContext' => 'SHOPPING_ADS',
                    'approvedCountries' => ['US'],
                    'pendingCountries' => [],
                    'disapprovedCountries' => [],
                ],
                [
                    'reportingContext' => 'LOCAL_INVENTORY_ADS',
                    'approvedCountries' => ['CA'],
                    'pendingCountries' => ['GB'],
                    'disapprovedCountries' => ['AU'],
                ],
            ],
            'itemLevelIssues' => [
                [
                    'code' => 'missing_value',
                    'severity' => 'DISAPPROVED',
                    'resolution' => 'MERCHANT_ACTION',
                    'attribute' => 'title',
                    'reportingContext' => 'SHOPPING_ADS',
                    'description' => 'A title is missing.',
                    'detail' => 'Add a title to the product.',
                    'documentation' => 'https://support.google.com/merchants/answer/0001',
                    'applicableCountries' => ['US', 'CA'],
                ],
                [
                    'code' => 'pending_review',
                    'severity' => 'DEMOTED',
                    'resolution' => 'PENDING_PROCESSING',
                    'attribute' => null,
                    'reportingContext' => 'LOCAL_INVENTORY_ADS',
                    'description' => null,
                    'detail' => null,
                    'documentation' => null,
                    'applicableCountries' => ['GB'],
                ],
            ],
            'creationDate' => '2026-09-01T10:00:00Z',
            'lastUpdateDate' => '2026-09-08T12:00:00Z',
            'googleExpirationDate' => '2026-10-08T12:00:00Z',
        ],
    ];
}

/**
 * @return array{
 *     aggregateProductStatuses: list<array{
 *         name: string,
 *         reportingContext: string,
 *         country: string,
 *         stats: array{activeCount: string, pendingCount: string, disapprovedCount: string, expiringCount: string}|null,
 *         itemLevelIssues?: list<array{
 *             code: string,
 *             severity: string,
 *             resolution: string,
 *             attribute: string,
 *             description: string,
 *             detail: string,
 *             documentationUri: string,
 *             productCount: string
 *         }>
 *     }>,
 *     nextPageToken: string
 * }
 */
function phase23AggregateResponse(): array
{
    return [
        'aggregateProductStatuses' => [
            [
                'name' => 'accounts/123/aggregateProductStatuses/SHOPPING_ADS~US',
                'reportingContext' => 'SHOPPING_ADS',
                'country' => 'US',
                'stats' => [
                    'activeCount' => '9223372036854775807',
                    'pendingCount' => '12',
                    'disapprovedCount' => '3',
                    'expiringCount' => '1',
                ],
                'itemLevelIssues' => [
                    [
                        'code' => 'invalid_gtin',
                        'severity' => 'DISAPPROVED',
                        'resolution' => 'MERCHANT_ACTION',
                        'attribute' => 'gtin',
                        'description' => 'The GTIN is invalid.',
                        'detail' => 'Use a valid GTIN.',
                        'documentationUri' => 'https://support.google.com/merchants/answer/0002',
                        'productCount' => '18446744073709551615',
                    ],
                ],
            ],
            [
                'name' => 'accounts/123/aggregateProductStatuses/LOCAL_INVENTORY_ADS~GB',
                'reportingContext' => 'LOCAL_INVENTORY_ADS',
                'country' => 'GB',
                'stats' => null,
            ],
        ],
        'nextPageToken' => 'next-page-token',
    ];
}

/**
 * @param ?MerchantCenterTransportResponseDTO $response
 */
final class Phase23FakeTransport implements MerchantCenterTransportInterface
{
    public int $productCalls = 0;
    public int $aggregateCalls = 0;
    public ?MerchantCenterProductRequestDTO $receivedProductRequest = null;
    public ?MerchantCenterAggregateRequestDTO $receivedAggregateRequest = null;

    public function __construct(
        private ?MerchantCenterTransportResponseDTO $response,
        private ?\Throwable $failure = null,
    ) {}

    public function getProduct(MerchantCenterProductRequestDTO $request): MerchantCenterTransportResponseDTO
    {
        $this->productCalls++;
        $this->receivedProductRequest = $request;

        return $this->responseOrThrow();
    }

    public function listAggregateProductStatuses(
        MerchantCenterAggregateRequestDTO $request,
    ): MerchantCenterTransportResponseDTO {
        $this->aggregateCalls++;
        $this->receivedAggregateRequest = $request;

        return $this->responseOrThrow();
    }

    private function responseOrThrow(): MerchantCenterTransportResponseDTO
    {
        if ($this->failure !== null) {
            throw $this->failure;
        }
        if ($this->response === null) {
            throw new \LogicException('Test transport response is missing.');
        }

        return $this->response;
    }
}

/**
 * @param array<string, mixed> $body
 * @return array{Phase23FakeTransport, MerchantCenterDiagnosticsService}
 */
function phase23ProductService(
    array $body,
    int $httpStatus = 200,
    ?\Throwable $failure = null,
): array {
    $transport = new Phase23FakeTransport(new MerchantCenterTransportResponseDTO($httpStatus, $body), $failure);
    return [$transport, new MerchantCenterDiagnosticsService($transport, new MerchantCenterResponseMapper())];
}

/**
 * @param array<string, mixed> $body
 * @return array{Phase23FakeTransport, MerchantCenterDiagnosticsService}
 */
function phase23AggregateService(
    array $body,
    int $httpStatus = 200,
    ?\Throwable $failure = null,
): array {
    $transport = new Phase23FakeTransport(new MerchantCenterTransportResponseDTO($httpStatus, $body), $failure);
    return [$transport, new MerchantCenterDiagnosticsService($transport, new MerchantCenterResponseMapper())];
}

$productRequest = new MerchantCenterProductRequestDTO('accounts/123/products/en~US~sku123');
[$productTransport, $productService] = phase23ProductService(phase23ProductResponse());
$productResult = $productService->getProductDiagnostics($productRequest);
assertInstanceOf23(MerchantCenterProductStatusResultDTO::class, $productResult, 'product result is typed');
assertSameValue23('accounts/123/products/en~US~sku123', $productResult->productName, 'product name');
assertSameValue23(null, $productResult->base64EncodedName, 'absent encoded name');
foreach ([phase23ProductResponse(), ['name' => 'accounts/123/products/en~US~sku/123']] as $encodedNameResponse) {
    $encodedNameResponse['base64EncodedName'] = 'accounts/123/products/ZW5-VVN-c2t1LzEyMw';
    [, $encodedNameService] = phase23ProductService($encodedNameResponse);
    assertSameValue23('accounts/123/products/ZW5-VVN-c2t1LzEyMw', $encodedNameService->getProductDiagnostics($productRequest)->base64EncodedName, 'encoded name');
}
assertSameValue23(2, count($productResult->destinationStatuses), 'multiple reporting contexts');
assertSameValue23('SHOPPING_ADS', $productResult->destinationStatuses[0]->reportingContext, 'reporting context');
assertSameValue23(['US'], $productResult->destinationStatuses[0]->approvedCountries, 'fully approved country');
assertSameValue23(['GB'], $productResult->destinationStatuses[1]->pendingCountries, 'pending country');
assertSameValue23(['AU'], $productResult->destinationStatuses[1]->disapprovedCountries, 'disapproved country');
assertSameValue23(['CA'], $productResult->destinationStatuses[1]->approvedCountries, 'mixed approved country');
assertSameValue23(2, count($productResult->itemLevelIssues), 'product issue count');
assertSameValue23('DISAPPROVED', $productResult->itemLevelIssues[0]->severity, 'product issue severity');
assertSameValue23('DEMOTED', $productResult->itemLevelIssues[1]->severity, 'second product issue severity');
assertSameValue23('MERCHANT_ACTION', $productResult->itemLevelIssues[0]->resolution, 'product issue resolution');
assertSameValue23(['US', 'CA'], $productResult->itemLevelIssues[0]->applicableCountries, 'issue countries');
assertSameValue23('2026-09-01T10:00:00Z', $productResult->creationDate, 'creation date');
assertSameValue23('2026-09-08T12:00:00Z', $productResult->lastUpdateDate, 'last update date');
assertSameValue23('2026-10-08T12:00:00Z', $productResult->googleExpirationDate, 'expiration date');
assertSameValue23(1, $productTransport->productCalls, 'product transport called once');
assertSameValue23($productRequest, $productTransport->receivedProductRequest, 'product request forwarded');

$unknownProductResponse = phase23ProductResponse();
$unknownProductResponse['productStatus']['destinationStatuses'][0]['reportingContext'] = 'FUTURE_CONTEXT';
$unknownProductResponse['productStatus']['itemLevelIssues'][0]['severity'] = 'FUTURE_SEVERITY';
$unknownProductResponse['productStatus']['itemLevelIssues'][0]['resolution'] = 'FUTURE_RESOLUTION';
[, $unknownProductService] = phase23ProductService($unknownProductResponse);
$unknownProductResult = $unknownProductService->getProductDiagnostics($productRequest);
assertSameValue23('FUTURE_CONTEXT', $unknownProductResult->destinationStatuses[0]->reportingContext, 'unknown product context preserved');
assertSameValue23('FUTURE_SEVERITY', $unknownProductResult->itemLevelIssues[0]->severity, 'unknown product severity preserved');
assertSameValue23('FUTURE_RESOLUTION', $unknownProductResult->itemLevelIssues[0]->resolution, 'unknown product resolution preserved');

/** @var array<string, mixed> $missingProductStatus */
$missingProductStatus = ['name' => 'accounts/123/products/en~US~missing-status'];
[$missingProductTransport, $missingProductService] = phase23ProductService($missingProductStatus);
$missingProductResult = $missingProductService->getProductDiagnostics(
    new MerchantCenterProductRequestDTO('accounts/123/products/en~US~missing-status'),
);
assertSameValue23([], $missingProductResult->destinationStatuses, 'missing product status has no destinations');
assertSameValue23([], $missingProductResult->itemLevelIssues, 'missing product status has no issues');
assertSameValue23(null, $missingProductResult->creationDate, 'missing product status creation date');
assertSameValue23(null, $missingProductResult->lastUpdateDate, 'missing product status update date');
assertSameValue23(null, $missingProductResult->googleExpirationDate, 'missing product status expiration date');
assertSameValue23(1, $missingProductTransport->productCalls, 'missing product status still calls once');

/** @var array<string, mixed> $optionalProductStatus */
$optionalProductStatus = [
    'name' => 'accounts/123/products/en~US~optional-fields',
    'productStatus' => [],
];
[, $optionalProductService] = phase23ProductService($optionalProductStatus);
$optionalProductResult = $optionalProductService->getProductDiagnostics(
    new MerchantCenterProductRequestDTO('accounts/123/products/en~US~optional-fields'),
);
assertSameValue23([], $optionalProductResult->itemLevelIssues, 'missing optional issue array is empty');
assertSameValue23([], $optionalProductResult->destinationStatuses, 'empty destination array maps to empty list');
assertSameValue23(null, $optionalProductResult->creationDate, 'empty product status creation date');
assertSameValue23(null, $optionalProductResult->lastUpdateDate, 'empty product status update date');
assertSameValue23(null, $optionalProductResult->googleExpirationDate, 'empty product status expiration date');

$malformedProductCaught = false;
try {
    $malformedProductResponse = [
        'name' => 'accounts/123/products/en~US~malformed-statuses',
        'productStatus' => ['destinationStatuses' => 'not-a-list'],
    ];
    [, $malformedProductService] = phase23ProductService($malformedProductResponse);
    $malformedProductService->getProductDiagnostics($productRequest);
} catch (MerchantCenterMalformedResponseException $exception) {
    $malformedProductCaught = str_contains($exception->getMessage(), 'productStatus.destinationStatuses');
}
assertTrueValue23($malformedProductCaught, 'malformed product response throws dedicated exception');

$nonTwoHundredProductCaught = false;
$nonTwoHundredProductTransport = new Phase23FakeTransport(new MerchantCenterTransportResponseDTO(403, ['error' => ['status' => 'PERMISSION_DENIED', 'details' => [['@type' => 'type.googleapis.com/google.rpc.ErrorInfo', 'reason' => 'forbidden', 'metadata' => ['REASON' => 'PERMISSION_DENIED_ACCOUNTS', 'ACCOUNT_IDS' => '[12345]']]]]]));
$nonTwoHundredProductService = new MerchantCenterDiagnosticsService(
    $nonTwoHundredProductTransport,
    new MerchantCenterResponseMapper(),
);
try {
    $nonTwoHundredProductService->getProductDiagnostics($productRequest);
} catch (MerchantCenterTransportException $exception) {
    $nonTwoHundredProductCaught = $exception->httpStatus === 403 && $exception->getMeta() === ['provider_http_status' => 403, 'provider_status' => 'PERMISSION_DENIED', 'provider_reason' => 'PERMISSION_DENIED_ACCOUNTS'];
    assertSameValue23(1, $nonTwoHundredProductTransport->productCalls, 'non-2xx product call count');
}
assertTrueValue23($nonTwoHundredProductCaught, 'non-2xx product response throws transport exception');

[$invalidProductTransport, $invalidProductService] = phase23ProductService(phase23ProductResponse());
foreach (['   ', '123', 'en~US~sku123', 'accounts/123', 'accounts/123/products/', 'accounts//products/a', 'accounts/123/products/en~US~sku/123', '/accounts/123/products/a', 'https://merchantapi.googleapis.com/products/v1/accounts/123/products/a'] as $invalidProductName) {
    $invalidProductCaught = false;
    try {
        $invalidProductService->getProductDiagnostics(new MerchantCenterProductRequestDTO($invalidProductName));
    } catch (MerchantCenterInvalidRequestException $exception) {
        $invalidProductCaught = str_contains($exception->getMessage(), '[name]');
    }
    assertTrueValue23($invalidProductCaught, "product name '{$invalidProductName}' throws");
    assertSameValue23(0, $invalidProductTransport->productCalls, 'invalid product request does not call transport');
}
foreach (['accounts/123/products/en~US~sku123', 'accounts/123/products/local~en~US~sku 1', 'accounts/123/products/ZW5-VVN-c2t1LzEyMw'] as $validProductName) {
    $invalidProductService->getProductDiagnostics(new MerchantCenterProductRequestDTO($validProductName));
    assertSameValue23($validProductName, $invalidProductTransport->receivedProductRequest?->name, 'a product name in the format of Google is sent as given');
}

$productTransportFailure = new MerchantCenterTransportException('transport unavailable');
[$failureProductTransport, $failureProductService] = phase23ProductService([], 200, $productTransportFailure);
$sameProductFailure = false;
try {
    $failureProductService->getProductDiagnostics($productRequest);
} catch (MerchantCenterTransportException $exception) {
    $sameProductFailure = $exception === $productTransportFailure;
}
assertTrueValue23($sameProductFailure, 'product transport failure is propagated without wrapping');
assertSameValue23(1, $failureProductTransport->productCalls, 'transport failure has no retry');

$serviceConstructor = (new ReflectionClass(MerchantCenterDiagnosticsService::class))->getConstructor();
$constructorTypes = [];
if ($serviceConstructor !== null) {
    foreach ($serviceConstructor->getParameters() as $parameter) {
        $type = $parameter->getType();
        $constructorTypes[] = $type instanceof ReflectionNamedType ? $type->getName() : null;
    }
}
assertSameValue23(
    [MerchantCenterTransportInterface::class, MerchantCenterResponseMapper::class],
    $constructorTypes,
    'service depends only on merchant transport and mapper',
);
assertNotInstanceOf23(
    \Maatify\Seo\Validation\DTO\SeoValidationResultDTO::class,
    $productResult,
    'merchant result is not a core validation DTO',
);

$aggregateRequest = new MerchantCenterAggregateRequestDTO(
    parent: 'accounts/123',
    pageSize: 100,
    pageToken: 'page-token-from-host',
    filter: 'reportingContext = "SHOPPING_ADS" AND country = "US"',
);
[$aggregateTransport, $aggregateService] = phase23AggregateService(phase23AggregateResponse());
$aggregateResult = $aggregateService->listAggregateProductDiagnostics($aggregateRequest);
assertInstanceOf23(MerchantCenterAggregateStatusListResultDTO::class, $aggregateResult, 'aggregate result is typed');
assertSameValue23(2, count($aggregateResult->statuses), 'aggregate status count');
assertSameValue23('SHOPPING_ADS', $aggregateResult->statuses[0]->reportingContext, 'aggregate reporting context');
assertSameValue23('US', $aggregateResult->statuses[0]->country, 'aggregate country');
assertSameValue23('9223372036854775807', $aggregateResult->statuses[0]->stats?->activeCount, 'active int64 remains string');
assertSameValue23('12', $aggregateResult->statuses[0]->stats?->pendingCount, 'pending count');
assertSameValue23('3', $aggregateResult->statuses[0]->stats?->disapprovedCount, 'disapproved count');
assertSameValue23('1', $aggregateResult->statuses[0]->stats?->expiringCount, 'expiring count');
assertSameValue23('string', get_debug_type($aggregateResult->statuses[0]->stats?->activeCount), 'active count is a PHP string');
assertSameValue23(1, count($aggregateResult->statuses[0]->itemLevelIssues), 'aggregate issue count');
assertSameValue23('invalid_gtin', $aggregateResult->statuses[0]->itemLevelIssues[0]->code, 'aggregate issue code');
assertSameValue23('DISAPPROVED', $aggregateResult->statuses[0]->itemLevelIssues[0]->severity, 'aggregate issue severity');
assertSameValue23('MERCHANT_ACTION', $aggregateResult->statuses[0]->itemLevelIssues[0]->resolution, 'aggregate issue resolution');
assertSameValue23('18446744073709551615', $aggregateResult->statuses[0]->itemLevelIssues[0]->productCount, 'aggregate product count remains string');
assertSameValue23('https://support.google.com/merchants/answer/0002', $aggregateResult->statuses[0]->itemLevelIssues[0]->documentationUri, 'aggregate documentation URI');
assertSameValue23(null, $aggregateResult->statuses[1]->stats, 'missing aggregate stats maps to null');
assertSameValue23('next-page-token', $aggregateResult->nextPageToken, 'next page token');
assertSameValue23(1, $aggregateTransport->aggregateCalls, 'aggregate transport called exactly once');
assertSameValue23($aggregateRequest, $aggregateTransport->receivedAggregateRequest, 'aggregate request forwarded unchanged');

$sparseStats = [];
foreach ([['activeCount' => '7'], ['activeCount' => '7', 'pendingCount' => null], []] as $rawStats) {
    $sparseStats[] = (new MerchantCenterResponseMapper())->mapAggregateStatusListResponse(['aggregateProductStatuses' => [
        ['name' => 'accounts/1/aggregateProductStatuses/a', 'reportingContext' => 'SHOPPING_ADS', 'country' => 'US', 'stats' => $rawStats],
    ]])->statuses[0]->stats;
}
assertSameValue23(
    [['7', '0', '0', '0'], ['7', '0', '0', '0'], ['0', '0', '0', '0']],
    array_map(static fn(?object $stats): array => array_values(get_object_vars($stats ?? new stdClass())), $sparseStats),
    'an omitted counter is zero',
);

[$paddedTransport, $paddedService] = phase23ProductService([]);
try {
    $paddedService->getProductDiagnostics(new MerchantCenterProductRequestDTO(" accounts/1/products/2\n"));
} catch (MerchantCenterMalformedResponseException) {
    // The empty body does not matter here.
}
assertSameValue23('accounts/1/products/2', $paddedTransport->receivedProductRequest?->name, 'product name is sent trimmed');

$paddedService->listAggregateProductDiagnostics(new MerchantCenterAggregateRequestDTO(' accounts/1 ', 5, "\ttoken ", ' country = "EG" '));
assertSameValue23(
    ['accounts/1', 5, 'token', 'country = "EG"'],
    array_values(get_object_vars($paddedTransport->receivedAggregateRequest ?? new stdClass())),
    'aggregate request is sent trimmed',
);

$providerCoercedPageSizeRequest = new MerchantCenterAggregateRequestDTO(
    parent: 'accounts/123',
    pageSize: 251,
);
[$providerCoercedPageSizeTransport, $providerCoercedPageSizeService] = phase23AggregateService(
    phase23AggregateResponse(),
);
$providerCoercedPageSizeService->listAggregateProductDiagnostics($providerCoercedPageSizeRequest);
assertSameValue23(1, $providerCoercedPageSizeTransport->aggregateCalls, 'page size above provider maximum calls once');
assertSameValue23(
    251,
    $providerCoercedPageSizeTransport->receivedAggregateRequest?->pageSize,
    'page size above provider maximum is passed through unchanged',
);

$unknownAggregateResponse = phase23AggregateResponse();
$unknownAggregateResponse['aggregateProductStatuses'][0]['itemLevelIssues'][0]['severity'] = 'FUTURE_AGGREGATE_SEVERITY';
$unknownAggregateResponse['aggregateProductStatuses'][0]['itemLevelIssues'][0]['resolution'] = 'FUTURE_AGGREGATE_RESOLUTION';
[, $unknownAggregateService] = phase23AggregateService($unknownAggregateResponse);
$unknownAggregateResult = $unknownAggregateService->listAggregateProductDiagnostics($aggregateRequest);
assertSameValue23(
    'FUTURE_AGGREGATE_SEVERITY',
    $unknownAggregateResult->statuses[0]->itemLevelIssues[0]->severity,
    'unknown aggregate severity preserved',
);
assertSameValue23(
    'FUTURE_AGGREGATE_RESOLUTION',
    $unknownAggregateResult->statuses[0]->itemLevelIssues[0]->resolution,
    'unknown aggregate resolution preserved',
);

[$emptyAggregateTransport, $emptyAggregateService] = phase23AggregateService([]);
$emptyAggregateResult = $emptyAggregateService->listAggregateProductDiagnostics(
    new MerchantCenterAggregateRequestDTO('accounts/123'),
);
assertSameValue23([], $emptyAggregateResult->statuses, 'missing aggregate list maps to empty list');
assertSameValue23(null, $emptyAggregateResult->nextPageToken, 'missing aggregate next page token');
assertSameValue23(1, $emptyAggregateTransport->aggregateCalls, 'empty aggregate response calls once');

$malformedAggregateCaught = false;
try {
    $malformedAggregateResponse = [
        'aggregateProductStatuses' => [[
            'name' => 'accounts/123/aggregateProductStatuses/SHOPPING_ADS~US',
            'reportingContext' => 'SHOPPING_ADS',
            'country' => 'US',
            'stats' => ['activeCount' => 123],
        ]],
    ];
    [, $malformedAggregateService] = phase23AggregateService($malformedAggregateResponse);
    $malformedAggregateService->listAggregateProductDiagnostics($aggregateRequest);
} catch (MerchantCenterMalformedResponseException $exception) {
    $malformedAggregateCaught = str_contains($exception->getMessage(), 'activeCount');
}
assertTrueValue23($malformedAggregateCaught, 'malformed aggregate response throws dedicated exception');

$nonTwoHundredAggregateCaught = false;
$nonTwoHundredAggregateTransport = new Phase23FakeTransport(new MerchantCenterTransportResponseDTO(500, []));
$nonTwoHundredAggregateService = new MerchantCenterDiagnosticsService(
    $nonTwoHundredAggregateTransport,
    new MerchantCenterResponseMapper(),
);
try {
    $nonTwoHundredAggregateService->listAggregateProductDiagnostics(
        new MerchantCenterAggregateRequestDTO('accounts/123'),
    );
} catch (MerchantCenterTransportException $exception) {
    $nonTwoHundredAggregateCaught = $exception->httpStatus === 500;
    assertSameValue23(1, $nonTwoHundredAggregateTransport->aggregateCalls, 'non-2xx aggregate call count');
}
assertTrueValue23($nonTwoHundredAggregateCaught, 'non-2xx aggregate response throws transport exception');

foreach ([
    new MerchantCenterAggregateRequestDTO(''),
    new MerchantCenterAggregateRequestDTO('123'),
    new MerchantCenterAggregateRequestDTO('accounts/'),
    new MerchantCenterAggregateRequestDTO('accounts/123/'),
    new MerchantCenterAggregateRequestDTO('accounts/123/products/a'),
    new MerchantCenterAggregateRequestDTO('accounts/123', pageSize: 0),
    new MerchantCenterAggregateRequestDTO('accounts/123', pageSize: 2_147_483_648),
    new MerchantCenterAggregateRequestDTO('accounts/123', pageToken: ''),
    new MerchantCenterAggregateRequestDTO('accounts/123', filter: ''),
] as $invalidAggregateRequest) {
    [$invalidAggregateTransport, $invalidAggregateService] = phase23AggregateService(phase23AggregateResponse());
    try {
        $invalidAggregateService->listAggregateProductDiagnostics($invalidAggregateRequest);
        assertTrueValue23(false, 'invalid aggregate request throws');
    } catch (MerchantCenterInvalidRequestException) {
        assertSameValue23(0, $invalidAggregateTransport->aggregateCalls, 'invalid aggregate request does not call transport');
    }
}

[$largePageTransport, $largePageService] = phase23AggregateService(phase23AggregateResponse());
$largePageService->listAggregateProductDiagnostics(new MerchantCenterAggregateRequestDTO('accounts/123', pageSize: 2_147_483_647));
assertSameValue23(2_147_483_647, $largePageTransport->receivedAggregateRequest?->pageSize, 'the largest int32 page size is sent as given');

$aggregateTransportFailure = new MerchantCenterTransportException('aggregate transport unavailable');
[$failureAggregateTransport, $failureAggregateService] = phase23AggregateService([], 200, $aggregateTransportFailure);
$sameAggregateFailure = false;
try {
    $failureAggregateService->listAggregateProductDiagnostics(
        new MerchantCenterAggregateRequestDTO('accounts/123'),
    );
} catch (MerchantCenterTransportException $exception) {
    $sameAggregateFailure = $exception === $aggregateTransportFailure;
}
assertTrueValue23($sameAggregateFailure, 'aggregate transport failure is propagated without wrapping');
assertSameValue23(1, $failureAggregateTransport->aggregateCalls, 'aggregate transport failure has no retry');

echo "Phase 23 Merchant Center eligibility diagnostics tests passed.\n";
