<?php

declare(strict_types=1);

$autoload = __DIR__ . '/../vendor/autoload.php';
if (is_file($autoload)) {
    require $autoload;
} else {
    spl_autoload_register(static function (string $class): void {
        $prefix = 'Maatify\\Seo\\';
        if (!str_starts_with($class, $prefix)) {
            return;
        }

        $path = __DIR__ . '/../src/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
        if (is_file($path)) {
            require $path;
        }
    });
}

use Maatify\Seo\Metadata\DTO\MetaTagsDTO;
use Maatify\Seo\JsonLd\DTO\JsonLdSchemaDTO;
use Maatify\Seo\Sitemap\DTO\SitemapAlternateUrlDTO;
use Maatify\Seo\Sitemap\DTO\SitemapUrlDTO;
use Maatify\Seo\Sitemap\Service\SitemapGeneratorService;
use Maatify\Seo\Page\Builder\FluentSeoBuilder;
use Maatify\Seo\JsonLd\Mapper\JsonLdScriptRenderer;
use Maatify\Seo\Metadata\Mapper\MetaTagsHtmlRenderer;
use Maatify\Seo\Metadata\Mapper\OpenGraphHtmlRenderer;
use Maatify\Seo\Page\Mapper\SeoHeadHtmlRenderer;
use Maatify\Seo\Metadata\Mapper\TwitterCardHtmlRenderer;
use Maatify\Seo\JsonLd\Adapter\Spatie\SpatieSchemaAdapter;
use Maatify\Seo\Page\DTO\SeoPagePayloadDTO;
use Maatify\Seo\Sitemap\Mapper\SitemapXmlStringRenderer;

function printSection(string $title, mixed $output): void
{
    echo "\n==============================\n";
    echo $title . "\n";
    echo "==============================\n";
    if (is_bool($output)) {
        echo ($output ? 'true' : 'false') . "\n";
        return;
    }
    if (is_array($output) || $output instanceof JsonSerializable) {
        echo json_encode($output, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) . "\n";
        return;
    }
    echo (string) $output . "\n";
}

final class ObservableOutputToArraySchema
{
    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return ['@context' => 'https://schema.org', '@type' => 'Article', 'headline' => 'Local toArray schema'];
    }
}

final class ObservableOutputJsonSerializeSchema implements JsonSerializable
{
    /** @return array<string, mixed> */
    public function jsonSerialize(): array
    {
        return ['@context' => 'https://schema.org', '@type' => 'Product', 'name' => 'Local jsonSerialize schema'];
    }
}

final class ObservableOutputScriptSchema
{
    public function toScript(): string
    {
        return '<script type="application/ld+json">{"@context":"https://schema.org","@type":"WebPage","name":"Local toScript schema"}</script>';
    }
}

$metaTags = new MetaTagsDTO(
    title: 'Observable <Output> Showcase',
    description: 'Inspect rendered SEO helpers & DTO output.',
    canonicalUrl: 'https://example.test/output-showcase?source=showcase&name=A&B',
    robots: 'index,follow,max-image-preview:large',
    openGraphTitle: 'OpenGraph <Title> & Showcase',
    openGraphDescription: 'OpenGraph description with "quotes" & symbols.',
    openGraphUrl: 'https://example.test/output-showcase/og?ref=A&B',
    twitterTitle: 'Twitter Card <Title>',
    twitterDescription: 'Twitter description with "quotes" & symbols.',
    openGraphType: 'article',
    openGraphImage: 'https://cdn.example.test/images/output-showcase.png?size=1200x630&v=1',
    twitterCard: 'summary_large_image',
    twitterImage: 'https://cdn.example.test/images/twitter-output-showcase.png?size=1200x600&v=1',
);

$schemaArray = ['@context' => 'https://schema.org', '@type' => 'WebPage', 'name' => 'Observable Output Showcase'];
$schemaDto = new JsonLdSchemaDTO(['@context' => 'https://schema.org', '@type' => 'Organization', 'name' => 'Maatify SEO']);
$schemas = [$schemaArray, $schemaDto];

$metaRenderer = new MetaTagsHtmlRenderer();
printSection('MetaTagsHtmlRenderer::render() title / description / canonical / robots', $metaRenderer->render($metaTags));

$openGraphRenderer = new OpenGraphHtmlRenderer();
printSection('OpenGraphHtmlRenderer::render() og:title / og:description / og:type / og:url / og:image', $openGraphRenderer->render($metaTags));

$twitterRenderer = new TwitterCardHtmlRenderer();
printSection('TwitterCardHtmlRenderer::render() twitter:card / twitter:title / twitter:description / twitter:image', $twitterRenderer->render($metaTags));

$jsonLdRenderer = new JsonLdScriptRenderer();
printSection('JsonLdScriptRenderer::render() from array', $jsonLdRenderer->render($schemaArray));
printSection('JsonLdScriptRenderer::render() from JsonLdSchemaDTO', $jsonLdRenderer->render($schemaDto));

$headRenderer = new SeoHeadHtmlRenderer();
printSection('SeoHeadHtmlRenderer::render()', $headRenderer->render($metaTags, $schemas));
$headDto = $headRenderer->renderDto($metaTags, $schemas);
printSection('SeoHeadHtmlRenderer::renderDto()', $headDto);
$payload = new SeoPagePayloadDTO($metaTags, [$schemaDto]);
if (method_exists($headRenderer, 'renderPayload')) {
    printSection('SeoHeadHtmlRenderer::renderPayload()', $headRenderer->renderPayload($payload));
}
if (method_exists($headRenderer, 'renderPayloadDto')) {
    printSection('SeoHeadHtmlRenderer::renderPayloadDto()', $headRenderer->renderPayloadDto($payload));
}

