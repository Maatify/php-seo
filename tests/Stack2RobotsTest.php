<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use Maatify\Seo\Exception\SeoInvalidArgumentException;
use Maatify\Seo\Robots\DTO\RobotsRuleDTO;
use Maatify\Seo\Robots\DTO\RobotsTxtDTO;
use Maatify\Seo\Robots\Builder\MetaRobotsBuilder;
use Maatify\Seo\Robots\Mapper\RobotsTxtRenderer;
use Maatify\Seo\Validation\DTO\SeoCompanionValidationResultDTO;
use Maatify\Seo\Validation\DTO\SeoValidationContextDTO;
use Maatify\Seo\Validation\DTO\RobotsMetaValidationInputDTO;
use Maatify\Seo\Validation\DTO\RobotsTxtValidationInputDTO;
use Maatify\Seo\Validation\Service\GoogleRobotsMetaValidator;
use Maatify\Seo\Validation\Service\GoogleRobotsTxtValidator;
use Maatify\Seo\Validation\Service\Rfc9309RobotsValidator;

function stack2ReflectionTypeName(?ReflectionType $type): ?string
{
    return $type instanceof ReflectionNamedType ? $type->getName() : null;
}

function stack2AssertSame(string $label, mixed $expected, mixed $actual): void
{
    if ($expected !== $actual) {
        throw new RuntimeException("Assertion failed: {$label}\nExpected:\n" . var_export($expected, true) . "\nActual:\n" . var_export($actual, true));
    }
}

function stack2AssertTrue(string $label, bool $actual): void
{
    if (!$actual) {
        throw new RuntimeException("Assertion failed: {$label}");
    }
}

function stack2AssertThrows(string $label, callable $callback): void
{
    try {
        $callback();
    } catch (SeoInvalidArgumentException) {
        return;
    } catch (Throwable $exception) {
        throw new RuntimeException("Assertion failed: {$label}\nExpected SeoInvalidArgumentException, got " . get_class($exception) . '.');
    }

    throw new RuntimeException("Assertion failed: {$label}\nExpected SeoInvalidArgumentException.");
}

/** @param class-string $class */
function stack2AssertValidatorSignature(string $label, string $class, string $inputClass): void
{
    $method = new ReflectionMethod($class, 'validate');
    stack2AssertTrue($label . ' is public', $method->isPublic());
    stack2AssertSame($label . ' parameter count', 2, count($method->getParameters()));

    $parameters = $method->getParameters();
    stack2AssertSame($label . ' input parameter name', 'input', $parameters[0]->getName());
    stack2AssertSame($label . ' input parameter type', $inputClass, stack2ReflectionTypeName($parameters[0]->getType()));
    stack2AssertSame($label . ' context parameter name', 'context', $parameters[1]->getName());
    stack2AssertSame($label . ' context parameter type', 'Maatify\\Seo\\Validation\\DTO\\SeoValidationContextDTO', stack2ReflectionTypeName($parameters[1]->getType()));
    stack2AssertTrue($label . ' context default is available', $parameters[1]->isDefaultValueAvailable());
    stack2AssertSame($label . ' context default', null, $parameters[1]->getDefaultValue());
    stack2AssertSame($label . ' return type', 'Maatify\\Seo\\Validation\\DTO\\SeoCompanionValidationResultDTO', stack2ReflectionTypeName($method->getReturnType()));
}

