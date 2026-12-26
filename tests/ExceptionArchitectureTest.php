<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use Maatify\Exceptions\Enum\ErrorCategoryEnum;
use Maatify\Exceptions\Enum\ErrorCodeEnum;
use Maatify\Exceptions\Contracts\ApiAwareExceptionInterface;
use Maatify\Exceptions\Exception\Conflict\GenericConflictMaatifyException;
use Maatify\Exceptions\Exception\MaatifyException;
use Maatify\Exceptions\Exception\NotFound\ResourceNotFoundMaatifyException;
use Maatify\Exceptions\Exception\System\SystemMaatifyException;
use Maatify\Exceptions\Exception\Validation\InvalidArgumentMaatifyException;
use Maatify\Seo\Exception\SeoCodeAlreadyExistsException;
use Maatify\Seo\Exception\SeoConfigurationException;
use Maatify\Seo\Exception\SeoConflictException;
use Maatify\Seo\Exception\SeoExceptionInterface;
use Maatify\Seo\Factory\SeoBindings;
use Maatify\Seo\Exception\SeoInvalidArgumentException;
use Maatify\Seo\Exception\SeoNotFoundException;
use Maatify\Seo\JsonLd\Service\SchemaGeneratorService;
use Maatify\Seo\Metadata\Service\MetaGeneratorService;
use Maatify\Seo\Page\Command\RenderSeoPageCommand;
use Maatify\Seo\Page\Service\SeoPageRenderService;
use Maatify\Seo\Redirect\Repository\Pdo\PdoRedirectRepository;
use Maatify\Seo\Redirect\Service\RedirectCommandService;
use Maatify\Seo\Redirect\Service\RedirectManagerService;
use Maatify\Seo\Redirect\Service\RedirectQueryService;
use Maatify\Seo\SeoOverride\Repository\Pdo\PdoSeoOverrideRepository;
use Maatify\Seo\SeoOverride\Service\SeoOverrideQueryService;
use Maatify\Seo\Sitemap\Service\SitemapGeneratorService;
use Maatify\Seo\SearchConsole\Exception\SearchConsoleException;
use Maatify\Seo\SearchConsole\Exception\SearchConsoleInvalidRequestException;
use Maatify\Seo\SearchConsole\Exception\SearchConsoleMalformedResponseException;
use Maatify\Seo\SearchConsole\Exception\SearchConsoleTransportException;
use Maatify\Seo\JsonLd\Exception\JsonLdBuildException;
use Maatify\Seo\MerchantCenter\Exception\MerchantCenterException;
use Maatify\Seo\MerchantCenter\Exception\MerchantCenterInvalidRequestException;
use Maatify\Seo\MerchantCenter\Exception\MerchantCenterMalformedResponseException;
use Maatify\Seo\MerchantCenter\Exception\MerchantCenterTransportException;

function testExceptionArchitectureTestAssertSameValue(mixed $expected, mixed $actual, string $message): void
{
    if ($expected !== $actual) {
        throw new RuntimeException(sprintf(
            '%s. Expected %s, got %s.',
            $message,
            var_export($expected, true),
            var_export($actual, true),
        ));
    }
}

function testExceptionArchitectureTestAssertTrueValue(bool $actual, string $message): void
{
    testExceptionArchitectureTestAssertSameValue(true, $actual, $message);
}

function assertSeoMarker(\Throwable $exception, string $label): void
{
    testExceptionArchitectureTestAssertTrueValue($exception instanceof SeoExceptionInterface, "{$label} implements the SEO marker");
}

/** @param class-string $class */
function assertParentClass(string $class, string $expectedParent, string $label): void
{
    $parent = (new ReflectionClass($class))->getParentClass();
    testExceptionArchitectureTestAssertSameValue($expectedParent, $parent === false ? null : $parent->getName(), $label);
}

function assertIsInstanceOfClass(string $expectedClass, mixed $actual, string $label): void
{
    testExceptionArchitectureTestAssertTrueValue($actual instanceof $expectedClass, $label);
}

