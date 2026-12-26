<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use Maatify\Seo\JsonLd\DTO\GenericSchemaDTO;
use Maatify\Seo\JsonLd\DTO\JsonLdSchemaDTO;
use Maatify\Seo\JsonLd\Service\SchemaGeneratorService;
use Maatify\Seo\Validation\DTO\SeoValidationResultDTO;
use Maatify\Seo\Validation\Service\SeoMetaValidator;

function assertSameValue13P(string $label, mixed $expected, mixed $actual): void
{
    if ($expected !== $actual) {
        fwrite(STDERR, "Assertion failed: {$label}\nExpected:\n" . var_export($expected, true) . "\nActual:\n" . var_export($actual, true) . "\n");
        exit(1);
    }
}

function assertTrueValue13P(string $label, bool $actual): void
{
    if (!$actual) {
        fwrite(STDERR, "Assertion failed: {$label}\n");
        exit(1);
    }
}

function assertFalseValue13P(string $label, bool $actual): void
{
    if ($actual) {
        fwrite(STDERR, "Assertion failed: {$label}\n");
        exit(1);
    }
}

function assertIssue13P(string $label, SeoValidationResultDTO $result, string $code, ?string $field = null): void
{
    foreach ($result->issues as $issue) {
        if ($issue->code === $code && ($field === null || $issue->field === $field)) {
            return;
        }
    }

    fwrite(STDERR, "Assertion failed: {$label}\nMissing issue [{$code}] at [{$field}].\nActual:\n" . var_export($result->toArray(), true) . "\n");
    exit(1);
}

function assertNoStructuralIssues13P(string $label, SeoValidationResultDTO $result): void
{
    assertSameValue13P($label . ' has no issues', [], $result->issues);
}

/** @return array<string, mixed> */
function validMeta13P(mixed $jsonLd): array
{
    return [
        'title' => 'A valid structured data title',
        'description' => 'This description is long enough for the structural validation regression tests.',
        'jsonLd' => $jsonLd,
    ];
}

$root = [
    '@context' => 'https://schema.org',
    '@type' => 'Article',
    'headline' => 'A structurally valid root node',
];
assertNoStructuralIssues13P('associative root node', SeoMetaValidator::validate(validMeta13P($root)));

$rootWithoutType = SeoMetaValidator::validate(validMeta13P([
    '@context' => 'https://schema.org',
    'headline' => 'Missing type',
]));
assertFalseValue13P('root without type is invalid', $rootWithoutType->isValid);
assertIssue13P('root without type reports missing type', $rootWithoutType, 'json_ld_missing_type', 'jsonLd.@type');

$malformedTypes = [
    '',
    42,
    [],
    [''],
    ['Product', ''],
    ['Product', 42],
    ['Product' => true],
];
foreach ($malformedTypes as $index => $type) {
    $result = SeoMetaValidator::validate(validMeta13P(['@type' => $type]));
    assertFalseValue13P('malformed type ' . $index . ' is invalid', $result->isValid);
    assertIssue13P('malformed type ' . $index . ' reports invalid type', $result, 'json_ld_invalid_type', 'jsonLd.@type');
}

$validTypeList = SeoMetaValidator::validate(validMeta13P([
    '@type' => ['Product', 'https://schema.org/Offer', 'http://schema.org/Thing', 'CustomType'],
]));
assertNoStructuralIssues13P('valid type list and Schema.org aliases', $validTypeList);

$outOfScope = SeoMetaValidator::validate(validMeta13P([
    '@type' => 'Article',
    'headline' => 'Out of scope types remain structurally valid',
]));
assertNoStructuralIssues13P('out-of-scope type has no scope-only issue', $outOfScope);

$nodeList = SeoMetaValidator::validate(validMeta13P([
    [
        '@type' => 'Product',
        'name' => 'First node',
    ],
    [
        '@type' => 'http://schema.org/Article',
        'headline' => 'Second node',
    ],
]));
assertNoStructuralIssues13P('numeric list of nodes', $nodeList);

$nestedTopLevelList = SeoMetaValidator::validate(validMeta13P([
    [
        [
            '@type' => 'Product',
        ],
    ],
]));
assertFalseValue13P('non-empty nested top-level list is invalid', $nestedTopLevelList->isValid);
assertIssue13P('nested top-level list keeps deterministic field path', $nestedTopLevelList, 'json_ld_invalid_node', 'jsonLd.0');

$idReferenceWithoutType = SeoMetaValidator::validate(validMeta13P([
    '@id' => 'https://example.com/products/1',
]));
assertFalseValue13P('@id node reference without type is invalid', $idReferenceWithoutType->isValid);
assertIssue13P('@id node reference requires type', $idReferenceWithoutType, 'json_ld_missing_type', 'jsonLd.@type');