/** @param list<array{code: string, severity: string, field: string, origin: string, profile: string, evidence_state: string|null, target: array{scope: string, entry_index: int|null, item_index: int|null, line: int|null}}> $expected */
function stack2AssertDiagnostics(string $label, SeoCompanionValidationResultDTO $result, array $expected): void
{
    $allowedCodes = [
        'robots_rfc9309_leading_wildcard_compatibility',
        'robots_rfc9309_product_token_invalid',
        'robots_rfc9309_path_pattern_invalid',
        'robots_rfc9309_control_character_invalid',
        'robots_google_document_size_exceeds_parse_limit',
        'robots_google_document_invalid_utf8',
        'robots_google_present_path_leading_slash',
        'robots_google_sitemap_url_not_fully_qualified',
        'robots_google_line_unknown',
        'robots_google_rule_before_user_agent',
        'robots_meta_indexifembedded_without_noindex',
        'robots_meta_unavailable_after_missing',
        'robots_meta_unknown_rule',
        'robots_meta_invalid_value',
        'robots_meta_conflicting_rules',
        'robots_meta_rule_unused_by_google',
        'robots_meta_unavailable_after_recognizability',
    ];

    $actual = [];
    foreach ($result->diagnostics as $diagnostic) {
        $diagnosticArray = $diagnostic->toArray();
        stack2AssertTrue($label . ' uses only an authorized code', in_array($diagnosticArray['code'], $allowedCodes, true));
        stack2AssertTrue($label . ' has a non-empty message', $diagnosticArray['message'] !== '');
        stack2AssertSame($label . ' new diagnostics have no legacy correlation', null, $diagnosticArray['related_legacy_code']);
        $actual[] = [
            'code' => $diagnosticArray['code'],
            'severity' => $diagnosticArray['severity'],
            'field' => $diagnosticArray['field'],
            'origin' => $diagnosticArray['origin'],
            'profile' => $diagnosticArray['profile'],
            'evidence_state' => $diagnosticArray['evidence_state'],
            'target' => $diagnosticArray['target'],
        ];
    }

    stack2AssertSame($label . ' exact diagnostic contracts', $expected, $actual);
    stack2AssertSame($label . ' has no legacy result', null, $result->legacy);
}

stack2AssertValidatorSignature('RFC validator signature', Rfc9309RobotsValidator::class, RobotsTxtValidationInputDTO::class);
stack2AssertValidatorSignature('Google robots.txt validator signature', GoogleRobotsTxtValidator::class, RobotsTxtValidationInputDTO::class);
stack2AssertValidatorSignature('Google robots meta validator signature', GoogleRobotsMetaValidator::class, RobotsMetaValidationInputDTO::class);

$rfcValidator = new Rfc9309RobotsValidator();
$rfcResult = $rfcValidator->validate(new RobotsTxtValidationInputDTO(
    "# raw comment\n"
    . "User-agent: *\n"
    . "Allow:\n"
    . "Disallow:\n"
    . "Allow: /literal%23hash#comment\n"
    . "Disallow: */private\n"
    . "Disallow: no-slash\n"
    . "User-agent: Googlebot-2\n"
    . "Disallow: /valid\n",
));
stack2AssertDiagnostics('RFC path/product diagnostics', $rfcResult, [
    [
        'code' => 'robots_rfc9309_leading_wildcard_compatibility',
        'severity' => 'warning',
        'field' => 'path',
        'origin' => 'protocol',
        'profile' => 'rfc9309',
        'evidence_state' => null,
        'target' => ['scope' => 'robots_rule', 'entry_index' => null, 'item_index' => null, 'line' => 6],
    ],
    [
        'code' => 'robots_rfc9309_path_pattern_invalid',
        'severity' => 'error',
        'field' => 'path',
        'origin' => 'protocol',
        'profile' => 'rfc9309',
        'evidence_state' => null,
        'target' => ['scope' => 'robots_rule', 'entry_index' => null, 'item_index' => null, 'line' => 7],
    ],
    [
        'code' => 'robots_rfc9309_product_token_invalid',
        'severity' => 'error',
        'field' => 'user_agent',
        'origin' => 'protocol',
        'profile' => 'rfc9309',
        'evidence_state' => null,
        'target' => ['scope' => 'robots_rule', 'entry_index' => null, 'item_index' => null, 'line' => 8],
    ],
]);

$validRfcResult = $rfcValidator->validate(new RobotsTxtValidationInputDTO("User-agent: *\r\nAllow: /\r\nDisallow:\n"));
stack2AssertDiagnostics('RFC valid empty/root/line-ending cases', $validRfcResult, []);

$controlRfcResult = $rfcValidator->validate(new RobotsTxtValidationInputDTO("User-agent: bot\x01\r\nDisallow: /private\x02\r\n# comment\x03\nAllow: /ok\n"));
stack2AssertDiagnostics('RFC control-character diagnostics', $controlRfcResult, [
    [
        'code' => 'robots_rfc9309_control_character_invalid',
        'severity' => 'error',
        'field' => 'user_agent',
        'origin' => 'protocol',
        'profile' => 'rfc9309',
        'evidence_state' => null,
        'target' => ['scope' => 'robots_rule', 'entry_index' => null, 'item_index' => null, 'line' => 1],
    ],
    [
        'code' => 'robots_rfc9309_control_character_invalid',
        'severity' => 'error',
        'field' => 'path',
        'origin' => 'protocol',
        'profile' => 'rfc9309',
        'evidence_state' => null,
        'target' => ['scope' => 'robots_rule', 'entry_index' => null, 'item_index' => null, 'line' => 2],
    ],
]);

