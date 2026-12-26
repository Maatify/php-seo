<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use Maatify\Seo\JsonLd\Builder\AbstractJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\AggregateOfferJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\FAQPageJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\JobPostingJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\OrganizationJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\ProductGroupJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\ProductJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\RecipeJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\ReviewJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\WebPageJsonLdBuilder;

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

        $withGaps = new $class();
        $method->invoke($withGaps, [2 => ['name' => 'A'], 5 => ['name' => 'B']]);
        jsonLdValueListAssertSame("{$class}::{$method->getName()} ignores gaps in the keys of a list", $builder->toArray(), $withGaps->toArray());
        $oneWithGap = new $class();
        $method->invoke($oneWithGap, [3 => ['name' => 'A']]);
        $one = new $class();
        $method->invoke($one, [['name' => 'A']]);
        jsonLdValueListAssertSame("{$class}::{$method->getName()} ignores the key of a single list item", $one->toArray(), $oneWithGap->toArray());
    }
}
if ($checkedSetters < 50) {
    throw new RuntimeException("Expected to check at least 50 list setters, checked {$checkedSetters}.");
}

jsonLdValueListAssertSame(
    'set() keeps a filtered list a list',
    ['https://example.com/b', 'https://example.com/c'],
    (new OrganizationJsonLdBuilder())->set('sameAs', array_filter([null, 'https://example.com/b', 'https://example.com/c']))->toArray()['sameAs'],
);
jsonLdValueListAssertSame(
    'an array with a string key stays one node',
    [1 => 'a', 'name' => 'b'],
    (new OrganizationJsonLdBuilder())->set('subjectOf', [1 => 'a', 'name' => 'b'])->toArray()['subjectOf'],
);
foreach ([['@value' => 'x'], ['@value' => 'x', '@language' => 'en'], ['@list' => ['a']], ['@set' => []]] as $value) {
    jsonLdValueListAssertSame('an object that is not a node gets no type', $value, (new WebPageJsonLdBuilder())->setIsPartOf($value)->toArray()['isPartOf']);
    jsonLdValueListAssertSame('an object in a list that is not a node gets no type', [$value, ['name' => 'A', '@type' => 'WebSite']], (new WebPageJsonLdBuilder())->setIsPartOf([$value, ['name' => 'A']])->toArray()['isPartOf']);
}
foreach (['@set', '@list'] as $keyword) {
    foreach ([
        'nodes, text, and other values' => [
            [$keyword => [['name' => 'A'], ['@type' => 'City', 'name' => 'B'], ['@id' => '#c'], ['@value' => 'x'], 'text', null, (new OrganizationJsonLdBuilder())->setName('D')]],
            [$keyword => [['name' => 'A', '@type' => 'Place'], ['@type' => 'City', 'name' => 'B'], ['@id' => '#c'], ['@value' => 'x'], 'text', null, ['@type' => 'Organization', 'name' => 'D']]],
        ],
        'one node, with @index' => [[$keyword => ['name' => 'A'], '@index' => 'i'], [$keyword => ['name' => 'A', '@type' => 'Place'], '@index' => 'i']],
        'a filtered list' => [[$keyword => [2 => ['name' => 'A']]], [$keyword => [['name' => 'A', '@type' => 'Place']]]],
        'a container in a container' => [[$keyword => [['@list' => [['name' => 'A']]]]], [$keyword => [['@list' => [['name' => 'A', '@type' => 'Place']]]]]],
        'a list in a list' => [[$keyword => [[['name' => 'A']], ['text'], [2 => 'text']]], [$keyword => [[['name' => 'A']], ['text'], [2 => 'text']]]],
        'an empty container' => [[$keyword => []], [$keyword => []]],
        'another key beside the keyword' => [[$keyword => [['name' => 'A']], 'name' => 'x'], [$keyword => [['name' => 'A']], 'name' => 'x']],
    ] as $case => [$given, $expected]) {
        jsonLdValueListAssertSame("{$keyword}: {$case}", $expected, (new JobPostingJsonLdBuilder())->setJobLocation($given)->toArray()['jobLocation']);
        jsonLdValueListAssertSame("{$keyword} in a list: {$case}", [$expected], (new JobPostingJsonLdBuilder())->setJobLocation([$given])->toArray()['jobLocation']);
    }
}
foreach (['@set', '@list'] as $keyword) {
    foreach (['setPositiveNotes' => 'positiveNotes', 'setNegativeNotes' => 'negativeNotes'] as $setter => $property) {
        foreach ([
            'statements' => [[['name' => 'Fast'], 'Good'], ['@type' => 'ItemList', 'itemListElement' => [['@type' => 'ListItem', 'name' => 'Fast', 'position' => 1], ['@type' => 'ListItem', 'name' => 'Good', 'position' => 2]]]],
            'one item list' => [['name' => 'Pros'], ['name' => 'Pros', '@type' => 'ItemList']],
            'a list with an item list' => [[['itemListElement' => []]], [['itemListElement' => [], '@type' => 'ItemList']]],
            'text' => [['Fast', 'Good'], ['Fast', 'Good']],
            'typed statements' => [[['@type' => 'ListItem', 'name' => 'Fast']], [['@type' => 'ListItem', 'name' => 'Fast']]],
            'nothing' => [[], []],
        ] as $case => [$given, $expected]) {
            jsonLdValueListAssertSame("{$setter} with {$keyword}: {$case}", [$keyword => $expected, '@index' => 'i'], (new ReviewJsonLdBuilder())->{$setter}([$keyword => $given, '@index' => 'i'])->toArray()[$property]);
        }
        jsonLdValueListAssertSame(
            "{$setter} with {$keyword} as a statement",
            ['@type' => 'ItemList', 'itemListElement' => [[$keyword => [['name' => 'Fast', '@type' => 'ListItem']]]]],
            (new ReviewJsonLdBuilder())->{$setter}([[$keyword => [['name' => 'Fast']]]])->toArray()[$property],
        );
    }

    $question = [$keyword => [['name' => 'q', 'acceptedAnswer' => ['text' => 't']]]];
    $typedQuestion = [$keyword => [['name' => 'q', 'acceptedAnswer' => ['text' => 't', '@type' => 'Answer'], '@type' => 'Question']]];
    jsonLdValueListAssertSame("questions in {$keyword}", [$typedQuestion], (new FAQPageJsonLdBuilder())->setMainEntity([$question])->toArray()['mainEntity']);
    $manyAnswers = [$keyword => [['@type' => 'Question', 'name' => 'q', 'acceptedAnswer' => [['@type' => 'Answer', 'text' => 'a'], ['@type' => 'Answer', 'text' => 'b']]]]];
    jsonLdValueListAssertSame("a question with a list of answers in {$keyword}", [$manyAnswers, $manyAnswers], (new FAQPageJsonLdBuilder())->setMainEntity([$manyAnswers])->addQuestionArray($manyAnswers)->toArray()['mainEntity']);
    jsonLdValueListAssertSame("an added question in {$keyword}", [$typedQuestion, $typedQuestion], (new FAQPageJsonLdBuilder())->addQuestionArray($question)->addQuestionArray($question)->toArray()['mainEntity']);
}
jsonLdValueListAssertSame(
    'a container in a property that keeps text',
    ['@set' => ['text', ['value' => '1', '@type' => 'PropertyValue']]],
    (new JobPostingJsonLdBuilder())->setIdentifier(['@set' => ['text', ['value' => '1']]])->toArray()['identifier'],
);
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
jsonLdValueListAssertSame(
    'a string in a list of reviewed items becomes a Thing, and nodes stay as given',
    [['@type' => 'Thing', 'name' => 'A'], ['@type' => 'Product', 'name' => 'B'], ['@id' => '#c'], ['@type' => 'Organization', 'name' => 'D']],
    (new ReviewJsonLdBuilder())->setItemReviewed(['A', ['@type' => 'Product', 'name' => 'B'], ['@id' => '#c'], (new OrganizationJsonLdBuilder())->setName('D')])->toArray()['itemReviewed'],
);