function assertTaxonomy(
    ApiAwareExceptionInterface&SeoExceptionInterface $exception,
    ErrorCodeEnum $errorCode,
    ErrorCategoryEnum $category,
    int $httpStatus,
    bool $safe,
    string $label,
): void {
    testExceptionArchitectureTestAssertSameValue($errorCode, $exception->getErrorCode(), "{$label} error code");
    testExceptionArchitectureTestAssertSameValue($category, $exception->getCategory(), "{$label} category");
    testExceptionArchitectureTestAssertSameValue($httpStatus, $exception->getHttpStatus(), "{$label} HTTP status");
    testExceptionArchitectureTestAssertSameValue($safe, $exception->isSafe(), "{$label} safe flag");
    testExceptionArchitectureTestAssertSameValue(false, $exception->isRetryable(), "{$label} retryable default");
}

$invalidArgumentFactories = [
    [SeoInvalidArgumentException::emptyField('title'), 1001, 'Field [title] must not be empty.'],
    [SeoInvalidArgumentException::invalidId('id'), 1002, 'Field [id] must be a positive integer >= 1.'],
    [SeoInvalidArgumentException::invalidHttpStatus(200), 1003, 'HTTP status [200] is invalid for SEO redirects.'],
    [SeoInvalidArgumentException::invalidSchemaEntry('schema'), 1001, 'Field [schema] must be a non-empty associative JSON-LD schema array, a JsonLdSchemaDTO, or a JSON-LD builder.'],
    [SeoInvalidArgumentException::invalidUrl('invalid-url'), 1004, 'URL [invalid-url] is invalid.'],
    [SeoInvalidArgumentException::invalidValue('canonical', 'must be absolute'), 1005, 'Field [canonical] is invalid: must be absolute'],
];

assertParentClass(
    SeoInvalidArgumentException::class,
    InvalidArgumentMaatifyException::class,
    'SeoInvalidArgumentException uses the shared validation parent',
);

foreach ($invalidArgumentFactories as $index => [$exception, $legacyCode, $message]) {
    assertSeoMarker($exception, "SEO invalid argument {$index}");
    assertTaxonomy(
        $exception,
        ErrorCodeEnum::INVALID_ARGUMENT,
        ErrorCategoryEnum::VALIDATION,
        400,
        true,
        "SEO invalid argument {$index}",
    );
    testExceptionArchitectureTestAssertSameValue($legacyCode, $exception->getCode(), "SEO invalid argument {$index} legacy code");
    testExceptionArchitectureTestAssertSameValue($message, $exception->getMessage(), "SEO invalid argument {$index} message");
}

assertParentClass(
    SeoNotFoundException::class,
    ResourceNotFoundMaatifyException::class,
    'SeoNotFoundException uses the shared not-found parent',
);

$notFoundById = SeoNotFoundException::withId(17);
assertSeoMarker($notFoundById, 'SEO not found by id');
assertTaxonomy($notFoundById, ErrorCodeEnum::RESOURCE_NOT_FOUND, ErrorCategoryEnum::NOT_FOUND, 404, true, 'SEO not found by id');
testExceptionArchitectureTestAssertSameValue(2001, $notFoundById->getCode(), 'SEO not found by id legacy code');
testExceptionArchitectureTestAssertSameValue('Seo record with id [17] not found.', $notFoundById->getMessage(), 'SEO not found by id message');

$notFoundByCode = SeoNotFoundException::withCode('home-page');
assertSeoMarker($notFoundByCode, 'SEO not found by code');
assertTaxonomy($notFoundByCode, ErrorCodeEnum::RESOURCE_NOT_FOUND, ErrorCategoryEnum::NOT_FOUND, 404, true, 'SEO not found by code');
testExceptionArchitectureTestAssertSameValue(2002, $notFoundByCode->getCode(), 'SEO not found by code legacy code');
testExceptionArchitectureTestAssertSameValue('Seo record with code [home-page] not found.', $notFoundByCode->getMessage(), 'SEO not found by code message');

