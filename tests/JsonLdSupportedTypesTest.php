<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use Maatify\Seo\Exception\SeoErrorCode;
use Maatify\Seo\Exception\SeoInvalidArgumentException;
use Maatify\Seo\JsonLd\Builder\ArticleJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\OrganizationJsonLdBuilder;
use Maatify\Seo\Page\Factory\SeoPagePresetFactory;

function jsonLdSupportedTypesAssertSame(string $label, mixed $expected, mixed $actual): void
{
    if ($expected !== $actual) {
        throw new RuntimeException("Assertion failed: {$label}\nExpected:\n" . var_export($expected, true) . "\nActual:\n" . var_export($actual, true));
    }
}

/** @param callable(): mixed $call */
function jsonLdSupportedTypesAssertRejected(string $label, string $message, callable $call): void
{
    try {
        $call();
    } catch (SeoInvalidArgumentException $exception) {
        jsonLdSupportedTypesAssertSame("{$label} message", $message, $exception->getMessage());
        jsonLdSupportedTypesAssertSame("{$label} code", SeoErrorCode::INVALID_VALUE, $exception->getCode());

        return;
    }

    throw new RuntimeException("Assertion failed: {$label} must throw SeoInvalidArgumentException");
}

$supported = [
    ArticleJsonLdBuilder::class => ['Article', 'BlogPosting', 'NewsArticle'],
    OrganizationJsonLdBuilder::class => ['Organization', 'LocalBusiness', 'Corporation', 'Store', 'OnlineStore'],
];
foreach ($supported as $class => $types) {
    foreach ($types as $type) {
        jsonLdSupportedTypesAssertSame("{$class} constructor with {$type}", $type, (new $class($type))->get('@type'));
        jsonLdSupportedTypesAssertSame("{$class}::setType() with {$type}", $type, (new $class())->setType($type)->get('@type'));
    }

    foreach (['Thing', '', strtolower($types[0]), "{$types[0]} ", "https://schema.org/{$types[0]}"] as $type) {
        $message = "Field [@type] is invalid: [{$type}] is not one of " . implode(', ', $types) . ". For another type, use set('@type', ...).";
        jsonLdSupportedTypesAssertRejected("{$class} constructor with [{$type}]", $message, static fn() => new $class($type));
        jsonLdSupportedTypesAssertRejected("{$class}::setType() with [{$type}]", $message, static fn() => (new $class())->setType($type));
    }

    jsonLdSupportedTypesAssertSame("{$class}::set() writes any type", 'Custom', (new $class())->set('@type', 'Custom')->get('@type'));
}

jsonLdSupportedTypesAssertRejected(
    'article preset with another type',
    "Field [@type] is invalid: [TechArticle] is not one of Article, BlogPosting, NewsArticle. For another type, use set('@type', ...).",
    static fn() => SeoPagePresetFactory::article('Title', null, ['author' => 'Jane', 'datePublished' => '2026-01-01', 'type' => 'TechArticle']),
);

echo "JSON-LD supported types tests passed.\n";