// No setter or add method adds a type to a reference or to an empty value, whichever builder owns it.
$references = 0;
foreach (glob(dirname(__DIR__) . '/src/JsonLd/Builder/*JsonLdBuilder.php') ?: [] as $file) {
    $class = 'Maatify\\Seo\\JsonLd\\Builder\\' . basename($file, '.php');
    if (!is_subclass_of($class, AbstractJsonLdBuilder::class)) {
        continue;
    }

    foreach ((new ReflectionClass($class))->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
        // Only setters and add methods for nodes; the type `array` alone means a list of nodes.
        $type = (string) ($method->getParameters()[0] ?? null)?->getType();
        if ($method->getNumberOfRequiredParameters() !== 1 || !str_contains($type, 'array') || !str_contains((string) $method->getDocComment(), 'JsonLdBuilderInterface')) {
            continue;
        }

        $isSetter = str_starts_with($method->getName(), 'set');
        $list = [['@id' => '#a'], ['@id' => '#b']];
        foreach ($isSetter ? ($type === 'array' ? [$list] : [['@id' => '#a'], $list]) : [['@id' => '#a']] as $value) {
            $builder = new $class();
            $method->invoke($builder, $value);
            jsonLdValueListAssertSame("{$class}::{$method->getName()} keeps the reference as given", 1, preg_match('/\{"@id":"#a"\}/', $builder->toJson()));
            ++$references;
        }

        if ($isSetter) {
            $builder = new $class();
            $method->invoke($builder, []);
            foreach ($builder->toArray() as $property => $value) {
                jsonLdValueListAssertSame("{$class}::{$method->getName()} does not type an empty {$property}", false, is_array($value) && array_keys($value) === ['@type']);
            }
        }
    }
}
if ($references < 100) {
    throw new RuntimeException("Expected to check at least 100 references, checked {$references}.");
}
jsonLdValueListAssertSame(
    'a reference that gets rating bounds is a node and gets the type',
    ['@id' => '#r', 'bestRating' => 5.0, '@type' => 'Rating'],
    (new ReviewJsonLdBuilder())->setReviewRating(['@id' => '#r'], 5.0)->toArray()['reviewRating'],
);
foreach ([['@value' => 4], ['@list' => [['@type' => 'Rating', 'ratingValue' => 4]]], ['@set' => []]] as $notANode) {
    jsonLdValueListAssertSame('rating bounds need a node', $notANode, (new ReviewJsonLdBuilder())->setReviewRating($notANode, 5.0, 1.0)->toArray()['reviewRating']);
    jsonLdValueListAssertSame('rating bounds skip only the items that are not nodes', [$notANode, ['@type' => 'Rating', 'ratingValue' => 3, 'bestRating' => 5.0]], (new ReviewJsonLdBuilder())->setReviewRating([$notANode, 3], 5.0)->toArray()['reviewRating']);
}
jsonLdValueListAssertSame(
    'a node with an @id and data gets the type',
    ['@id' => '#a', 'name' => 'A', '@type' => 'Person'],
    (new RecipeJsonLdBuilder())->setAuthor(['@id' => '#a', 'name' => 'A'])->toArray()['author'],
);