assertParentClass(
    SeoConflictException::class,
    GenericConflictMaatifyException::class,
    'SeoConflictException uses the shared conflict parent',
);

$conflict = SeoConflictException::dueToReason('duplicate route');
assertSeoMarker($conflict, 'SEO conflict');
assertTaxonomy($conflict, ErrorCodeEnum::CONFLICT, ErrorCategoryEnum::CONFLICT, 409, true, 'SEO conflict');
testExceptionArchitectureTestAssertSameValue(4001, $conflict->getCode(), 'SEO conflict legacy code');
testExceptionArchitectureTestAssertSameValue('Seo conflict occurred: duplicate route', $conflict->getMessage(), 'SEO conflict message');

assertParentClass(
    SeoCodeAlreadyExistsException::class,
    GenericConflictMaatifyException::class,
    'SeoCodeAlreadyExistsException uses the shared conflict parent',
);

$codeAlreadyExists = SeoCodeAlreadyExistsException::forCode('article');
assertSeoMarker($codeAlreadyExists, 'SEO code already exists');
assertTaxonomy($codeAlreadyExists, ErrorCodeEnum::CONFLICT, ErrorCategoryEnum::CONFLICT, 409, true, 'SEO code already exists');
testExceptionArchitectureTestAssertSameValue(3001, $codeAlreadyExists->getCode(), 'SEO code already exists legacy code');
testExceptionArchitectureTestAssertSameValue('Seo record with code [article] already exists.', $codeAlreadyExists->getMessage(), 'SEO code already exists message');

$uniqueKeyAlreadyExists = SeoCodeAlreadyExistsException::forUniqueKey('redirect:article');
assertSeoMarker($uniqueKeyAlreadyExists, 'SEO unique key already exists');
testExceptionArchitectureTestAssertSameValue(3001, $uniqueKeyAlreadyExists->getCode(), 'SEO unique key legacy code');
testExceptionArchitectureTestAssertSameValue('Seo record with unique key [redirect:article] already exists.', $uniqueKeyAlreadyExists->getMessage(), 'SEO unique key message');

assertParentClass(SearchConsoleException::class, MaatifyException::class, 'Search Console family extends MaatifyException');
assertParentClass(MerchantCenterException::class, MaatifyException::class, 'Merchant Center family extends MaatifyException');

$searchConsoleInvalidRequest = SearchConsoleInvalidRequestException::forField('siteUrl', 'must be an absolute URL');
assertIsInstanceOfClass(SearchConsoleException::class, $searchConsoleInvalidRequest, 'Search Console invalid request remains catchable by its family');
assertSeoMarker($searchConsoleInvalidRequest, 'Search Console invalid request');
assertTaxonomy($searchConsoleInvalidRequest, ErrorCodeEnum::INVALID_ARGUMENT, ErrorCategoryEnum::VALIDATION, 400, true, 'Search Console invalid request');

$searchConsoleMalformedResponse = SearchConsoleMalformedResponseException::forPath('inspectionResult', 'is missing');
assertIsInstanceOfClass(SearchConsoleException::class, $searchConsoleMalformedResponse, 'Search Console malformed response remains catchable by its family');
assertSeoMarker($searchConsoleMalformedResponse, 'Search Console malformed response');
assertTaxonomy($searchConsoleMalformedResponse, ErrorCodeEnum::MAATIFY_ERROR, ErrorCategoryEnum::SYSTEM, 500, false, 'Search Console malformed response');

