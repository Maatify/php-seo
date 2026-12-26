<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use Maatify\Seo\MetadataTransfer\DTO\SeoMetadataImportResultDTO;
use Maatify\Seo\Preview\DTO\SerpPreviewDTO;
use Maatify\Seo\Preview\DTO\SocialPreviewDTO;
use Maatify\Seo\MetadataTransfer\Service\SeoMetadataExporter;
use Maatify\Seo\MetadataTransfer\Service\SeoMetadataImporter;
use Maatify\Seo\Preview\Factory\SerpPreviewFactory;
use Maatify\Seo\Preview\Factory\SocialPreviewFactory;
use Maatify\Seo\Metadata\DTO\MetaTagsDTO;
use Maatify\Seo\Redirect\Command\CreateRedirectCommand;
use Maatify\Seo\Redirect\Command\UpdateRedirectCommand;
use Maatify\Seo\Redirect\DTO\RedirectDTO;
use Maatify\Seo\Redirect\Repository\RedirectRepositoryInterface;
use Maatify\Seo\SeoOverride\DTO\SeoOverrideDTO;
use Maatify\Seo\Page\DTO\SeoPagePresetOutputDTO;

final class Batch2TestFailureCounter
{
    public static int $count = 0;
}
function ok(bool $value, string $message): void
{
    if (!$value) {
        Batch2TestFailureCounter::$count++;
        echo "FAIL: $message\n";
    }
}
function same(mixed $expected, mixed $actual, string $message): void
{
    ok($expected === $actual, $message);
}

echo "Running Batch 2 Admin Previews & Migrations Tests...\n\n";

$serp = new SerpPreviewDTO('Title', 'Description', 'https://example.com/a', 'example.com/a', 'index,follow', ['note'], 90, 'ok');
same('Title', $serp->toArray()['title'], 'SERP DTO serializes title');
same('example.com/a', $serp->jsonSerialize()['display_url'], 'SERP DTO serializes display URL');

$social = new SocialPreviewDTO('Title', 'Description', 'https://example.com/i.jpg', 'https://example.com/a', 'article', 'Example', 'summary_large_image', ['note']);
same('https://example.com/i.jpg', $social->toArray()['image_url'], 'Social DTO serializes image URL');
same('summary_large_image', $social->jsonSerialize()['twitter_card'], 'Social DTO serializes Twitter card');

$meta = new MetaTagsDTO('Preset Title', 'Preset Description', 'https://example.com/preset', 'index, follow', openGraphTitle: 'OG Title', openGraphUrl: 'https://example.com/og', openGraphType: 'article', openGraphImage: 'https://example.com/og.jpg', twitterCard: 'summary_large_image');
$preset = new SeoPagePresetOutputDTO($meta, 'https://example.com/preset', 'index, follow');
foreach ([
    'https://example.com/مقال/فستان?q=1#x' => 'example.com/مقال/فستان',
    'https://مثال.example/صفحة' => 'مثال.example/صفحة',
    'https://user@example.com:8443/a' => 'example.com/a',
    'https://example.com?q=1' => 'example.com',
    'https://[::1]:8080/a' => '[::1]/a',
    'ftp://example.com/a' => 'example.com/a',
    '/relative/مقال' => '/relative/مقال',
    'https:///a' => 'https:///a',
] as $previewUrl => $expectedDisplayUrl) {
    same($expectedDisplayUrl, SerpPreviewFactory::fromArray(['title' => 'Title', 'url' => $previewUrl])->displayUrl, "SERP display URL of {$previewUrl}");
}
same('example.com/preset', SerpPreviewFactory::fromPreset($preset)->displayUrl, 'SERP factory builds from SeoPagePresetOutputDTO');
same('OG Title', SocialPreviewFactory::fromPreset($preset, 'Example')->title, 'Social factory builds from SeoPagePresetOutputDTO');

