<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use Maatify\Seo\JsonLd\Builder\AbstractJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\AggregateRatingJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\ArticleJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\CollectionPageJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\DiscussionForumPostingJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\FAQPageJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\HowToJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\ItemListJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\JobPostingJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\JsonLdBuilderInterface;
use Maatify\Seo\JsonLd\Builder\MovieJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\OrganizationJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\PersonJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\ReviewJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\WebPageJsonLdBuilder;
use Maatify\Seo\JsonLd\Exception\JsonLdBuildException;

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

// 5. A schema that contains itself has no JSON form, so the output fails with an exception that the application can catch.
/** A builder of another package can return its nested builders as they are. */
$newPlainBuilder = static fn(): JsonLdBuilderInterface => new class implements JsonLdBuilderInterface {
    /** @var array<string, mixed> */
    private array $schema = ['@type' => 'Thing'];

    public function set(string $key, mixed $value): static
    {
        $this->schema[$key] = $value;

        return $this;
    }

    public function remove(string $key): static
    {
        unset($this->schema[$key]);

        return $this;
    }

    public function has(string $key): bool
    {
        return isset($this->schema[$key]);
    }

    public function get(string $key): mixed
    {
        return $this->schema[$key] ?? null;
    }

    public function toArray(): array
    {
        return $this->schema;
    }

    public function toJson(int $flags = 0): string
    {
        return (string) json_encode($this->schema, $flags);
    }
};
$pair = static function (JsonLdBuilderInterface $first, JsonLdBuilderInterface $second): JsonLdBuilderInterface {
    $first->set('knows', [$second]);
    $second->set('knows', ['@type' => 'Person', 'knows' => $first]);

    return $first;
};
// The array comes from a function, because PHP reports a reference as a plain value after its other variables are gone.
$selfArray = static function (string $key): array {
    $node = ['name' => 'x'];
    $node[$key] = [&$node];

    return $node;
};
$selfContainer = static function (): array {
    $container = ['@set' => []];
    $container['@set'][] = &$container;

    return $container;
};
$bigSelfArray = static function (): array {
    $node = array_fill_keys(range(1, 20000), 'x') + ['name' => 'x'];
    $node['knows'] = &$node;

    return $node;
};
$changedOutput = new class ($selfArray('knows')) extends AbstractJsonLdBuilder {
    /** @param array<string, mixed> $extra */
    public function __construct(private array $extra)
    {
        parent::__construct();
    }

    public function toArray(): array
    {
        return parent::toArray() + $this->extra;
    }
};
$self = $newJane();
$cycles = [
    'a builder in itself' => static fn(): JsonLdBuilderInterface => $self->set('knows', $self),
    'two builders' => static fn(): JsonLdBuilderInterface => $pair($newJane(), $newJane()),
    'three builders' => static fn(): JsonLdBuilderInterface => $newJane()->set('knows', $pair($newJane(), $newJane())),
    'two builders of another package' => static fn(): JsonLdBuilderInterface => $newJane()->set('knows', $pair($newPlainBuilder(), $newPlainBuilder())),
    'a builder and one of another package' => static fn(): JsonLdBuilderInterface => $pair($newJane(), $newPlainBuilder()),
    'an array in itself' => static fn(): JsonLdBuilderInterface => $newJane()->set('knows', $selfArray('knows')),
    'an array of a builder of another package' => static fn(): JsonLdBuilderInterface => $newJane()->set('knows', $newPlainBuilder()->set('knows', $selfArray('knows'))),
    'a builder that adds such an array to its output' => static fn(): JsonLdBuilderInterface => $newJane()->set('knows', $changedOutput),
    'a container in itself' => static fn(): JsonLdBuilderInterface => (new JobPostingJsonLdBuilder())->setJobLocation($selfContainer()),
    'a comment in itself' => static fn(): JsonLdBuilderInterface => (new DiscussionForumPostingJsonLdBuilder())->setComment($selfArray('comment')),
];
foreach ($cycles as $label => $build) {
    foreach (['toArray', 'toJson'] as $output) {
        $message = null;
        try {
            $build()->{$output}();
        } catch (JsonLdBuildException $exception) {
            $message = $exception->getMessage();
        }
        jsonLdNestedBuilderAssertSame("{$output}() with {$label}", 'A JSON-LD schema cannot contain itself, or have more than 512 levels. To point back to a node, use {"@id": "..."}.', $message);
    }
}
memory_reset_peak_usage();
$before = memory_get_usage();
try {
    $newJane()->set('knows', $bigSelfArray())->toArray();
    $failed = false;
} catch (JsonLdBuildException) {
    $failed = true;
}
jsonLdNestedBuilderAssertSame('a big array in itself fails without a copy for each level', [true, true], [$failed, memory_get_peak_usage() - $before < 20_000_000]);
$self->remove('knows');
jsonLdNestedBuilderAssertSame('a builder works again after the cycle is removed', [$jane, [$jane, $jane]], [$self->toArray() === ['@context' => 'https://schema.org'] + $jane ? $jane : $self->toArray(), $newJane()->set('knows', [$self, $self])->toArray()['knows']]);
ini_set('xdebug.max_nesting_level', '5000');
foreach ([512 => true, 513 => false] as $levels => $works) {
    $deep = ['@type' => 'Person'];
    for ($level = 2; $level < $levels; ++$level) {
        $deep = ['@type' => 'Person', 'knows' => $deep];
    }
    try {
        $json = (new PersonJsonLdBuilder())->set('knows', $deep)->toJson() !== '';
    } catch (JsonLdBuildException) {
        $json = false;
    }
    jsonLdNestedBuilderAssertSame("a builder with {$levels} levels", $works, $json);
}

echo "JSON-LD nested builder tests passed.\n";
