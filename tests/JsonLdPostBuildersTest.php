<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use Maatify\Seo\JsonLd\Builder\OrganizationJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\QAPageJsonLdBuilder;
use Maatify\Seo\Validation\Service\SeoMetaValidator;

function jsonLdPostBuildersAssertSame(string $label, mixed $expected, mixed $actual): void
{
    if ($expected !== $actual) {
        throw new RuntimeException("Assertion failed: {$label}\nExpected:\n" . var_export($expected, true) . "\nActual:\n" . var_export($actual, true));
    }
}

/** @param array<string, mixed> $schema */
function jsonLdPostBuildersAssertValid(string $label, array $schema): void
{
    $issues = array_filter(
        SeoMetaValidator::validate(['jsonLd' => [$schema]])->toArray()['issues'],
        static fn(array $issue): bool => str_starts_with((string) $issue['code'], 'json_ld'),
    );
    jsonLdPostBuildersAssertSame("{$label} has no JSON-LD issue", [], $issues);
}

$page = (new QAPageJsonLdBuilder())
    ->setName('How many ounces are there in a pound?')
    ->setUrl('https://example.com/q/1')
    ->setDescription('A question about units')
    ->setIsPartOf('https://example.com/')
    ->setBreadcrumb('#breadcrumb')
    ->setMainEntity([
        'name' => 'How many ounces are there in a pound?',
        'answerCount' => 3,
        'author' => 'Mary Stone',
        'comment' => ['A comment on the question'],
        'acceptedAnswer' => ['text' => '16 ounces', 'author' => ['name' => 'Julius', 'url' => 'https://example.com/u/julius']],
        'suggestedAnswer' => [
            'About 18',
            ['text' => 'Fluid ounces?', 'author' => (new OrganizationJsonLdBuilder())->setName('Lab'), 'comment' => ['text' => 'No', 'author' => ['@id' => '#mary']]],
            ['@id' => '#answer-3'],
        ],
    ])
    ->toArray();
jsonLdPostBuildersAssertSame('QAPage', [
    '@context' => 'https://schema.org',
    '@type' => 'QAPage',
    'name' => 'How many ounces are there in a pound?',
    'url' => 'https://example.com/q/1',
    'description' => 'A question about units',
    'isPartOf' => ['@type' => 'WebSite', 'url' => 'https://example.com/'],
    'breadcrumb' => ['@type' => 'BreadcrumbList', '@id' => '#breadcrumb'],
    'mainEntity' => [
        'name' => 'How many ounces are there in a pound?',
        'answerCount' => 3,
        'author' => ['@type' => 'Person', 'name' => 'Mary Stone'],
        'comment' => [['@type' => 'Comment', 'text' => 'A comment on the question']],
        'acceptedAnswer' => ['text' => '16 ounces', 'author' => ['name' => 'Julius', 'url' => 'https://example.com/u/julius', '@type' => 'Person'], '@type' => 'Answer'],
        'suggestedAnswer' => [
            ['@type' => 'Answer', 'text' => 'About 18'],
            ['text' => 'Fluid ounces?', 'author' => ['@type' => 'Organization', 'name' => 'Lab'], 'comment' => ['text' => 'No', 'author' => ['@id' => '#mary'], '@type' => 'Comment'], '@type' => 'Answer'],
            ['@id' => '#answer-3'],
        ],
        '@type' => 'Question',
    ],
], $page);
jsonLdPostBuildersAssertValid('QAPage', $page);

$question = (new OrganizationJsonLdBuilder())->set('@type', 'Question')->setName('Q');
jsonLdPostBuildersAssertSame('QAPage question from a builder', ['@type' => 'Question', 'name' => 'Q'], (new QAPageJsonLdBuilder())->setMainEntity($question)->toArray()['mainEntity']);
jsonLdPostBuildersAssertSame('QAPage keeps an explicit type and other values', ['@type' => 'Custom', 'acceptedAnswer' => 5, 'author' => null], (new QAPageJsonLdBuilder())->setMainEntity(['@type' => 'Custom', 'acceptedAnswer' => 5, 'author' => null])->toArray()['mainEntity']);

echo "JSON-LD post builder tests passed.\n";