// Every add method must keep whatever the property holds, whichever builder owns it.
$checkedAdders = 0;
foreach (glob(dirname(__DIR__) . '/src/JsonLd/Builder/*JsonLdBuilder.php') ?: [] as $file) {
    $class = 'Maatify\\Seo\\JsonLd\\Builder\\' . basename($file, '.php');
    if (!is_subclass_of($class, AbstractJsonLdBuilder::class)) {
        continue;
    }

    foreach ((new ReflectionClass($class))->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
        if (!str_starts_with($method->getName(), 'add') || $method->getName() === 'addItems') {
            continue;
        }

        $arguments = [];
        foreach (array_slice($method->getParameters(), 0, $method->getNumberOfRequiredParameters()) as $parameter) {
            $type = (string) $parameter->getType();
            $arguments[] = str_contains($type, 'array') ? ['name' => 'New'] : (str_contains($type, 'int') ? 5 : 'New');
        }
        $add = static function (array $stored) use ($class, $method, $arguments): array {
            $builder = new $class();
            foreach ($stored as $key => $value) {
                $builder->set((string) $key, $value);
            }
            $method->invokeArgs($builder, $arguments);

            return $builder->toArray();
        };

        $empty = (new $class())->toArray();
        $added = array_filter($add([]), static fn(mixed $value, int|string $key): bool => $value !== ($empty[$key] ?? null), ARRAY_FILTER_USE_BOTH);
        $property = (string) array_key_first($added);
        $new = $added[$property] ?? null;
        $new = is_array($new) && array_is_list($new) ? $new[0] : $new;

        foreach ([
            'a text' => ['Old', ['Old']],
            'a builder' => [(new OrganizationJsonLdBuilder())->setName('Old'), [['@type' => 'Organization', 'name' => 'Old']]],
            'a node' => [['@type' => 'Thing', 'item' => 'Old'], [['@type' => 'Thing', 'item' => 'Old']]],
            'a list' => [['Old', ['@type' => 'Thing', 'item' => 'Older']], ['Old', ['@type' => 'Thing', 'item' => 'Older']]],
        ] as $label => [$old, $kept]) {
            if (is_array($new) && isset($new['position'])) {
                $new['position'] = count($kept) + 1;
            }
            jsonLdValueListAssertSame("{$class}::{$method->getName()} keeps {$label}", [...$kept, $new], $add([$property => $old])[$property]);
        }

        $values = $add([$property => ['item' => 'Old']])[$property];
        jsonLdValueListAssertSame("{$class}::{$method->getName()} keeps a node without a type", 'Old', is_array($values) && is_array($values[0] ?? null) ? $values[0]['item'] ?? null : null);
        ++$checkedAdders;
    }
}
if ($checkedAdders < 20) {
    throw new RuntimeException("Expected to check at least 20 add methods, checked {$checkedAdders}.");
}