$syntacticWhitespaceRfcResult = $rfcValidator->validate(new RobotsTxtValidationInputDTO(
    "User-agent:\tBot\t\n"
    . "Allow:\t/path\n"
    . "Disallow:\t\n"
    . "Allow: /path\t# comment\n",
));
stack2AssertDiagnostics('RFC SP/HTAB syntactic whitespace', $syntacticWhitespaceRfcResult, []);

$internalTabRfcResult = $rfcValidator->validate(new RobotsTxtValidationInputDTO(
    "User-agent: ta\tb\n"
    . "Disallow: /pa\tth\n",
));
stack2AssertDiagnostics('RFC internal HTAB control diagnostics', $internalTabRfcResult, [
    [
        'code' => 'robots_rfc9309_control_character_invalid',
        'severity' => 'error',
        'field' => 'user_agent',
        'origin' => 'protocol',
        'profile' => 'rfc9309',
        'evidence_state' => null,
        'target' => ['scope' => 'robots_rule', 'entry_index' => null, 'item_index' => null, 'line' => 1],
    ],
    [
        'code' => 'robots_rfc9309_control_character_invalid',
        'severity' => 'error',
        'field' => 'path',
        'origin' => 'protocol',
        'profile' => 'rfc9309',
        'evidence_state' => null,
        'target' => ['scope' => 'robots_rule', 'entry_index' => null, 'item_index' => null, 'line' => 2],
    ],
]);

$googleValidator = new GoogleRobotsTxtValidator();
$googleSyntacticWhitespace = $googleValidator->validate(new RobotsTxtValidationInputDTO(
    "User-agent:\tBot\t\n"
    . "Allow:\t/path\n"
    . "Disallow:\t\n",
));
stack2AssertDiagnostics('Google ignores RFC syntactic HTAB around values', $googleSyntacticWhitespace, []);

$googleBoundary = $googleValidator->validate(new RobotsTxtValidationInputDTO('#' . str_repeat('a', 511999)));
stack2AssertDiagnostics('Google 512000-byte boundary', $googleBoundary, []);
$googleOverBoundary = $googleValidator->validate(new RobotsTxtValidationInputDTO('#' . str_repeat('a', 512000)));
stack2AssertDiagnostics('Google over-boundary diagnostic', $googleOverBoundary, [
    [
        'code' => 'robots_google_document_size_exceeds_parse_limit',
        'severity' => 'warning',
        'field' => 'document',
        'origin' => 'provider',
        'profile' => 'google',
        'evidence_state' => null,
        'target' => ['scope' => 'robots_document', 'entry_index' => null, 'item_index' => null, 'line' => null],
    ],
]);
$googleInvalidUtf8 = $googleValidator->validate(new RobotsTxtValidationInputDTO("User-agent: *\n#\xC3\x28"));
stack2AssertDiagnostics('Google invalid UTF-8 diagnostic', $googleInvalidUtf8, [
    [
        'code' => 'robots_google_document_invalid_utf8',
        'severity' => 'warning',
        'field' => 'document',
        'origin' => 'provider',
        'profile' => 'google',
        'evidence_state' => null,
        'target' => ['scope' => 'robots_document', 'entry_index' => null, 'item_index' => null, 'line' => null],
    ],
]);
$googleOverBoundaryInvalidUtf8 = $googleValidator->validate(new RobotsTxtValidationInputDTO('#' . str_repeat('a', 512000) . "\xC3\x28"));
stack2AssertDiagnostics('Google size and UTF-8 diagnostics coexist', $googleOverBoundaryInvalidUtf8, [
    [
        'code' => 'robots_google_document_size_exceeds_parse_limit',
        'severity' => 'warning',
        'field' => 'document',
        'origin' => 'provider',
        'profile' => 'google',
        'evidence_state' => null,
        'target' => ['scope' => 'robots_document', 'entry_index' => null, 'item_index' => null, 'line' => null],
    ],
    [
        'code' => 'robots_google_document_invalid_utf8',
        'severity' => 'warning',
        'field' => 'document',
        'origin' => 'provider',
        'profile' => 'google',
        'evidence_state' => null,
        'target' => ['scope' => 'robots_document', 'entry_index' => null, 'item_index' => null, 'line' => null],
    ],
]);