$searchConsolePrevious = new RuntimeException('provider connection detail');
$searchConsoleTransport = new SearchConsoleTransportException('Search Console transport failed.', 403, $searchConsolePrevious);
assertIsInstanceOfClass(SearchConsoleException::class, $searchConsoleTransport, 'Search Console transport remains catchable by its family');
assertSeoMarker($searchConsoleTransport, 'Search Console transport');
assertTaxonomy($searchConsoleTransport, ErrorCodeEnum::MAATIFY_ERROR, ErrorCategoryEnum::SYSTEM, 500, false, 'Search Console transport');
testExceptionArchitectureTestAssertSameValue(403, $searchConsoleTransport->httpStatus, 'Search Console provider HTTP status');
testExceptionArchitectureTestAssertSameValue($searchConsolePrevious, $searchConsoleTransport->getPrevious(), 'Search Console previous exception');
testExceptionArchitectureTestAssertSameValue('Search Console provider request failed with HTTP status [429].', SearchConsoleTransportException::forHttpStatus(429)->getMessage(), 'Search Console transport factory message');
testExceptionArchitectureTestAssertSameValue(429, SearchConsoleTransportException::forHttpStatus(429)->httpStatus, 'Search Console transport factory provider status');

$merchantCenterInvalidRequest = MerchantCenterInvalidRequestException::forField('offerId', 'must not be empty');
assertIsInstanceOfClass(MerchantCenterException::class, $merchantCenterInvalidRequest, 'Merchant Center invalid request remains catchable by its family');
assertSeoMarker($merchantCenterInvalidRequest, 'Merchant Center invalid request');
assertTaxonomy($merchantCenterInvalidRequest, ErrorCodeEnum::INVALID_ARGUMENT, ErrorCategoryEnum::VALIDATION, 400, true, 'Merchant Center invalid request');

$merchantCenterMalformedResponse = MerchantCenterMalformedResponseException::forPath('product', 'is malformed');
assertIsInstanceOfClass(MerchantCenterException::class, $merchantCenterMalformedResponse, 'Merchant Center malformed response remains catchable by its family');
assertSeoMarker($merchantCenterMalformedResponse, 'Merchant Center malformed response');
assertTaxonomy($merchantCenterMalformedResponse, ErrorCodeEnum::MAATIFY_ERROR, ErrorCategoryEnum::SYSTEM, 500, false, 'Merchant Center malformed response');

$merchantCenterPrevious = new RuntimeException('provider response detail');
$merchantCenterTransport = new MerchantCenterTransportException('Merchant Center transport failed.', 403, $merchantCenterPrevious);
assertIsInstanceOfClass(MerchantCenterException::class, $merchantCenterTransport, 'Merchant Center transport remains catchable by its family');
assertSeoMarker($merchantCenterTransport, 'Merchant Center transport');
assertTaxonomy($merchantCenterTransport, ErrorCodeEnum::MAATIFY_ERROR, ErrorCategoryEnum::SYSTEM, 500, false, 'Merchant Center transport');
testExceptionArchitectureTestAssertSameValue(403, $merchantCenterTransport->httpStatus, 'Merchant Center provider HTTP status');
testExceptionArchitectureTestAssertSameValue($merchantCenterPrevious, $merchantCenterTransport->getPrevious(), 'Merchant Center previous exception');
testExceptionArchitectureTestAssertSameValue('Merchant Center provider request failed with HTTP status [429].', MerchantCenterTransportException::forHttpStatus(429)->getMessage(), 'Merchant Center transport factory message');
testExceptionArchitectureTestAssertSameValue(429, MerchantCenterTransportException::forHttpStatus(429)->httpStatus, 'Merchant Center transport factory provider status');