jsonLdValueListAssertSame(
    'a list with gaps in its keys stays a list',
    ['https://example.com/a', 'https://example.com/b', 'https://example.com/c'],
    (new OrganizationJsonLdBuilder())->setSameAs([2 => 'https://example.com/a', 5 => 'https://example.com/b'])->addSameAs('https://example.com/c')->toArray()['sameAs'],
);

$offers = ['a' => ['@type' => 'Offer', 'price' => 1], 'b' => ['@type' => 'Offer', 'price' => 2]];
$variants = ['a' => ['@type' => 'Product', 'name' => 'A'], 'b' => ['@type' => 'Product', 'name' => 'B']];
jsonLdValueListAssertSame('unpacked string keys do not reach Product offers', array_values($offers), (new ProductJsonLdBuilder())->setOffers(...$offers)->toArray()['offers']);
jsonLdValueListAssertSame('unpacked string keys do not reach AggregateOffer offers', array_values($offers), (new AggregateOfferJsonLdBuilder())->setOffers(...$offers)->toArray()['offers']);
jsonLdValueListAssertSame('unpacked string keys do not reach ProductGroup variants', array_values($variants), (new ProductGroupJsonLdBuilder())->setHasVariant(...$variants)->toArray()['hasVariant']);

echo "JSON-LD value list tests passed ({$checkedSetters} setters).\n";