$googleRulesAndSitemaps = $googleValidator->validate(new RobotsTxtValidationInputDTO(
    "User-agent: *\n"
    . "Allow: /ok\n"
    . "Disallow: no-slash\n"
    . "Sitemap: https://example.com/sitemap.xml\n"
    . "Sitemap: https://مثال.اختبار/مسار?q=بحث\n"
    . "Sitemap: https://other.example/sitemap.xml?x=1\n"
    . "Sitemap: relative.xml\n"
    . "Sitemap: https://example.com/path#fragment\n"
    . "Sitemap: data:text/plain,robots\n"
    . "Sitemap:   \n"
    . "Sitemap: https://example.com/a b\n",
));
stack2AssertDiagnostics('Google path and Sitemap contracts', $googleRulesAndSitemaps, [
    [
        'code' => 'robots_google_present_path_leading_slash',
        'severity' => 'warning',
        'field' => 'path',
        'origin' => 'provider',
        'profile' => 'google',
        'evidence_state' => null,
        'target' => ['scope' => 'robots_rule', 'entry_index' => null, 'item_index' => null, 'line' => 3],
    ],
    [
        'code' => 'robots_google_sitemap_url_not_fully_qualified',
        'severity' => 'warning',
        'field' => 'sitemap',
        'origin' => 'provider',
        'profile' => 'google',
        'evidence_state' => null,
        'target' => ['scope' => 'robots_rule', 'entry_index' => null, 'item_index' => null, 'line' => 7],
    ],
    [
        'code' => 'robots_google_sitemap_url_not_fully_qualified',
        'severity' => 'warning',
        'field' => 'sitemap',
        'origin' => 'provider',
        'profile' => 'google',
        'evidence_state' => null,
        'target' => ['scope' => 'robots_rule', 'entry_index' => null, 'item_index' => null, 'line' => 9],
    ],
    [
        'code' => 'robots_google_sitemap_url_not_fully_qualified',
        'severity' => 'warning',
        'field' => 'sitemap',
        'origin' => 'provider',
        'profile' => 'google',
        'evidence_state' => null,
        'target' => ['scope' => 'robots_rule', 'entry_index' => null, 'item_index' => null, 'line' => 10],
    ],
    [
        'code' => 'robots_google_sitemap_url_not_fully_qualified',
        'severity' => 'warning',
        'field' => 'sitemap',
        'origin' => 'provider',
        'profile' => 'google',
        'evidence_state' => null,
        'target' => ['scope' => 'robots_rule', 'entry_index' => null, 'item_index' => null, 'line' => 11],
    ],
]);

$googleLineCodes = static fn(string $content): array => array_map(
    static fn(array $diagnostic): string => $diagnostic['target']['line'] . ' ' . $diagnostic['code'],
    array_map(static fn($diagnostic): array => $diagnostic->toArray(), $googleValidator->validate(new RobotsTxtValidationInputDTO($content))->diagnostics),
);
stack2AssertSame('Google accepts comments and tabs around a Sitemap URL', [], $googleLineCodes("Sitemap: https://example.com/s.xml # main\nSitemap:\thttps://example.com/s.xml\t\n\tSitemap: https://example.com/s.xml\n"));
stack2AssertSame('Google accepts a byte order mark', [], $googleLineCodes("\xEF\xBB\xBFUser-agent: *\nDisallow: /a\nCrawl-delay: 2\n \t\n# note: text\n"));
stack2AssertSame('Google reports unknown lines', ['2 robots_google_line_unknown', '3 robots_google_line_unknown', '4 robots_google_line_unknown'], $googleLineCodes("User-agent: *\nDissalow: /a\n<html>\nDisallow /b # no colon\n"));
stack2AssertSame('Google reports rules before the first user-agent', ['1 robots_google_rule_before_user_agent', '2 robots_google_rule_before_user_agent'], $googleLineCodes("Disallow: /a\nAllow: /b\nUser-agent: *\nDisallow: /c\n"));
foreach ([
    'robots_google_diagnostics_limit_reached' => [$googleValidator, "x\n"],
    'robots_rfc9309_diagnostics_limit_reached' => [$rfcValidator, "Allow: x\n"],
] as $limitCode => [$limitedValidator, $wrongLine]) {
    $many = $limitedValidator->validate(new RobotsTxtValidationInputDTO("User-agent: *\n" . str_repeat($wrongLine, 5000)))->diagnostics;
    stack2AssertSame("{$limitCode} ends a long list", [1001, $limitCode, 'info', 'robots_document'], [count($many), $many[1000]->code, $many[1000]->severity, $many[1000]->target->scope]);
    stack2AssertSame("{$limitCode} names the first unchecked line", true, str_contains($many[1000]->message, 'Line 1002 and'));
    $all = $limitedValidator->validate(new RobotsTxtValidationInputDTO("User-agent: *\n" . str_repeat($wrongLine, 1000)))->diagnostics;
    stack2AssertSame("{$limitCode} is absent when every line was checked", [1000, false], [count($all), in_array($limitCode, array_column($all, 'code'), true)]);
}
stack2AssertSame('RFC 9309 checks a first line after a byte order mark', 1, count($rfcValidator->validate(new RobotsTxtValidationInputDTO("\xEF\xBB\xBFUser-agent: bot/2\n"))->diagnostics));