assertNoStructuralIssues13P('nested references and value objects need no type', SeoMetaValidator::validate(validMeta13P([
    '@context' => 'https://schema.org',
    '@type' => 'Product',
    'name' => ['@value' => 'Coat', '@language' => 'en'],
    'description' => [['@value' => 'Warm', '@language' => 'en'], ['@value' => 'دافئ', '@language' => 'ar', '@direction' => 'rtl']],
    'isVariantOf' => ['@id' => '#coat_parent'],
    'offers' => [
        '@type' => 'Offer',
        'price' => ['@value' => '39.99', '@type' => 'http://www.w3.org/2001/XMLSchema#decimal'],
        'hasMerchantReturnPolicy' => ['@id' => '#return_policy'],
        'shippingDetails' => [['@id' => '#shipping_a'], ['@id' => '#shipping_b']],
    ],
])));
foreach ([['@id' => ''], ['@id' => 42], ['@id' => '#x', 'name' => 'Not a pure reference'], ['@value' => 'x', 'name' => 'Not a value object']] as $index => $value) {
    assertIssue13P('nested object ' . $index . ' still requires type', SeoMetaValidator::validate(validMeta13P([
        '@type' => 'Product',
        'isRelatedTo' => $value,
    ])), 'json_ld_missing_type', 'jsonLd.isRelatedTo.@type');
}
assertIssue13P('reference in a top-level list still requires type', SeoMetaValidator::validate(validMeta13P([['@id' => '#x']])), 'json_ld_missing_type', 'jsonLd.0.@type');

$nestedList = SeoMetaValidator::validate(validMeta13P([
    '@type' => 'Product',
    'offers' => [
        [
            '@type' => 'Offer',
            'price' => 'not semantically validated in WU1',
        ],
        [
            '@type' => ['https://schema.org/Offer', 'CustomOfferType'],
        ],
    ],
]));
assertNoStructuralIssues13P('nested nodes and numeric lists are traversed structurally', $nestedList);

$nestedMissingType = SeoMetaValidator::validate(validMeta13P([
    '@type' => 'Product',
    'offers' => [
        '@type' => 'Offer',
        'seller' => [
            'name' => 'Missing nested type',
        ],
    ],
]));
assertFalseValue13P('nested node without type is invalid', $nestedMissingType->isValid);
assertIssue13P('nested node keeps deterministic field path', $nestedMissingType, 'json_ld_missing_type', 'jsonLd.offers.seller.@type');

$generator = new SchemaGeneratorService();
$generatedGraph = $generator->generateGraph([
    new GenericSchemaDTO('Product', ['name' => 'Generated product']),
    new GenericSchemaDTO('Article', ['headline' => 'Generated article']),
])->jsonSerialize();
$generatedNodes = $generatedGraph['@graph'] ?? null;
assertSameValue13P('generated graph wrapper context', 'https://schema.org', $generatedGraph['@context']);
assertTrueValue13P('generated graph has no wrapper type requirement', !array_key_exists('@type', $generatedGraph));
assertTrueValue13P('generated graph is a non-empty list', is_array($generatedNodes) && $generatedNodes !== [] && array_is_list($generatedNodes));
if (!is_array($generatedNodes) || !isset($generatedNodes[0]) || !is_array($generatedNodes[0])) {
    throw new RuntimeException('Generated graph must contain an array node at index 0.');
}
assertSameValue13P('generated graph preserves node order', ['Product', 'Article'], array_column($generatedNodes, '@type'));
assertFalseValue13P('generated graph nodes omit nested contexts', array_key_exists('@context', $generatedNodes[0]));
assertNoStructuralIssues13P('SchemaGeneratorService graph output is valid', SeoMetaValidator::validate(validMeta13P($generatedGraph)));

$customContext = ['https://schema.org', ['ex' => 'https://example.com/ns#']];
$mixedContexts = $generator->generateGraph([
    new JsonLdSchemaDTO(['@context' => $customContext, '@type' => 'Product', 'ex:grade' => 'A']),
    new JsonLdSchemaDTO(['@context' => 'http://schema.org/', '@type' => 'Article']),
    new JsonLdSchemaDTO(['@type' => 'Person']),
])->jsonSerialize();
assertSameValue13P('graph keeps a custom node context and drops the plain Schema.org one', [
    '@context' => 'https://schema.org',
    '@graph' => [
        ['@context' => $customContext, '@type' => 'Product', 'ex:grade' => 'A'],
        ['@type' => 'Article'],
        ['@type' => 'Person'],
    ],
], $mixedContexts);
assertNoStructuralIssues13P('graph with a custom node context is valid', SeoMetaValidator::validate(validMeta13P($mixedContexts)));

