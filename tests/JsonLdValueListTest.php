<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use Maatify\Seo\JsonLd\Builder\AbstractJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\JobPostingJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\OrganizationJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\RecipeJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\ReviewJsonLdBuilder;

function jsonLdValueListAssertSame(string $label, mixed $expected, mixed $actual): void
{
    if ($expected !== $actual) {
        throw new RuntimeException("Assertion failed: {$label}\nExpected:\n" . var_export($expected, true) . "\nActual:\n" . var_export($actual, true));
    }
}

// Every setter with an array value must keep a list as a list, whichever builder owns it.
$checkedSetters = 0;
foreach (glob(dirname(__DIR__) . '/src/JsonLd/Builder/*JsonLdBuilder.php') ?: [] as $file) {
    $class = 'Maatify\\Seo\\JsonLd\\Builder\\' . basename($file, '.php');
    if (!is_subclass_of($class, AbstractJsonLdBuilder::class)) {
        continue;
    }

    foreach ((new ReflectionClass($class))->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
        $parameters = $method->getParameters();
        if (!str_starts_with($method->getName(), 'set') || $method->getNumberOfRequiredParameters() !== 1 || !str_contains((string) $parameters[0]->getType(), 'array')) {
            continue;
        }

        $builder = new $class();
        $method->invoke($builder, [['name' => 'A'], ['name' => 'B']]);
        foreach ($builder->toArray() as $property => $value) {
            if (is_array($value) && array_key_exists(0, $value)) {
                jsonLdValueListAssertSame("{$class}::{$method->getName()} keeps {$property} a list", true, array_is_list($value));
                ++$checkedSetters;
            }
        }
    }
}
if ($checkedSetters < 50) {
    throw new RuntimeException("Expected to check at least 50 list setters, checked {$checkedSetters}.");
}

jsonLdValueListAssertSame(
    'each location gets the default type and an explicit type is kept',
    [['name' => 'Cairo', '@type' => 'Place'], ['@type' => 'City', 'name' => 'Giza'], ['@type' => 'Place', 'name' => 'Remote hub']],
    (new JobPostingJsonLdBuilder())->setJobLocation([['name' => 'Cairo'], ['@type' => 'City', 'name' => 'Giza'], 'Remote hub'])->toArray()['jobLocation'],
);
jsonLdValueListAssertSame(
    'one typed value stays one object',
    ['name' => 'Cairo', '@type' => 'Place'],
    (new JobPostingJsonLdBuilder())->setJobLocation(['name' => 'Cairo'])->toArray()['jobLocation'],
);
jsonLdValueListAssertSame(
    'a string author list becomes typed people',
    [['@type' => 'Person', 'name' => 'A'], ['@type' => 'Person', 'name' => 'B']],
    (new RecipeJsonLdBuilder())->setAuthor(['A', 'B'])->toArray()['author'],
);
jsonLdValueListAssertSame(
    'a contact point can be appended to a list',
    [['telephone' => '1', '@type' => 'ContactPoint'], ['telephone' => '2', '@type' => 'ContactPoint'], ['telephone' => '3', '@type' => 'ContactPoint']],
    (new OrganizationJsonLdBuilder())->setContactPoint([['telephone' => '1'], ['telephone' => '2']])->addContactPoint(['telephone' => '3'])->toArray()['contactPoint'],
);
jsonLdValueListAssertSame(
    'rating bounds apply to each rating',
    [['ratingValue' => 4, '@type' => 'Rating', 'bestRating' => 5.0], ['ratingValue' => 3, '@type' => 'Rating', 'bestRating' => 5.0]],
    (new ReviewJsonLdBuilder())->setReviewRating([['ratingValue' => 4], ['ratingValue' => 3]], 5.0)->toArray()['reviewRating'],
);

jsonLdValueListAssertSame(
    'numeric and string ratings in a list become typed ratings',
    [
        ['@type' => 'Rating', 'ratingValue' => 4, 'bestRating' => 5.0, 'worstRating' => 1.0],
        ['@type' => 'Rating', 'ratingValue' => 4.5, 'bestRating' => 5.0, 'worstRating' => 1.0],
        ['@type' => 'Rating', 'ratingValue' => '3', 'bestRating' => 5.0, 'worstRating' => 1.0],
    ],
    (new ReviewJsonLdBuilder())->setReviewRating([4, 4.5, '3'], 5.0, 1.0)->toArray()['reviewRating'],
);
jsonLdValueListAssertSame(
    'a rating object keeps its numeric properties',
    ['ratingValue' => 4, 'bestRating' => 10, '@type' => 'Rating'],
    (new ReviewJsonLdBuilder())->setReviewRating(['ratingValue' => 4, 'bestRating' => 10])->toArray()['reviewRating'],
);

echo "JSON-LD value list tests passed ({$checkedSetters} setters).\n";