printSection('SeoHeadHtmlDTO::$metaHtml', $headDto->metaHtml);
printSection('SeoHeadHtmlDTO::$openGraphHtml', $headDto->openGraphHtml);
printSection('SeoHeadHtmlDTO::$twitterCardHtml', $headDto->twitterCardHtml);
printSection('SeoHeadHtmlDTO::$jsonLdHtml', $headDto->jsonLdHtml);
printSection('SeoHeadHtmlDTO::$fullHtml', $headDto->fullHtml);
printSection('SeoHeadHtmlDTO::jsonSerialize() pretty JSON', $headDto->jsonSerialize());

$builder = (new FluentSeoBuilder())
    ->title('Builder Output Showcase')
    ->description('Built through FluentSeoBuilder.')
    ->canonical('https://example.test/builder')
    ->robots('index,follow')
    ->openGraphTitle('Builder OG title')
    ->openGraphDescription('Builder OG description')
    ->openGraphType('website')
    ->openGraphUrl('https://example.test/builder')
    ->openGraphImage('https://cdn.example.test/builder-og.png')
    ->twitterCard('summary_large_image')
    ->twitterTitle('Builder Twitter title')
    ->twitterDescription('Builder Twitter description')
    ->twitterImage('https://cdn.example.test/builder-twitter.png');

printSection('FluentSeoBuilder::schema()', $builder->schema($schemaDto)->render());
printSection('FluentSeoBuilder::schemas()', $builder->schemas([['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'name' => 'Builder breadcrumbs']])->render());
printSection('FluentSeoBuilder::buildMetaTags()', $builder->buildMetaTags());
printSection('FluentSeoBuilder::render()', $builder->render());
printSection('FluentSeoBuilder::renderDto()', $builder->renderDto());
printSection('FluentSeoBuilder::clearSchemas()', $builder->clearSchemas()->render());

$spatieAdapter = new SpatieSchemaAdapter();
if (method_exists($builder, 'spatieSchema')) {
    printSection('FluentSeoBuilder::spatieSchema()', $builder->spatieSchema(new ObservableOutputToArraySchema(), $spatieAdapter)->render());
}

$fakeToArray = new ObservableOutputToArraySchema();
$fakeJsonSerialize = new ObservableOutputJsonSerializeSchema();
$fakeScript = new ObservableOutputScriptSchema();
printSection('SpatieSchemaAdapter::supports() toArray-shaped local object', $spatieAdapter->supports($fakeToArray));
printSection('SpatieSchemaAdapter::supports() jsonSerialize-shaped local object', $spatieAdapter->supports($fakeJsonSerialize));
printSection('SpatieSchemaAdapter::supports() toScript-shaped local object', $spatieAdapter->supports($fakeScript));
printSection('SpatieSchemaAdapter::toJsonLdSchemaDTO() toArray-shaped local object', $spatieAdapter->toJsonLdSchemaDTO($fakeToArray));
printSection('SpatieSchemaAdapter::toJsonLdSchemaDTO() jsonSerialize-shaped local object', $spatieAdapter->toJsonLdSchemaDTO($fakeJsonSerialize));
printSection('SpatieSchemaAdapter::toJsonLdSchemaDTO() toScript-shaped local object', $spatieAdapter->toJsonLdSchemaDTO($fakeScript));
printSection('SpatieSchemaAdapter::toJsonLdSchemaDTOs() local objects', $spatieAdapter->toJsonLdSchemaDTOs([$fakeToArray, $fakeJsonSerialize, $fakeScript]));

$sitemapRenderer = new SitemapXmlStringRenderer();
$sitemapDto = new SitemapUrlDTO('https://example.test/products/output-showcase', '2026-07-01', 'daily', 0.8);
$arrayEntry = ['loc' => 'https://example.test/blog/output-showcase', 'lastmod' => '2026-07-01T12:00:00+00:00', 'changefreq' => 'weekly', 'priority' => '0.6'];
$specialCharsEntry = ['loc' => 'https://example.test/search?q=seo&name=A<B"C', 'lastmod' => null, 'changefreq' => '', 'priority' => null];
$minimalEntry = ['loc' => 'https://example.test/minimal', 'lastmod' => '', 'changefreq' => null, 'priority' => ''];
printSection('SitemapXmlStringRenderer::renderUrlEntry() with SitemapUrlDTO', $sitemapRenderer->renderUrlEntry($sitemapDto));
printSection('SitemapXmlStringRenderer::renderUrlEntry() with array URL entry', $sitemapRenderer->renderUrlEntry($arrayEntry));
printSection('SitemapXmlStringRenderer::renderUrlEntry() with XML special characters escaped', $sitemapRenderer->renderUrlEntry($specialCharsEntry));
printSection('SitemapXmlStringRenderer::renderUrlEntry() with null/empty optional fields omitted', $sitemapRenderer->renderUrlEntry($minimalEntry));
printSection('SitemapXmlStringRenderer::renderUrlSet()', $sitemapRenderer->renderUrlSet([$sitemapDto, $arrayEntry, $specialCharsEntry, $minimalEntry]));

$generatedSitemap = (new SitemapGeneratorService())->generateUrlSitemap([
    new SitemapUrlDTO(
        'https://example.test/generated',
        '2026-07-01',
        'daily',
        1.0,
        [new SitemapAlternateUrlDTO('en', 'https://example.test/en/generated')],
    ),
]);
printSection('SitemapGeneratorService::generateUrlSitemap() comparison DTO', $generatedSitemap);