$graphInput = [
    '@context' => 'https://schema.org',
    '@graph' => [
        [
            '@type' => 'Product',
            'offers' => [
                '@type' => 'Offer',
                'seller' => [
                    '@type' => 'Organization',
                    'name' => 'A seller',
                ],
            ],
        ],
    ],
];
$graphBeforeValidation = $graphInput;
$graphResult = SeoMetaValidator::validate(validMeta13P($graphInput));
assertNoStructuralIssues13P('graph wrapper and nested nodes are recursively valid', $graphResult);
assertSameValue13P('graph validation is read-only', $graphBeforeValidation, $graphInput);

$graphNestedMissingType = SeoMetaValidator::validate(validMeta13P([
    '@context' => ['@vocab' => 'https://schema.org/'],
    '@graph' => [
        [
            '@type' => 'Product',
            'offers' => [
                '@type' => 'Offer',
                'seller' => [
                    'name' => 'Missing graph nested type',
                ],
            ],
        ],
    ],
]));
assertFalseValue13P('graph nested node without type is invalid', $graphNestedMissingType->isValid);
assertIssue13P('graph nested node keeps deterministic field path', $graphNestedMissingType, 'json_ld_missing_type', 'jsonLd.@graph.0.offers.seller.@type');

// The structure of Google's published multi-page product variant example.
assertNoStructuralIssues13P('product variants that reference each other', SeoMetaValidator::validate(validMeta13P([
    [
        '@context' => 'https://schema.org/',
        '@type' => 'ProductGroup',
        '@id' => '#coat_parent',
        'productGroupID' => '44E01',
        'variesBy' => ['https://schema.org/size', 'https://schema.org/color'],
        'hasVariant' => [
            [
                '@type' => 'Product',
                'sku' => '44E01-M11000',
                'offers' => ['@type' => 'Offer', 'price' => 39.99, 'priceCurrency' => 'USD', 'shippingDetails' => ['@id' => '#shipping_policy'], 'hasMerchantReturnPolicy' => ['@id' => '#return_policy']],
            ],
            ['@id' => '#large_coat'],
        ],
    ],
    ['@context' => 'https://schema.org/', '@type' => 'Product', '@id' => '#large_coat', 'isVariantOf' => ['@id' => '#coat_parent']],
    ['@context' => 'https://schema.org/', '@type' => 'OfferShippingDetails', '@id' => '#shipping_policy'],
])));
assertNoStructuralIssues13P('typed list entry may hold an empty graph', SeoMetaValidator::validate(validMeta13P([
    ['@type' => 'Dataset', '@id' => '#g', '@graph' => []],
])));
$typedGraphEntry = SeoMetaValidator::validate(validMeta13P([
    ['@type' => 'Product', 'offers' => ['@type' => 'Person'], 'brand' => ['name' => 'x'], '@graph' => [['@type' => 'Thing']]],
]));
assertIssue13P('typed list entry with a graph keeps its relationship checks', $typedGraphEntry, 'json_ld_invalid_relationship', 'jsonLd.0.offers');
assertIssue13P('typed list entry with a graph keeps its nested checks', $typedGraphEntry, 'json_ld_missing_type', 'jsonLd.0.brand.@type');
foreach ([
    'root' => ['', static fn(array $node): array => $node],
    'list entry' => ['.0', static fn(array $node): array => [$node]],
    'nested node' => ['.subjectOf', static fn(array $node): array => ['@type' => 'Thing', 'subjectOf' => $node]],
] as $place => [$path, $wrap]) {
    $result = SeoMetaValidator::validate(validMeta13P($wrap(['@type' => 'Product', 'offers' => ['@type' => 'Person'], '@graph' => [['name' => 'No type'], 'not a node']])));
    assertIssue13P($place . ' with a type and a graph gets its property checks', $result, 'json_ld_invalid_relationship', 'jsonLd' . $path . '.offers');
    assertIssue13P($place . ' with a type and a graph gets its graph checks', $result, 'json_ld_missing_type', 'jsonLd' . $path . '.@graph.0.@type');
    assertIssue13P($place . ' with a type and a graph rejects a scalar graph entry', $result, 'json_ld_invalid_node', 'jsonLd' . $path . '.@graph.1');
    assertNoStructuralIssues13P($place . ' with a type may hold an empty graph', SeoMetaValidator::validate(validMeta13P($wrap(['@type' => 'Dataset', '@graph' => []]))));
}
foreach ([
    'json_ld_invalid_property' => ['@type' => 'Product', 'name' => ['@value' => 'x', '@type' => 'Person', 'foo' => 1]],
    'json_ld_invalid_type' => ['@type' => 'Product', 'name' => ['@value' => 'x', '@type' => 42]],
] as $code => $node) {
    assertIssue13P('malformed value object still reports ' . $code, SeoMetaValidator::validate(validMeta13P($node)), $code);
}
foreach ([['@json'], ['Text', 'URL'], [], '', ' ', 42, null] as $valueType) {
    $result = SeoMetaValidator::validate(validMeta13P(['@type' => 'Product', 'name' => ['@value' => [1], '@type' => $valueType]]));
    assertSameValue13P('a value object has one datatype', [['json_ld_invalid_type', 'jsonLd.name.@type']], array_map(static fn($issue): array => [$issue->code, $issue->field], $result->issues));
}
foreach ([['@value' => (object) ['a' => 1]], ['@value' => new stdClass()], ['@value' => ['a']], ['@value' => ['a' => 1]], ['@value' => []], ['@value' => ['a'], '@type' => 'https://schema.org/Text']] as $value) {
    assertIssue13P('a value object holds one scalar', SeoMetaValidator::validate(validMeta13P(['@type' => 'Product', 'name' => $value])), 'json_ld_invalid_property', 'jsonLd.name.@value');
}
foreach ([['@language' => 'ar'], ['@direction' => 'rtl'], ['@language' => 'ar', '@direction' => 'rtl'], ['@language' => null]] as $textKeys) {
    foreach (['name', 'additionalType'] as $property) {
        $result = SeoMetaValidator::validate(validMeta13P(['@type' => 'Product', $property => ['@value' => 'x', '@type' => 'https://schema.org/Text'] + $textKeys]));
        assertSameValue13P('a datatype has no language or direction', [['json_ld_invalid_type', 'jsonLd.' . $property . '.@type']], array_map(static fn($issue): array => [$issue->code, $issue->field], $result->issues));
    }
}
$twoProblems = SeoMetaValidator::validate(validMeta13P(['@type' => 'Product', 'name' => ['@value' => ['a'], '@type' => 'https://schema.org/Text', '@language' => 'ar']]));
assertSameValue13P('a datatype with a language keeps the check of @value', ['jsonLd.name.@type', 'jsonLd.name.@value'], array_map(static fn($issue): ?string => $issue->field, $twoProblems->issues));
$valueWithKey = ['@value' => 'x', '@type' => 'https://schema.org/Text', 'foo' => 1];
foreach ([
    'jsonLd.award.@value' => ['@type' => 'Product', 'award' => $valueWithKey],
    'jsonLd.award.1.@value' => ['@type' => 'Product', 'award' => ['x', $valueWithKey]],
    'jsonLd.award.@list.0.@value' => ['@type' => 'Product', 'award' => ['@list' => [$valueWithKey]]],
    'jsonLd.@graph.0.@value' => ['@graph' => [$valueWithKey]],
    'jsonLd.@value' => ['@type' => 'Product', '@value' => 'x', 'name' => 'Coat'],
    'jsonLd.0.@value' => [['@type' => 'Product', '@value' => null, '@id' => '#x']],
] as $field => $schema) {
    $result = SeoMetaValidator::validate(validMeta13P($schema));
    assertSameValue13P('another key beside @value at ' . $field, [['json_ld_invalid_property', $field]], array_map(static fn($issue): array => [$issue->code, $issue->field], $result->issues));
}
foreach ([
    'jsonLd.award' => static fn(array $value): array => ['@type' => 'Product', 'award' => $value],
    'jsonLd.name' => static fn(array $value): array => ['@type' => 'Product', 'name' => $value],
    'jsonLd' => static fn(array $value): array => $value,
    'jsonLd.0' => static fn(array $value): array => [$value],
] as $field => $place) {
    $result = SeoMetaValidator::validate(validMeta13P($place(['@value' => 'x', '@graph' => [['name' => 'No type']]])));
    assertIssue13P('@graph beside @value at ' . $field, $result, 'json_ld_invalid_property', $field . '.@value');
    assertIssue13P('the graph beside @value is still checked at ' . $field, $result, 'json_ld_missing_type', $field . '.@graph.0.@type');
    assertIssue13P('an empty graph beside @value at ' . $field, SeoMetaValidator::validate(validMeta13P($place(['@value' => 'x', '@graph' => []]))), 'json_ld_invalid_property', $field . '.@value');
}
assertNoStructuralIssues13P('the keys that may stand beside @value', SeoMetaValidator::validate(validMeta13P(['@type' => 'Product', 'award' => [
    ['@value' => 'x', '@type' => 'https://schema.org/Text', '@index' => 'a', '@context' => ['foo' => null]],
    ['@value' => 'x', '@language' => 'en', '@direction' => 'ltr', '@index' => 'b'],
]])));
enum JsonLdBackedValue13P: string
{
    case Text = 'x';
}
$jsonScalar = new class implements JsonSerializable {
    public function jsonSerialize(): string
    {
        return 'x';
    }
};
assertNoStructuralIssues13P('scalar, null, and JSON literal values', SeoMetaValidator::validate(validMeta13P([
    '@type' => 'Thing',
    'additionalType' => [['@value' => 'a'], ['@value' => 1.5], ['@value' => false], ['@value' => null], ['@value' => ['a' => [1]], '@type' => '@json'], ['@value' => (object) ['a' => 1], '@type' => '@json'], ['@value' => $jsonScalar], ['@value' => JsonLdBackedValue13P::Text]],
])));
assertIssue13P('value object is not an entity', SeoMetaValidator::validate(validMeta13P(['@type' => 'Product', 'offers' => ['@value' => 'x']])), 'json_ld_invalid_property', 'jsonLd.offers');