$googleLocalhostSitemap = $googleValidator->validate(new RobotsTxtValidationInputDTO(
    "Sitemap: https://localhost/sitemap.xml\n",
));
stack2AssertDiagnostics('Google localhost Sitemap is lexical-only', $googleLocalhostSitemap, []);

$googleSitemapMatrix = $googleValidator->validate(new RobotsTxtValidationInputDTO(
    "Sitemap: https://example.com/sitemap.xml\n"
    . "Sitemap: https://example.com/خرائط/sitemap.xml\n"
    . "Sitemap: https://other.example.com/sitemap.xml\n"
    . "Sitemap: https://example.com:8443/sitemap.xml\n"
    . "Sitemap: https://example.com/sitemap.xml?v=2\n"
    . "Sitemap: /sitemap.xml\n"
    . "Sitemap: example.com/sitemap.xml\n"
    . "Sitemap: https:///sitemap.xml\n"
    . "Sitemap: https://\n"
    . "Sitemap: https://example.com/%ZZ\n"
    . "Sitemap: https://example.com/a b.xml\n"
    . "Sitemap: https://example.com/sitemap.xml#fragment\n"
    . "Sitemap: https://example.com:abc/sitemap.xml\n"
    . "Sitemap: https://example.com:65536/sitemap.xml\n"
    . "Sitemap:\n",
));
stack2AssertDiagnostics('Google Sitemap absolute-authority matrix', $googleSitemapMatrix, [
    [
        'code' => 'robots_google_sitemap_url_not_fully_qualified',
        'severity' => 'warning',
        'field' => 'sitemap',
        'origin' => 'provider',
        'profile' => 'google',
        'evidence_state' => null,
        'target' => ['scope' => 'robots_rule', 'entry_index' => null, 'item_index' => null, 'line' => 6],
    ],
    [
        'code' => 'robots_google_sitemap_url_not_fully_qualified',
        'severity' => 'warning',
        'field' => 'sitemap',
        'origin' => 'provider',
        'profile' => 'google',
        'evidence_state' => null,
        'target' => ['scope' => 'robots_rule', 'entry_index' => null, 'item_index' => null, 'line' => 7],
    ],
    [
        'code' => 'robots_google_sitemap_url_not_fully_qualified',
        'severity' => 'warning',
        'field' => 'sitemap',
        'origin' => 'provider',
        'profile' => 'google',
        'evidence_state' => null,
        'target' => ['scope' => 'robots_rule', 'entry_index' => null, 'item_index' => null, 'line' => 8],
    ],
    [
        'code' => 'robots_google_sitemap_url_not_fully_qualified',
        'severity' => 'warning',
        'field' => 'sitemap',
        'origin' => 'provider',
        'profile' => 'google',
        'evidence_state' => null,
        'target' => ['scope' => 'robots_rule', 'entry_index' => null, 'item_index' => null, 'line' => 9],
    ],
    [
        'code' => 'robots_google_sitemap_url_not_fully_qualified',
        'severity' => 'warning',
        'field' => 'sitemap',
        'origin' => 'provider',
        'profile' => 'google',
        'evidence_state' => null,
        'target' => ['scope' => 'robots_rule', 'entry_index' => null, 'item_index' => null, 'line' => 10],
    ],
    [
        'code' => 'robots_google_sitemap_url_not_fully_qualified',
        'severity' => 'warning',
        'field' => 'sitemap',
        'origin' => 'provider',
        'profile' => 'google',
        'evidence_state' => null,
        'target' => ['scope' => 'robots_rule', 'entry_index' => null, 'item_index' => null, 'line' => 11],
    ],
    [
        'code' => 'robots_google_sitemap_url_not_fully_qualified',
        'severity' => 'warning',
        'field' => 'sitemap',
        'origin' => 'provider',
        'profile' => 'google',
        'evidence_state' => null,
        'target' => ['scope' => 'robots_rule', 'entry_index' => null, 'item_index' => null, 'line' => 13],
    ],
    [
        'code' => 'robots_google_sitemap_url_not_fully_qualified',
        'severity' => 'warning',
        'field' => 'sitemap',
        'origin' => 'provider',
        'profile' => 'google',
        'evidence_state' => null,
        'target' => ['scope' => 'robots_rule', 'entry_index' => null, 'item_index' => null, 'line' => 14],
    ],
    [
        'code' => 'robots_google_sitemap_url_not_fully_qualified',
        'severity' => 'warning',
        'field' => 'sitemap',
        'origin' => 'provider',
        'profile' => 'google',
        'evidence_state' => null,
        'target' => ['scope' => 'robots_rule', 'entry_index' => null, 'item_index' => null, 'line' => 15],
    ],
]);

