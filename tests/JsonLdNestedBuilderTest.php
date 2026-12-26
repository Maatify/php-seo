<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use Maatify\Seo\JsonLd\Builder\AggregateRatingJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\ArticleJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\CollectionPageJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\FAQPageJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\HowToJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\ItemListJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\JsonLdBuilderInterface;
use Maatify\Seo\JsonLd\Builder\MovieJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\OrganizationJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\PersonJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\ReviewJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\WebPageJsonLdBuilder;

function jsonLdNestedBuilderAssertSame(string $label, mixed $expected, mixed $actual): void
{
    if ($expected !== $actual) {
        fwrite(STDERR, "Assertion failed: {$label}\nExpected:\n" . var_export($expected, true) . "\nActual:\n" . var_export($actual, true) . "\n");
        exit(1);
    }
}

$jane = ['@type' => 'Person', 'name' => 'Jane'];
$newJane = static fn(): PersonJsonLdBuilder => (new PersonJsonLdBuilder())->setName('Jane');

// 1. Every setter that accepts a builder outputs it as a nested node without its own @context.
$checked = 0;
foreach (glob(__DIR__ . '/../src/JsonLd/Builder/*JsonLdBuilder.php') ?: [] as $file) {
    $class = 'Maatify\\Seo\\JsonLd\\Builder\\' . basename($file, '.php');
    if (!class_exists($class) || !is_subclass_of($class, JsonLdBuilderInterface::class) || (new ReflectionClass($class))->isAbstract()) {
        continue;
    }

    foreach ((new ReflectionClass($class))->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
        preg_match_all('/@param\s+(.+?)\s+\$(\w+)/', (string) $method->getDocComment(), $documented, PREG_SET_ORDER);
        foreach ($documented as [, $type, $name]) {
            $acceptsNode = str_contains($type, 'array<string, mixed>');
            jsonLdNestedBuilderAssertSame("{$class}::{$method->getName()} \${$name} accepts a builder where it accepts a node", $acceptsNode, $acceptsNode && str_contains($type, 'JsonLdBuilderInterface'));
        }

        $first = $method->getParameters()[0] ?? null;
        $takesBuilder = $first !== null && str_contains((string) $first->getType(), 'JsonLdBuilderInterface');
        $takesBuilderList = !$takesBuilder && str_contains($documented[0][1] ?? '', 'JsonLdBuilderInterface') && $documented[0][2] === $first?->getName();
        if ((!$takesBuilder && !$takesBuilderList) || $method->getNumberOfRequiredParameters() > 1) {
            continue;
        }

        $builder = new $class();
        $method->invoke($builder, $takesBuilder ? $newJane() : [$newJane()]);
        $json = $builder->toJson();
        jsonLdNestedBuilderAssertSame("{$class}::{$method->getName()} nests the builder", 1, substr_count($json, '{"@type":"Person","name":"Jane"}'));
        jsonLdNestedBuilderAssertSame("{$class}::{$method->getName()} outputs one @context", 1, substr_count($json, '"@context"'));
        $checked++;
    }
}
jsonLdNestedBuilderAssertSame('the common nested setters are covered', true, $checked > 100);

// 2. A builder is resolved at output, so later changes to it are visible.
$author = $newJane();
$article = (new ArticleJsonLdBuilder())->setAuthor($author);
$author->setJobTitle('Editor');
jsonLdNestedBuilderAssertSame('a later change is output', $jane + ['jobTitle' => 'Editor'], $article->toArray()['author']);

// 3. List setters accept a mix of values, and add methods keep earlier builders.
jsonLdNestedBuilderAssertSame('mixed actors', [$jane, ['@type' => 'Person', 'name' => 'Sam'], $jane], (new MovieJsonLdBuilder())->setActors([$newJane(), 'Sam'])->addActor($newJane())->toArray()['actor']);
$movie = new MovieJsonLdBuilder();
$movie->set('actor', $newJane());
jsonLdNestedBuilderAssertSame('a single builder stays when an actor is added', [$jane, $jane], $movie->addActor($newJane())->toArray()['actor']);
jsonLdNestedBuilderAssertSame('contact points', [$jane, ['telephone' => '1', '@type' => 'ContactPoint']], (new OrganizationJsonLdBuilder())->setContactPoint($newJane())->addContactPoint(['telephone' => '1'])->toArray()['contactPoint']);
jsonLdNestedBuilderAssertSame('page parts', [['@type' => 'WebPage', 'url' => 'https://example.com/a'], ['@type' => 'WebPage', 'url' => 'https://example.com/b']], (new CollectionPageJsonLdBuilder())->setHasPart(['https://example.com/a'])->addHasPart((new WebPageJsonLdBuilder())->setUrl('https://example.com/b'))->toArray()['hasPart']);
jsonLdNestedBuilderAssertSame('supplies', [$jane, ['@type' => 'HowToSupply', 'name' => 'Glue']], (new HowToJsonLdBuilder())->addSupply($newJane())->addSupply('Glue')->toArray()['supply']);
jsonLdNestedBuilderAssertSame('step image', [['@type' => 'HowToStep', 'name' => 'Cut', 'image' => $jane]], (new HowToJsonLdBuilder())->addStep('Cut', null, null, $newJane())->toArray()['step']);
$howTo = new HowToJsonLdBuilder();
$howTo->set('supply', ['@type' => 'HowToSupply', 'name' => 'Glue', 'image' => $jane]);
jsonLdNestedBuilderAssertSame('a single node stays when a supply is added', [['@type' => 'HowToSupply', 'name' => 'Glue', 'image' => $jane], ['@type' => 'HowToSupply', 'name' => 'Tape']], $howTo->addSupply('Tape')->toArray()['supply']);
jsonLdNestedBuilderAssertSame('questions', [$jane, $jane], (new FAQPageJsonLdBuilder())->setMainEntity([$newJane()])->addQuestionArray($newJane())->toArray()['mainEntity']);
jsonLdNestedBuilderAssertSame('list items', [
    ['@type' => 'ListItem', 'position' => 1, 'item' => $jane],
    ['@type' => 'ListItem', 'position' => 2, 'item' => $jane, 'name' => 'Second'],
], (new ItemListJsonLdBuilder())->setItems([$newJane()])->addItem($newJane(), 'Second')->toArray()['itemListElement']);

// 4. Rating bounds apply to a rating builder without changing it.
$rating = (new AggregateRatingJsonLdBuilder())->setRatingValue(4);
jsonLdNestedBuilderAssertSame('rating bounds', ['@type' => 'AggregateRating', 'ratingValue' => 4, 'bestRating' => 5.0], (new ReviewJsonLdBuilder())->setReviewRating($rating, 5.0)->toArray()['reviewRating']);
jsonLdNestedBuilderAssertSame('the rating builder is unchanged', false, $rating->has('bestRating'));

$noteThing = $newJane();
$reviewWithNotes = (new ReviewJsonLdBuilder())->setPositiveNotes([$noteThing, 'Good']);
$noteThing->setName('Sam');
jsonLdNestedBuilderAssertSame('a builder in the notes is resolved at output', ['@type' => 'ItemList', 'itemListElement' => [
    ['@type' => 'ListItem', 'position' => 1, 'item' => ['@type' => 'Person', 'name' => 'Sam']],
    ['@type' => 'ListItem', 'name' => 'Good', 'position' => 2],
]], $reviewWithNotes->toArray()['positiveNotes']);

echo "JSON-LD nested builder tests passed.\n";