foreach (['@list', '@set'] as $keyword) {
    assertNoStructuralIssues13P($keyword . ' holds property values', SeoMetaValidator::validate(validMeta13P([
        '@type' => 'Product',
        'color' => [$keyword => ['Red', 'Blue']],
        'image' => [$keyword => []],
        'offers' => [$keyword => [['@type' => 'Offer', 'price' => 10], ['@id' => '#offer']], '@index' => 'main'],
    ])));
    $invalidContainer = SeoMetaValidator::validate(validMeta13P(['@type' => 'Product', 'offers' => [$keyword => [['@type' => 'Person'], ['name' => 'No type']]]]));
    assertIssue13P($keyword . ' values get their property checks', $invalidContainer, 'json_ld_invalid_relationship', 'jsonLd.offers.' . $keyword . '.0');
    assertIssue13P($keyword . ' values get their node checks', $invalidContainer, 'json_ld_missing_type', 'jsonLd.offers.' . $keyword . '.1.@type');
    assertIssue13P($keyword . ' with other keys is not a container', SeoMetaValidator::validate(validMeta13P(['@type' => 'Product', 'isRelatedTo' => [$keyword => [], 'name' => 'x']])), 'json_ld_missing_type', 'jsonLd.isRelatedTo.@type');
}
assertNoStructuralIssues13P('a list object may hold list objects', SeoMetaValidator::validate(validMeta13P(['@type' => 'Product', 'color' => ['@list' => [['@list' => ['Red']], ['@list' => ['Blue']]]]])));
assertIssue13P('a bare array inside a list object is not a list object', SeoMetaValidator::validate(validMeta13P(['@type' => 'Product', 'color' => ['@list' => [['Red']]]])), 'json_ld_invalid_property', 'jsonLd.color.@list.0');
foreach (['jsonLd.color' => null, 'jsonLd.color.@list' => ['@list' => null], 'jsonLd.color.@list.1' => ['@list' => ['Red', null]], 'jsonLd.color.@set' => ['@set' => null], 'jsonLd.color.@value' => ['@value' => null], 'jsonLd.color.1.@value' => ['Red', ['@value' => null, '@language' => 'en']], 'jsonLd.color.@list.0.@value' => ['@list' => [['@value' => null, '@type' => 'https://schema.org/Text']]]] as $field => $nullValue) {
    assertIssue13P('null gives no value at ' . $field, SeoMetaValidator::validate(validMeta13P(['@type' => 'Product', 'color' => $nullValue])), 'json_ld_invalid_property', $field);
}
assertNoStructuralIssues13P('null is a JSON literal', SeoMetaValidator::validate(validMeta13P(['@type' => 'Product', 'color' => ['@value' => null, '@type' => '@json']])));
assertNoStructuralIssues13P('@value may hold false, zero, and an empty string', SeoMetaValidator::validate(validMeta13P(['@type' => 'Product', 'color' => [['@value' => false], ['@value' => 0], ['@value' => '']]])));
assertSameValue13P('null in a property that takes nodes is reported once', 1, count(SeoMetaValidator::validate(validMeta13P(['@type' => 'Product', 'offers' => ['@value' => null]]))->issues));
assertNoStructuralIssues13P('@reverse holds properties', SeoMetaValidator::validate(validMeta13P([
    '@type' => 'WebSite',
    '@reverse' => ['isPartOf' => [['@type' => 'WebPage', 'name' => 'Home'], ['@id' => '#about']]],
])));
foreach (['x', null, 42, [['@type' => 'WebPage']]] as $reverse) {
    assertIssue13P('@reverse is a map', SeoMetaValidator::validate(validMeta13P(['@type' => 'WebSite', '@reverse' => $reverse])), 'json_ld_invalid_property', 'jsonLd.@reverse');
}
assertNoStructuralIssues13P('empty @reverse', SeoMetaValidator::validate(validMeta13P(['@type' => 'WebSite', '@reverse' => []])));
assertIssue13P('@reverse values get their node checks', SeoMetaValidator::validate(validMeta13P([
    '@type' => 'WebSite',
    '@reverse' => ['isPartOf' => ['name' => 'No type']],
])), 'json_ld_missing_type', 'jsonLd.@reverse.isPartOf.@type');