$exporter = new SeoMetadataExporter();
$export = $exporter->export(
    [new SeoOverrideDTO(1, 'product', '10', 1, 'Meta', 'Desc', '2026-01-01', '2026-01-01', null)],
    [new RedirectDTO(1, 'product', 1, 'old', 'product', '10', 301, '2026-01-01', null)],
);
same('2.0', $export->toArray()['schema_version'], 'Exporter produces the current versioned output');
same(1, count($export->toArray()['data']['redirects']), 'Exporter includes redirects');
same(['seo_overrides', 'redirects'], array_keys($export->toArray()['data']), 'Exporter includes only SEO overrides and redirects');
$json = $exporter->toJson($export);
ok(json_decode($json, true) !== null, 'Exporter JSON output is valid');

$importer = new SeoMetadataImporter();
$bad = $importer->importArray(['schema_version' => 'bad']);
ok($bad->failed > 0 && $bad->errors !== [], 'Importer validates malformed payloads');
$dryRun = $importer->importArray($export->toArray(), true);
same(2, $dryRun->created, 'Importer dry-run counts only SEO override and redirect rows');
same(true, $dryRun->dryRun, 'Importer dry-run flag is preserved');

$redirectRepository = new class implements RedirectRepositoryInterface {
    public int $creates = 0;
    public function create(CreateRedirectCommand $command): int
    {
        return ++$this->creates;
    }
    public function update(UpdateRedirectCommand $command): bool
    {
        return false;
    }
    public function findById(int $id): ?RedirectDTO
    {
        return null;
    }
    public function findActiveByRequestedSlug(string $entityType, int $languageId, string $requestedSlug): ?RedirectDTO
    {
        return null;
    }
    public function findByEntity(string $entityType, ?int $languageId = null, bool $includeDeleted = false): array
    {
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
};
$redirectRow = ['entity_type' => 'product', 'language_id' => 1, 'requested_slug' => 'old', 'target_entity_type' => 'product', 'target_entity_id' => '10', 'http_status' => 301];
$redirectPayload = ['schema_version' => '2.0', 'data' => ['seo_overrides' => [], 'redirects' => [
    ['http_status' => 308] + $redirectRow,
    ['http_status' => 307] + $redirectRow,
    ['target_entity_id' => null] + $redirectRow,
    ['target_entity_type' => null, 'target_entity_id' => null, 'http_status' => 410] + $redirectRow,
    $redirectRow,
]]];
$redirectImporter = new SeoMetadataImporter(redirectRepository: $redirectRepository);
$redirectDryRun = $redirectImporter->importArray($redirectPayload, true);
same(0, $redirectRepository->creates, 'Importer dry-run writes nothing');
$redirectImport = $redirectImporter->importArray($redirectPayload);
same(3, $redirectRepository->creates, 'Importer writes only the accepted redirects');
same([3, 2], [$redirectDryRun->created, $redirectDryRun->failed], 'Importer dry-run rejects a 308 redirect and a 301 redirect without a target');
same([$redirectImport->created, $redirectImport->failed, $redirectImport->errors], [$redirectDryRun->created, $redirectDryRun->failed, $redirectDryRun->errors], 'Importer dry-run reports the same rows as the import');
$result = new SeoMetadataImportResultDTO(1, 2, 3, 4, ['err'], true);
same(2, $result->toArray()['updated'], 'Import result DTO serializes updated count');

$source = file_get_contents(__DIR__ . '/../src/MetadataTransfer/Service/SeoMetadataExporter.php') . file_get_contents(__DIR__ . '/../src/MetadataTransfer/Service/SeoMetadataImporter.php');
ok(testRuntimeIsString($source) && !str_contains($source, 'Illuminate\\') && !str_contains($source, 'Symfony\\') && !str_contains($source, 'Response'), 'Admin migration helpers have no framework/HTTP coupling strings');

echo "\n";
if (Batch2TestFailureCounter::$count > 0) {
    echo "FAILED with " . Batch2TestFailureCounter::$count . " errors.\n";
    exit(1);
}
echo "SUCCESS: All tests passed.\n";
exit(0);