$metaValidator = new GoogleRobotsMetaValidator();
$indexIfEmbedded = $metaValidator->validate(new RobotsMetaValidationInputDTO(['indexifembedded']));
stack2AssertDiagnostics('indexifembedded provider diagnostic', $indexIfEmbedded, [
    [
        'code' => 'robots_meta_indexifembedded_without_noindex',
        'severity' => 'warning',
        'field' => 'meta',
        'origin' => 'provider',
        'profile' => 'google',
        'evidence_state' => null,
        'target' => ['scope' => 'robots_meta', 'entry_index' => null, 'item_index' => null, 'line' => null],
    ],
]);
stack2AssertDiagnostics('indexifembedded with noindex', $metaValidator->validate(new RobotsMetaValidationInputDTO(['noindex', 'indexifembedded'])), []);
stack2AssertDiagnostics('indexifembedded with none', $metaValidator->validate(new RobotsMetaValidationInputDTO(['none', 'indexifembedded'])), []);
foreach ([
    [['index', 'follow', 'max-snippet:-1', 'max-image-preview:large', 'max-video-preview: 0', 'notranslate', 'noimageindex', ''], []],
    [['ALL', 'Max-Image-Preview:Standard'], []],
    [['noindex', 'nofollow', 'none'], []],
    [['nosnippet', 'max-snippet:0'], []],
    [['max-snippet:50', 'max-snippet:50'], []],
    [['nosnippet', 'max-snippet:50'], ['robots_meta_conflicting_rules']],
    [['max-snippet:10', 'max-snippet:50'], ['robots_meta_conflicting_rules']],
    [['max-snippet:50', 'max-snippet:050'], []],
    [['max-video-preview:0', 'max-video-preview:00'], []],
    [['nosnippet', 'max-snippet:00'], []],
    [['nosnippet', 'max-video-preview:30'], ['robots_meta_conflicting_rules']],
    [['nosnippet', 'max-video-preview:-1'], ['robots_meta_conflicting_rules']],
    [['nosnippet', 'max-snippet:0', 'max-video-preview:0', 'max-image-preview:large'], []],
    [['max-snippet:0', 'max-video-preview:30'], []],
    [['max-snippet:5', 'max-snippet:050'], ['robots_meta_conflicting_rules']],
    [['max-image-preview:none', 'max-image-preview:large'], ['robots_meta_conflicting_rules']],
    [['foo'], ['robots_meta_unknown_rule']],
    [['noindex:x'], ['robots_meta_unknown_rule']],
    [['max-snippet:abc'], ['robots_meta_invalid_value']],
    [['max-snippet:-2'], ['robots_meta_invalid_value']],
    [['max-video-preview'], ['robots_meta_invalid_value']],
    [['max-image-preview:huge'], ['robots_meta_invalid_value']],
    [['unavailable_after'], ['robots_meta_unavailable_after_missing']],
    [['unavailable_after: 2030-01-01, noindex'], ['robots_meta_rule_inside_unavailable_after', 'robots_meta_unavailable_after_recognizability']],
    [['unavailable_after: 2030-01-01, unavailable_after: 2031-01-01'], ['robots_meta_rule_inside_unavailable_after', 'robots_meta_unavailable_after_recognizability']],
    [['unavailable_after: Wed, 03 Dec 2025 13:09:53 GMT , MAX-SNIPPET: 5'], ['robots_meta_rule_inside_unavailable_after', 'robots_meta_unavailable_after_recognizability']],
    [['unavailable_after: Wed, 03 Dec 2025 13:09:53 GMT'], ['robots_meta_unavailable_after_recognizability']],
    [['index', 'noindex'], ['robots_meta_conflicting_rules']],
    [['follow', 'nofollow'], ['robots_meta_conflicting_rules']],
    [['index', 'none'], ['robots_meta_conflicting_rules']],
    [['all', 'none'], ['robots_meta_conflicting_rules']],
    [['noarchive', 'nocache'], ['robots_meta_rule_unused_by_google', 'robots_meta_rule_unused_by_google']],
] as [$metaRules, $metaCodes]) {
    stack2AssertSame('Google robots meta codes for ' . implode(', ', $metaRules), $metaCodes, array_map(
        static fn($diagnostic): string => $diagnostic->code,
        $metaValidator->validate(new RobotsMetaValidationInputDTO($metaRules))->diagnostics,
    ));
}
$pageUrl = 'https://example.com/shoes?color=red';
$otherUrl = 'https://example.com/shoes';
foreach ([
    'noindex and another canonical' => [['noindex'], $otherUrl, $pageUrl, 1],
    'none and another canonical' => [['none'], $otherUrl, $pageUrl, 1],
    'index and another canonical' => [['index'], $otherUrl, $pageUrl, 0],
    'noindex and its own canonical' => [['noindex'], " {$pageUrl} ", $pageUrl, 0],
    'noindex and its own canonical in another spelling' => [['noindex'], 'HTTPS://EXAMPLE.com:443/a/../%73hoes?color=red', $pageUrl, 0],
    'noindex and its own encoded Arabic canonical' => [['noindex'], 'https://example.com/%D9%85%D9%82%D8%A7%D9%84', 'https://example.com/مقال', 0],
    'noindex and its own canonical without a path' => [['noindex'], 'https://example.com', 'https://example.com/', 0],
    'noindex and a canonical with another scheme' => [['noindex'], 'http://example.com/shoes?color=red', $pageUrl, 1],
    'noindex and a canonical with a trailing slash' => [['noindex'], 'https://example.com/shoes/', $otherUrl, 1],
    'noindex and a canonical on another site' => [['noindex'], 'https://other.example/shoes', $pageUrl, 0],
    'noindex and a canonical with an uppercase host' => [['noindex'], 'https://EXAMPLE.com/shoes', $pageUrl, 1],
    'noindex and a canonical on another Arabic host' => [['noindex'], 'https://مور.com/shoes', 'https://نور.com/shoes', 0],
    'noindex and another canonical on the same Arabic host' => [['noindex'], 'https://نور.com/shoes', 'https://نور.com/hats', 1],
    'noindex and a canonical with user data and a port' => [['noindex'], 'https://user:pass@example.com:8443/shoes', $pageUrl, 1],
    'noindex and a canonical on another IPv6 host' => [['noindex'], 'https://[::1]/shoes', 'https://[::2]/shoes', 0],
    'noindex and a relative canonical' => [['noindex'], '/shoes', $pageUrl, 0],
    'noindex without a page URL' => [['noindex'], $otherUrl, null, 0],
    'noindex without a canonical' => [['noindex'], null, $pageUrl, 0],
] as $label => [$metaRules, $canonicalUrl, $metaPageUrl, $expectedCount]) {
    stack2AssertSame($label, array_fill(0, $expectedCount, ['robots_meta_noindex_with_other_canonical', 'warning']), array_map(
        static fn($diagnostic): array => [$diagnostic->code, $diagnostic->severity],
        $metaValidator->validate(new RobotsMetaValidationInputDTO($metaRules, $canonicalUrl, $metaPageUrl))->diagnostics,
    ));
}
stack2AssertDiagnostics('unavailable_after missing diagnostic', $metaValidator->validate(new RobotsMetaValidationInputDTO(['unavailable_after:   '])), [
    [
        'code' => 'robots_meta_unavailable_after_missing',
        'severity' => 'warning',
        'field' => 'meta',
        'origin' => 'provider',
        'profile' => 'google',
        'evidence_state' => null,
        'target' => ['scope' => 'robots_meta', 'entry_index' => null, 'item_index' => null, 'line' => null],
    ],
]);