foreach ([SearchConsoleTransportException::class, MerchantCenterTransportException::class] as $transportException) {
    foreach ([403 => false, 429 => true, 500 => false, 503 => true] as $providerStatus => $isRetryable) {
        testExceptionArchitectureTestAssertSameValue($isRetryable, $transportException::forHttpStatus($providerStatus)->isRetryable(), "{$transportException} retry for {$providerStatus}");
        testExceptionArchitectureTestAssertSameValue($isRetryable, (new $transportException('Failed.', $providerStatus))->isRetryable(), "{$transportException} constructor retry for {$providerStatus}");
    }
    testExceptionArchitectureTestAssertSameValue(false, (new $transportException('Failed.'))->isRetryable(), "{$transportException} retry without a status");
    testExceptionArchitectureTestAssertSameValue(['provider_http_status' => 503], $transportException::forHttpStatus(503)->getMeta(), "{$transportException} meta without a body");
    testExceptionArchitectureTestAssertSameValue(
        ['provider_http_status' => 429, 'provider_status' => 'RESOURCE_EXHAUSTED', 'provider_reason' => 'rateLimitExceeded'],
        $transportException::forHttpStatus(429, ['error' => [
            'code' => 429,
            'message' => 'Quota exceeded for account 12345',
            'status' => 'RESOURCE_EXHAUSTED',
            'errors' => [['reason' => 'rateLimitExceeded', 'message' => 'Quota exceeded for account 12345']],
            'details' => [['metadata' => ['consumer' => 'projects/12345']]],
        ]])->getMeta(),
        "{$transportException} meta keeps the cause without the provider message",
    );
    $errorInfo = [
        '@type' => 'type.googleapis.com/google.rpc.ErrorInfo',
        'reason' => 'quotaExceeded',
        'domain' => 'merchantapi.googleapis.com',
        'metadata' => ['REASON' => 'QUOTA_REQUEST_RATE_TOO_HIGH', 'ACCOUNT_IDS' => '[12345]'],
    ];
    foreach ([
        'QUOTA_REQUEST_RATE_TOO_HIGH' => [['@type' => 'type.googleapis.com/google.rpc.Help'], $errorInfo],
        'quotaExceeded' => [['metadata' => ['ACCOUNT_IDS' => '[12345]']] + $errorInfo],
        'rateLimitExceeded' => [['metadata' => ['REASON' => 'account 12345'], 'reason' => 'user@example.com'] + $errorInfo],
    ] as $expectedReason => $details) {
        testExceptionArchitectureTestAssertSameValue(
            ['provider_http_status' => 429, 'provider_status' => 'RESOURCE_EXHAUSTED', 'provider_reason' => $expectedReason],
            $transportException::forHttpStatus(429, ['error' => ['status' => 'RESOURCE_EXHAUSTED', 'details' => $details, 'errors' => [['reason' => 'rateLimitExceeded']]]])->getMeta(),
            "{$transportException} meta reads the most specific reason: {$expectedReason}",
        );
    }
    foreach (['text', ['status' => 'account 12345', 'errors' => [['reason' => 'user@example.com']]], ['status' => 7, 'errors' => 'x']] as $unusable) {
        testExceptionArchitectureTestAssertSameValue(['provider_http_status' => 400], $transportException::forHttpStatus(400, ['error' => $unusable])->getMeta(), "{$transportException} meta ignores unusable error values");
    }
}

foreach ([
    'Missing SEO binding dependency [PDO].' => [],
    'SEO binding dependency [PDO] has an invalid instance type.' => [PDO::class => new stdClass()],
] as $expectedMessage => $services) {
    try {
        SeoBindings::all()[PdoRedirectRepository::class]($services);
        throw new RuntimeException('Expected a configuration exception.');
    } catch (SeoConfigurationException $configurationException) {
        assertSeoMarker($configurationException, 'Bindings configuration error');
        assertIsInstanceOfClass(SystemMaatifyException::class, $configurationException, 'Bindings configuration error uses the shared system parent');
        assertTaxonomy($configurationException, ErrorCodeEnum::MAATIFY_ERROR, ErrorCategoryEnum::SYSTEM, 500, false, 'Bindings configuration error');
        testExceptionArchitectureTestAssertSameValue(5001, $configurationException->getCode(), 'Bindings configuration error code');
        testExceptionArchitectureTestAssertSameValue($expectedMessage, $configurationException->getMessage(), 'Bindings configuration error message');
    }
}