// A PHP object gives the same result as the array with the same JSON.
foreach ([
    ['isRelatedTo' => ['name' => 'x']],
    ['isRelatedTo' => [['name' => 'x'], ['@id' => '#x']]],
    ['isRelatedTo' => ['@type' => 'Product', 'brand' => ['@type' => 'Review'], 'name' => ['@value' => ['a' => 1]]]],
    ['offers' => ['@type' => 'Person']],
    ['offers' => ['@type' => 'Offer', 'price' => 10]],
    ['color' => ['@list' => ['Red', null]]],
    ['color' => ['@value' => ['a' => 1], '@type' => '@json']],
    ['@reverse' => ['isPartOf' => ['name' => 'x']]],
    ['@graph' => ['@type' => 'Product', 'offers' => ['@type' => 'Person']]],
] as $properties) {
    $expected = SeoMetaValidator::validate(validMeta13P(['@type' => 'Product'] + $properties))->toArray();
    foreach (['stdClass' => static fn(array $map): object => (object) $map, 'ArrayObject' => static fn(array $map): object => new ArrayObject($map)] as $kind => $make) {
        $toObjects = static function (mixed $value) use (&$toObjects, $make): mixed {
            if (!is_array($value)) {
                return $value;
            }
            $items = array_map($toObjects, $value);

            return array_is_list($items) ? $items : $make($items);
        };
        $schema = ['@type' => 'Product'] + array_map($toObjects, $properties);
        assertSameValue13P($kind . ' matches its array for ' . json_encode($properties), $expected, SeoMetaValidator::validate(validMeta13P($schema))->toArray());
        assertSameValue13P($kind . ' in a schema list for ' . json_encode($properties), count($expected['issues']), count(SeoMetaValidator::validate(validMeta13P([$schema]))->issues));
    }
}
assertIssue13P('public properties of an object are read', SeoMetaValidator::validate(validMeta13P(['@type' => 'Product', 'isRelatedTo' => new DateTimeImmutable('2026-01-01')])), 'json_ld_missing_type', 'jsonLd.isRelatedTo.@type');
assertIssue13P('a numbered object is not a list', SeoMetaValidator::validate(validMeta13P(['@type' => 'Product', 'isRelatedTo' => [new ArrayObject([['@id' => '#a'], ['@id' => '#b']])]])), 'json_ld_missing_type', 'jsonLd.isRelatedTo.0.@type');
assertIssue13P('a numbered object is not a map of reverse properties', SeoMetaValidator::validate(validMeta13P(['@type' => 'Product', '@reverse' => new ArrayObject(['x'])])), 'json_ld_invalid_property', 'jsonLd.@reverse');
assertIssue13P('a numbered object is not a list of types', SeoMetaValidator::validate(validMeta13P(['@type' => new ArrayObject(['Product'])])), 'json_ld_invalid_type', 'jsonLd.@type');
final class JsonLdTypedHolder13P
{
    public ?stdClass $isRelatedTo = null;
}
$offer = (object) ['@type' => 'Offer', 'price' => 10];
$related = (object) ['@type' => 'Product', 'name' => 'x'];
$holder = new JsonLdTypedHolder13P();
$holder->isRelatedTo = &$related;
$list = [(object) ['@id' => '#a'], (object) ['@id' => '#b']];
foreach ($list as &$listItem) {
    // The last item stays a reference after the loop.
}
$referenced = ['@type' => 'Product', 'offers' => &$offer, 'isRelatedTo' => $list, 'subjectOf' => $holder];
SeoMetaValidator::validate(validMeta13P($referenced));
SeoMetaValidator::validate(validMeta13P([$referenced]));
assertSameValue13P('validation keeps objects behind references', array_fill(0, 5, stdClass::class), array_map(get_debug_type(...), [$offer, $related, $holder->isRelatedTo, ...$list]));
unset($listItem);
$hidden = new class {
    /** @phpstan-ignore property.onlyWritten */
    private string $name = 'x';
};
$cycle = new stdClass();
$cycle->{'@type'} = 'Product';
$cycle->isRelatedTo = $cycle;
foreach (['jsonLd' => ['@type' => 'Product', 'isRelatedTo' => $cycle], 'jsonLd.0' => [['@type' => 'Product', 'offers' => ['@list' => [$cycle]]]]] as $field => $schema) {
    $result = SeoMetaValidator::validate(validMeta13P($schema));
    assertSameValue13P('an object that contains itself is reported once', [['json_ld_invalid_node', $field]], array_map(static fn($issue): array => [$issue->code, $issue->field], $result->issues));
}
// Each schema comes from a function, because PHP reports a reference as a plain value after its other variables are gone.
$selfReferences = [
    'array' => static function (): array {
        $node = ['@type' => 'Product'];
        $node['isRelatedTo'] = &$node;
        $node['isSimilarTo'] = &$node;

        return $node;
    },
    'array inside a list' => static function (): array {
        $node = ['@type' => 'ItemList', 'itemListElement' => []];
        $node['itemListElement'][] = &$node;

        return $node;
    },
    'array inside another node' => static function (): array {
        $node = ['@type' => 'Product', 'offers' => ['@type' => 'Offer']];
        $node['offers']['itemOffered'] = &$node;

        return $node;
    },
    'two arrays that hold each other' => static function (): array {
        $first = ['@type' => 'Product'];
        $second = ['@type' => 'Product', 'isRelatedTo' => &$first];
        $first['isRelatedTo'] = &$second;

        return $first;
    },
    'array inside a graph' => static function (): array {
        $node = ['@type' => 'Product'];
        $node['isRelatedTo'] = [&$node];

        return ['@graph' => [$node]];
    },
    'array of an object' => static function (): array {
        $product = (object) ['@type' => 'Product', 'offers' => ['@type' => 'Offer']];
        $product->offers['itemOffered'] = [&$product->offers];

        return ['@type' => 'ItemList', 'about' => $product];
    },
];
foreach ($selfReferences as $label => $schema) {
    foreach (['jsonLd' => $schema(), 'jsonLd.0' => [$schema()]] as $field => $jsonLd) {
        $result = SeoMetaValidator::validate(validMeta13P($jsonLd));
        assertSameValue13P("{$label}: one issue for a self reference at {$field}", [['json_ld_invalid_node', $field]], array_map(static fn($issue): array => [$issue->code, $issue->field], $result->issues));
    }
}
// Xdebug stops deep recursion by default. This has no effect without Xdebug.
ini_set('xdebug.max_nesting_level', '5000');
foreach (['arrays' => false, 'objects and arrays' => true] as $label => $withObjects) {
    foreach ([512 => [], 513 => [['json_ld_invalid_node', 'jsonLd']]] as $levels => $expected) {
        $deep = ['@type' => 'Product'];
        for ($level = 1; $level < $levels; ++$level) {
            $deep = ['@type' => 'Product', 'isRelatedTo' => $withObjects && $level % 2 === 0 ? (object) $deep : $deep];
        }

        assertSameValue13P("json_encode() with {$levels} levels of {$label}", $expected === [], json_encode($deep) !== false);
        $result = SeoMetaValidator::validate(validMeta13P($deep));
        assertSameValue13P("{$levels} levels of {$label}", $expected, array_map(static fn($issue): array => [$issue->code, $issue->field], $result->issues));
    }
}
$brand = ['@type' => 'Brand', 'logo' => ['name' => 'x']];
$sharedByReference = ['@type' => 'Product', 'brand' => &$brand, 'isRelatedTo' => ['@type' => 'Product', 'brand' => &$brand]];
$sharedResult = SeoMetaValidator::validate(validMeta13P($sharedByReference));
assertSameValue13P('an array in two places by reference is not a cycle and is checked in both', ['jsonLd.brand.logo.@type', 'jsonLd.isRelatedTo.brand.logo.@type'], array_map(static fn($issue): ?string => $issue->field, $sharedResult->issues));
assertSameValue13P('the array of the caller does not change', ['@type' => 'Brand', 'logo' => ['name' => 'x']], $brand);
// Every object refers to every other one, so there are too many paths to follow each of them.
$linked = array_map(static fn(int $number): object => (object) ['@type' => 'Product', 'name' => 'Product ' . $number], range(1, 50));
foreach ($linked as $product) {
    $product->isRelatedTo = array_values(array_filter($linked, static fn(object $other): bool => $other !== $product));
}
assertIssue13P('objects that refer to each other', SeoMetaValidator::validate(validMeta13P(['@type' => 'ItemList', 'about' => $linked])), 'json_ld_invalid_node', 'jsonLd');
$shared = (object) ['@type' => 'Brand', 'logo' => (object) ['name' => 'x']];
$sharedResult = SeoMetaValidator::validate(validMeta13P(['@type' => 'Product', 'brand' => $shared, 'isRelatedTo' => ['@type' => 'Product', 'brand' => $shared]]));
assertSameValue13P('an object in two places is not a cycle and is checked in both', ['jsonLd.brand.logo.@type', 'jsonLd.isRelatedTo.brand.logo.@type'], array_map(static fn($issue): ?string => $issue->field, $sharedResult->issues));
$ownJson = new class implements JsonSerializable {
    public string $name = 'x';

    public function jsonSerialize(): never
    {
        throw new RuntimeException('The validator must not run this code.');
    }
};
foreach (['empty object' => new stdClass(), 'object without public properties' => $hidden, 'closure' => static fn(): int => 1, 'JsonSerializable object' => $ownJson] as $label => $object) {
    assertNoStructuralIssues13P($label, SeoMetaValidator::validate(validMeta13P(['@type' => 'Product', 'isRelatedTo' => $object])));
}
assertNoStructuralIssues13P('empty object as @reverse', SeoMetaValidator::validate(validMeta13P(['@type' => 'Product', '@reverse' => new stdClass()])));

