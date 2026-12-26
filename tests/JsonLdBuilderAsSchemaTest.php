<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use Maatify\Seo\Exception\SeoInvalidArgumentException;
use Maatify\Seo\JsonLd\Builder\JsonLdBuilderInterface;
use Maatify\Seo\JsonLd\Builder\JsonLdBuilderTrait;
use Maatify\Seo\JsonLd\Builder\OrganizationJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\ProductJsonLdBuilder;
use Maatify\Seo\JsonLd\DTO\JsonLdSchemaDTO;
use Maatify\Seo\JsonLd\Exception\JsonLdBuildException;
use Maatify\Seo\JsonLd\Mapper\JsonLdScriptRenderer;
use Maatify\Seo\JsonLd\Service\SchemaGeneratorService;
use Maatify\Seo\Metadata\DTO\MetaTagsDTO;
use Maatify\Seo\Page\Builder\FluentSeoBuilder;
use Maatify\Seo\Page\Command\RenderSeoPageCommand;
use Maatify\Seo\Page\Factory\SeoPagePresetFactory;
use Maatify\Seo\Page\Mapper\SeoHeadHtmlRenderer;

/*
 * Every place that takes a schema gives the same output for a builder as for the array of that builder.
 */

function builderAsSchemaAssertSame(string $label, mixed $expected, mixed $actual): void
{
    if ($expected !== $actual) {
        fwrite(STDERR, "Assertion failed: {$label}\nExpected:\n" . var_export($expected, true) . "\nActual:\n" . var_export($actual, true) . "\n");
        exit(1);
    }
}

/** @param class-string<\Throwable> $class */
function builderAsSchemaAssertThrows(string $label, string $class, callable $callback): void
{
    try {
        $callback();
    } catch (\Throwable $exception) {
        builderAsSchemaAssertSame($label, $class, $exception::class);

        return;
    }

    fwrite(STDERR, "Assertion failed: {$label}\nExpected {$class}.\n");
    exit(1);
}

$brand = (new OrganizationJsonLdBuilder())->setName('Acme');
$product = (new ProductJsonLdBuilder())->setName('Mug')->set('manufacturer', $brand);
$array = $product->toArray();

/** A builder of another package, which implements only the interface. */
$otherBuilder = new class implements JsonLdBuilderInterface {
    use JsonLdBuilderTrait;
};
$otherBuilder->set('@type', 'Thing')->set('name', 'Other');

// 1. The renderers.
$renderer = new JsonLdScriptRenderer();
builderAsSchemaAssertSame('script renderer, one builder', $renderer->render($array), $renderer->render($product));
builderAsSchemaAssertSame('script renderer, list', $renderer->render([$array, $otherBuilder->toArray()]), $renderer->render([$product, $otherBuilder]));
builderAsSchemaAssertSame('script renderer, interface only', $renderer->render($otherBuilder->toArray()), $renderer->render($otherBuilder));
builderAsSchemaAssertSame('script renderer, empty builder', '', $renderer->render([new class implements JsonLdBuilderInterface {
    use JsonLdBuilderTrait;
}]));
$meta = new MetaTagsDTO('Mug', null, null);
$head = new SeoHeadHtmlRenderer();
builderAsSchemaAssertSame('head renderer', $head->render($meta, [$array]), $head->render($meta, [$product]));

// 2. The fluent builder reads the schema at the call.
$fluent = static fn(): FluentSeoBuilder => (new FluentSeoBuilder())->title('Mug');
$changing = (new ProductJsonLdBuilder())->setName('Mug')->set('manufacturer', $brand);
$page = $fluent()->schema($changing);
$changing->setName('Changed');
builderAsSchemaAssertSame('schema()', $fluent()->schema($array)->render(), $page->render());
builderAsSchemaAssertSame(
    'schemas() with mixed values',
    $fluent()->schemas([$array, $array, $otherBuilder->toArray()])->render(),
    $fluent()->schemas([$product, new JsonLdSchemaDTO($array), $otherBuilder])->render(),
);
builderAsSchemaAssertThrows('empty builder', SeoInvalidArgumentException::class, static fn() => $fluent()->schema(new class implements JsonLdBuilderInterface {
    use JsonLdBuilderTrait;
}));

// 3. The presets and the page service.
$preset = static fn(mixed $schema): string => SeoPagePresetFactory::generic('Mug', null, ['extraSchemas' => [$schema]])->html;
builderAsSchemaAssertSame('extraSchemas', $preset($array), $preset($product));
$command = new RenderSeoPageCommand('product', '1', 1, 'Mug', null, schemas: [$product]);
$generator = new SchemaGeneratorService();
builderAsSchemaAssertSame('page command keeps the builder', [$product], $command->schemas);
builderAsSchemaAssertSame('schema graph', $generator->generateGraph([new JsonLdSchemaDTO($array)])->jsonSerialize(), $generator->generateGraph([$product])->jsonSerialize());

// 4. json_encode() writes the schema, and a cycle still gives an exception.
builderAsSchemaAssertSame('json_encode()', $product->toJson(), json_encode($product, JSON_THROW_ON_ERROR));
$cycle = new ProductJsonLdBuilder();
$cycle->set('isRelatedTo', $cycle);
builderAsSchemaAssertThrows('a cycle in schema()', JsonLdBuildException::class, static fn() => $fluent()->schema($cycle));
builderAsSchemaAssertThrows('a cycle in the renderer', JsonLdBuildException::class, static fn() => $renderer->render($cycle));

echo "JSON-LD builder as schema tests passed\n";