// A PDO that finds nothing is enough to reach the check for the missing service.
$pdo = new class extends PDO {
    public int $errorMode = PDO::ERRMODE_EXCEPTION;

    public function __construct() {}

    public function getAttribute(int $attribute): mixed
    {
        return $attribute === PDO::ATTR_ERRMODE ? $this->errorMode : null;
    }

    /** @param array<mixed> $options */
    public function prepare(string $query, array $options = []): PDOStatement|false
    {
        throw new SeoNotFoundException('No override.');
    }
};
foreach ([PDO::ERRMODE_SILENT, PDO::ERRMODE_WARNING] as $errorMode) {
    $pdo->errorMode = $errorMode;
    foreach ([PdoRedirectRepository::class, PdoSeoOverrideRepository::class] as $repositoryClass) {
        $errorModeException = null;
        try {
            new $repositoryClass($pdo);
        } catch (SeoConfigurationException $errorModeException) {
        }
        testExceptionArchitectureTestAssertSameValue('The PDO connection must use PDO::ERRMODE_EXCEPTION.', $errorModeException?->getMessage(), "{$repositoryClass} rejects PDO error mode {$errorMode}");
    }
}
$pdo->errorMode = PDO::ERRMODE_EXCEPTION;

$redirectManager = new RedirectManagerService(new RedirectQueryService(new PdoRedirectRepository($pdo)));
$pageRenderer = new SeoPageRenderService(
    new MetaGeneratorService(new SeoOverrideQueryService(new PdoSeoOverrideRepository($pdo))),
    new SchemaGeneratorService(),
);
foreach ([
    [RedirectCommandService::class, static fn() => $redirectManager->recordPermanentRedirect('page', 1, 'old', 'page', '2')],
    [RedirectCommandService::class, static fn() => $redirectManager->recordTemporaryRedirect('page', 1, 'old', 'page', '2')],
    [RedirectCommandService::class, static fn() => $redirectManager->recordGoneRedirect('page', 1, 'old')],
    [RedirectManagerService::class, static fn() => $pageRenderer->renderWithRedirectDecision(new RenderSeoPageCommand('page', '1', 1, 'Title', null), 'old')],
    [SitemapGeneratorService::class, static fn() => $pageRenderer->generateUrlSitemap([])],
    [SitemapGeneratorService::class, static fn() => $pageRenderer->generateSitemapIndex([])],
] as [$missingService, $call]) {
    $missingServiceException = null;
    try {
        $call();
    } catch (MaatifyException $exception) {
        $missingServiceException = $exception;
    }
    assertIsInstanceOfClass(SeoConfigurationException::class, $missingServiceException, "Missing {$missingService} is a configuration error");
    testExceptionArchitectureTestAssertSameValue("Missing SEO binding dependency [{$missingService}].", $missingServiceException?->getMessage(), "Missing {$missingService} message");
}

$jsonException = new JsonException('invalid UTF-8 sequence', 73);
$jsonLdBuild = JsonLdBuildException::encodingFailed($jsonException);
assertSeoMarker($jsonLdBuild, 'JSON-LD build exception');
assertIsInstanceOfClass(SystemMaatifyException::class, $jsonLdBuild, 'JSON-LD build exception uses the shared system parent');
assertTaxonomy($jsonLdBuild, ErrorCodeEnum::MAATIFY_ERROR, ErrorCategoryEnum::SYSTEM, 500, false, 'JSON-LD build exception');
testExceptionArchitectureTestAssertSameValue('JSON-LD schema encoding failed: invalid UTF-8 sequence', $jsonLdBuild->getMessage(), 'JSON-LD build exception message');
testExceptionArchitectureTestAssertSameValue(73, $jsonLdBuild->getCode(), 'JSON-LD build exception preserves the JsonException code');
testExceptionArchitectureTestAssertSameValue($jsonException, $jsonLdBuild->getPrevious(), 'JSON-LD build exception preserves the JsonException');

fwrite(STDOUT, "Exception architecture tests passed.\n");