foreach ([
    ['ProductGroup', 'isVariantOf'],
    ['ProductGroup', 'image'],
    ['ProductGroup', 'offers'],
    ['AggregateOffer', 'seller'],
] as [$type, $property]) {
    assertIssue13P($type . ' inherits ' . $property, SeoMetaValidator::validate(validMeta13P(['@type' => $type, $property => ['@type' => 'Review']])), 'json_ld_invalid_relationship', 'jsonLd.' . $property);
}
foreach ([['Product', 'ProductGroup', 'brand'], ['Offer', 'AggregateOffer', 'priceCurrency'], ['Product', 'https://schema.org/Product', 'brand'], ['Product', 'Offer', 'url'], ['ProductGroup', 'AggregateOffer', 'offers']] as [$first, $second, $property]) {
    $result = SeoMetaValidator::validate(validMeta13P(['@type' => [$first, $second], $property => 42]));
    assertSameValue13P($first . ' with ' . $second . ' reports a problem once', 1, count(array_filter($result->issues, static fn($issue): bool => $issue->code === 'json_ld_invalid_property')));
}

assertNoStructuralIssues13P('graph document inside a list', SeoMetaValidator::validate(validMeta13P([
    ['@context' => 'https://schema.org', '@graph' => [['@type' => 'Product', 'name' => 'Listed graph']]],
])));
assertNoStructuralIssues13P('graph with one node object', SeoMetaValidator::validate(validMeta13P([
    '@context' => 'https://schema.org',
    '@graph' => ['@type' => 'Product', 'name' => 'Single node'],
])));
assertIssue13P('graph inside a list keeps its field path', SeoMetaValidator::validate(validMeta13P([
    ['@context' => 'https://schema.org', '@graph' => [['name' => 'Missing type']]],
])), 'json_ld_missing_type', 'jsonLd.0.@graph.0.@type');