foreach (['recognized' => 'info', 'unrecognized' => 'warning', 'unknown' => 'info'] as $state => $severity) {
    $result = $metaValidator->validate(
        new RobotsMetaValidationInputDTO(['unavailable_after:2026-01-01']),
        new SeoValidationContextDTO(['robots_meta.unavailable_after_recognizability' => $state]),
    );
    stack2AssertDiagnostics("unavailable_after {$state} evidence", $result, [
        [
            'code' => 'robots_meta_unavailable_after_recognizability',
            'severity' => $severity,
            'field' => 'meta',
            'origin' => 'provider',
            'profile' => 'google',
            'evidence_state' => $state,
            'target' => ['scope' => 'robots_meta', 'entry_index' => null, 'item_index' => null, 'line' => null],
        ],
    ]);
}

$builder = (new MetaRobotsBuilder())
    ->maxSnippet(-1)
    ->maxVideoPreview(-1)
    ->indexifembedded()
    ->noArchive()
    ->unavailableAfter('as-provided');
stack2AssertSame('builder keeps valid Google -1 helpers and indexifembedded', 'max-snippet:-1, max-video-preview:-1, indexifembedded, noarchive, unavailable_after:as-provided', $builder->build());
stack2AssertThrows('max-snippet below -1 remains invalid', static fn() => (new MetaRobotsBuilder())->maxSnippet(-2));
stack2AssertThrows('max-video-preview below -1 remains invalid', static fn() => (new MetaRobotsBuilder())->maxVideoPreview(-2));

