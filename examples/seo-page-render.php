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

use Maatify\Seo\SeoOverride\Command\CreateSeoOverrideCommand;
use Maatify\Seo\SeoOverride\Command\UpdateSeoOverrideCommand;
use Maatify\Seo\Contract\HostUrlGeneratorInterface;
use Maatify\Seo\SeoOverride\Repository\SeoOverrideRepositoryInterface;
use Maatify\Seo\SeoOverride\DTO\SeoOverrideDTO;
use Maatify\Seo\JsonLd\DTO\JsonLdSchemaDTO;
use Maatify\Seo\JsonLd\DTO\WebPageSchemaDTO;
use Maatify\Seo\Metadata\Service\MetaGeneratorService;
use Maatify\Seo\JsonLd\Service\SchemaGeneratorService;
use Maatify\Seo\SeoOverride\Service\SeoOverrideQueryService;
use Maatify\Seo\Page\Command\RenderSeoPageCommand;
use Maatify\Seo\Page\Service\SeoPageRenderService;
use Maatify\Seo\JsonLd\Builder\ProductJsonLdBuilder;
use Maatify\Seo\Page\Mapper\SeoHeadHtmlRenderer;

final class EmptySeoOverrideRepository implements SeoOverrideRepositoryInterface
{
    public function create(CreateSeoOverrideCommand $command): int
    {
        return 1;
    }

    public function update(UpdateSeoOverrideCommand $command): bool
    {
        return false;
    }

    public function findById(int $id): ?SeoOverrideDTO
    {
        return null;
    }

    public function findActiveForEntity(string $entityType, string $entityId, int $languageId): ?SeoOverrideDTO
    {
        return null;
    }

    /** @return list<SeoOverrideDTO> */
    public function findByEntity(
        string $entityType,
        string $entityId,
        ?int $languageId = null,
        bool $includeDeleted = false,
    ): array {
        return [];
    }

    public function softDelete(int $id): bool
    {
        return false;
    }

    public function hardDelete(int $id): bool
    {
        return false;
    }
}

final class ExampleHostUrlGenerator implements HostUrlGeneratorInterface
{
    public function generateEntityUrl(string $entityType, string $entityId, int $languageId, ?string $slug): string
    {
        $language = $languageId === 1 ? 'en' : 'lang-' . $languageId;
        $resolvedSlug = $slug ?? $entityId;

        return 'https://example.com/' . $language . '/' . rawurlencode($entityType) . '/' . rawurlencode($resolvedSlug);
    }

    public function generateHomeUrl(int $languageId): string
    {
        $language = $languageId === 1 ? 'en' : 'lang-' . $languageId;

        return 'https://example.com/' . $language;
    }
}

function printSection(string $title, mixed $value): void
{
    echo "\n==============================\n";
    echo $title . "\n";
    echo "==============================\n";

    $encoded = json_encode($value, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    if ($encoded === false) {
        throw new RuntimeException('Unable to encode example output.');
    }

    echo $encoded . "\n";
}

$overrideQueryService = new SeoOverrideQueryService(new EmptySeoOverrideRepository());
$metaGeneratorService = new MetaGeneratorService($overrideQueryService, new ExampleHostUrlGenerator());
$schemaGeneratorService = new SchemaGeneratorService();
$seoPageRenderService = new SeoPageRenderService($metaGeneratorService, $schemaGeneratorService);
$productBuilder = (new ProductJsonLdBuilder())->setName('Example Product');
$productSchema = new JsonLdSchemaDTO($productBuilder->toArray());

$command = new RenderSeoPageCommand(
    entityType: 'page',
    entityId: '42',
    languageId: 1,
    defaultTitle: 'About Example.com',
    defaultDescription: 'Learn how Example.com helps teams publish discoverable content.',
    slug: 'about',
    robots: 'index,follow',
    schemas: [
        $productSchema,
        new WebPageSchemaDTO(
            name: 'About Example.com',
            url: 'https://example.com/en/page/about',
            description: 'Learn how Example.com helps teams publish discoverable content.',
        ),
    ],
);

$payload = $seoPageRenderService->render($command);
$headHtml = (new SeoHeadHtmlRenderer())->renderPayload($payload);

echo "SEO page render orchestration\n";
echo "RenderSeoPageCommand -> SeoPageRenderService -> SeoPagePayloadDTO\n";
printSection('Meta tags / result', $payload->metaTags);
printSection('Schemas / JSON-LD graph', $payload->schemas);
printSection('SeoPagePayloadDTO sections', $payload);
printSection('Rendered head HTML', $headHtml);