assertNoStructuralIssues13P('graph may hold node references', SeoMetaValidator::validate(validMeta13P([
    '@context' => 'https://schema.org',
    '@graph' => [['@id' => 'https://example.com/#site'], ['@type' => 'Product', 'name' => 'Coat']],
])));
assertNoStructuralIssues13P('graph may hold one node reference', SeoMetaValidator::validate(validMeta13P([
    '@context' => 'https://schema.org',
    '@graph' => ['@id' => 'https://example.com/#site'],
])));
foreach ([['@id' => ''], ['@id' => '#x', 'name' => 'Not a pure reference']] as $node) {
    assertIssue13P('graph entry that is not a pure reference still requires type', SeoMetaValidator::validate(validMeta13P(['@graph' => [$node]])), 'json_ld_missing_type', 'jsonLd.@graph.0.@type');
}

$emptyGraph = SeoMetaValidator::validate(validMeta13P([
    '@context' => 'https://schema.org',
    '@graph' => [],
]));
assertFalseValue13P('empty graph is invalid', $emptyGraph->isValid);
assertIssue13P('empty graph uses existing structural taxonomy', $emptyGraph, 'json_ld_invalid_node', 'jsonLd.@graph');

$malformedGraph = SeoMetaValidator::validate(validMeta13P([
    '@context' => 'https://schema.org',
    '@graph' => ['not a node'],
]));
assertFalseValue13P('malformed graph entry is invalid', $malformedGraph->isValid);
assertIssue13P('malformed graph entry uses existing structural taxonomy', $malformedGraph, 'json_ld_invalid_node', 'jsonLd.@graph.0');

$nonListGraph = SeoMetaValidator::validate(validMeta13P([
    '@context' => 'https://schema.org',
    '@graph' => [
        'first' => ['@type' => 'Product'],
    ],
]));
assertFalseValue13P('non-list graph is invalid', $nonListGraph->isValid);
assertIssue13P('non-list graph uses existing structural taxonomy', $nonListGraph, 'json_ld_invalid_node', 'jsonLd.@graph');

$legacyInvalidList = SeoMetaValidator::validate(validMeta13P(['invalid entry']));
assertTrueValue13P('legacy invalid JSON-LD list remains warning-only', $legacyInvalidList->isValid);
assertIssue13P('legacy invalid JSON-LD warning remains', $legacyInvalidList, 'invalid_json_ld_schema', 'jsonLd.0');

echo "Phase 13P JSON-LD structural validation tests passed.\n";