stack2AssertThrows('strict user-agent control injection', static fn() => new RobotsRuleDTO("bot\nInjected"));
stack2AssertThrows('strict additional user-agent control injection', static fn() => new RobotsRuleDTO('*', additionalUserAgents: ["bot\nInjected"]));
stack2AssertThrows('empty additional user-agent', static fn() => new RobotsRuleDTO('*', additionalUserAgents: ['Bingbot', ' ']));
stack2AssertThrows('strict Allow control injection', static fn() => new RobotsRuleDTO('*', allow: ["/safe\r\nInjected"]));
stack2AssertThrows('strict Disallow control injection', static fn() => new RobotsRuleDTO('*', disallow: ["/safe\x01"]));
stack2AssertThrows('strict rule comment control injection', static fn() => new RobotsRuleDTO('*', comments: ["comment\x7F"]));
stack2AssertThrows('strict top-level comment control injection', static fn() => new RobotsTxtDTO(comments: ["comment\nInjected"]));
stack2AssertThrows('strict Sitemap control injection', static fn() => new RobotsTxtDTO(sitemaps: ["https://example.com/sitemap.xml\nInjected"]));
stack2AssertTrue('strict leading wildcard compatibility remains accepted', (new RobotsRuleDTO('*', disallow: ['*/private']))->disallow === ['*/private']);
stack2AssertThrows('strict empty Allow behavior remains rejected', static fn() => new RobotsRuleDTO('*', allow: ['']));
stack2AssertThrows('strict blank Disallow behavior remains rejected', static fn() => new RobotsRuleDTO('*', disallow: [' ']));
stack2AssertTrue('strict generation accepts a Unicode Sitemap URL', (new RobotsTxtDTO(sitemaps: ['https://مثال.com/sitemap.xml']))->sitemaps === ['https://مثال.com/sitemap.xml']);

$strictRenderer = new RobotsTxtRenderer();
$strictRobots = new RobotsTxtDTO(
    rules: [new RobotsRuleDTO('*', allow: ['/'], disallow: ['/private'], crawlDelay: 10, comments: ['Rule comment'])],
    sitemaps: ['https://example.com/sitemap.xml'],
    comments: ['Top comment'],
);
stack2AssertSame(
    'strict renderer output/order remains unchanged',
    "# Top comment\n\n# Rule comment\nUser-agent: *\nCrawl-delay: 10\nAllow: /\nDisallow: /private\n\nSitemap: https://example.com/sitemap.xml\n",
    $strictRenderer->render($strictRobots),
);

fwrite(STDOUT, "Stack 2 Robots tests passed.\n");
