# Namespace Migration from v1.0.0-rc.2

After `v1.0.0-rc.2`, the package moved its classes to capability-based
namespaces. This is a breaking change for every Host that imports them. There
are no aliases for the old names.

## What to change

1. Replace each old namespace in the table below with the new one. Where the
   last column lists types, the old namespace was split, so match by type name.
2. Search for remaining references to `Maatify\Seo\Shared`, `Maatify\Seo\Admin`,
   `Maatify\Seo\Web`, and `Maatify\Seo\Bootstrap`, including class names stored
   in container configuration or strings.
3. Run static analysis and the Host's own tests.

Class names, method signatures, database schemas, and generated output are the
same, with one exception described next.

## Merged sitemap index DTO

`v1.0.0-rc.2` had two classes named `SitemapIndexEntryDTO`, one under `Shared`
and one under `Web`. They are now the single class
`Maatify\Seo\Sitemap\DTO\SitemapIndexEntryDTO`, accepted by both
`SitemapGeneratorService` and `SitemapIndexXmlStringRenderer`.

For a malformed URL, the former `Shared` class threw
`SeoInvalidArgumentException` with code `SeoErrorCode::INVALID_EMPTY_FIELD`. The
merged class throws the same exception type with code
`SeoErrorCode::INVALID_URL`, as the former `Web` class did.

## Namespace table

`Maatify\Seo\Exception` is unchanged.

| Old namespace | New namespace | Types |
| --- | --- | --- |
| `Maatify\Seo\Admin\DTO` | `Maatify\Seo\MetadataTransfer\DTO` | SeoMetadataExportDTO, SeoMetadataImportResultDTO |
| `Maatify\Seo\Admin\DTO` | `Maatify\Seo\Preview\DTO` | SerpPreviewDTO, SocialPreviewDTO |
| `Maatify\Seo\Admin\Export` | `Maatify\Seo\MetadataTransfer\Service` | All types |
| `Maatify\Seo\Admin\Import` | `Maatify\Seo\MetadataTransfer\Service` | All types |
| `Maatify\Seo\Admin\Preview` | `Maatify\Seo\Preview\Factory` | All types |
| `Maatify\Seo\Admin\Redirect\Command` | `Maatify\Seo\Redirect\Management\Command` | All types |
| `Maatify\Seo\Admin\Redirect\DTO` | `Maatify\Seo\Redirect\Management\DTO` | All types |
| `Maatify\Seo\Admin\Redirect\Service` | `Maatify\Seo\Redirect\Management\Service` | All types |
| `Maatify\Seo\Admin\SeoOverride\Command` | `Maatify\Seo\SeoOverride\Management\Command` | All types |
| `Maatify\Seo\Admin\SeoOverride\DTO` | `Maatify\Seo\SeoOverride\Management\DTO` | All types |
| `Maatify\Seo\Admin\SeoOverride\Service` | `Maatify\Seo\SeoOverride\Management\Service` | All types |
| `Maatify\Seo\Bootstrap` | `Maatify\Seo\Factory` | All types |
| `Maatify\Seo\Shared\Command` | `Maatify\Seo\Metadata\Command` | GenerateMetaTagsCommand |
| `Maatify\Seo\Shared\Command` | `Maatify\Seo\Redirect\Command` | CreateRedirectCommand, UpdateRedirectCommand |
| `Maatify\Seo\Shared\Command\Redirect` | `Maatify\Seo\Redirect\Command` | All types |
| `Maatify\Seo\Shared\Command\SeoOverride` | `Maatify\Seo\SeoOverride\Command` | All types |
| `Maatify\Seo\Shared\Contract` | `Maatify\Seo\Contract` | HostEntityProviderInterface, HostSearchContextInterface, HostUrlGeneratorInterface |
| `Maatify\Seo\Shared\Contract` | `Maatify\Seo\Redirect\Repository` | RedirectRepositoryInterface |
| `Maatify\Seo\Shared\Contract` | `Maatify\Seo\SeoOverride\Repository` | SeoOverrideRepositoryInterface |
| `Maatify\Seo\Shared\DTO` | `Maatify\Seo\Metadata\DTO` | MetaTagsDTO |
| `Maatify\Seo\Shared\DTO` | `Maatify\Seo\Redirect\DTO` | RedirectDTO |
| `Maatify\Seo\Shared\DTO\Redirect` | `Maatify\Seo\Redirect\DTO` | All types |
| `Maatify\Seo\Shared\DTO\Schema` | `Maatify\Seo\JsonLd\DTO` | All types |
| `Maatify\Seo\Shared\DTO\SeoOverride` | `Maatify\Seo\SeoOverride\DTO` | All types |
| `Maatify\Seo\Shared\DTO\Sitemap` | `Maatify\Seo\Sitemap\DTO` | All types |
| `Maatify\Seo\Shared\Infrastructure\Persistence` | `Maatify\Seo\Redirect\Repository\Pdo` | PdoRedirectRepository |
| `Maatify\Seo\Shared\Infrastructure\Persistence` | `Maatify\Seo\SeoOverride\Repository\Pdo` | PdoSeoOverrideRepository |
| `Maatify\Seo\Shared\Service` | `Maatify\Seo\JsonLd\Service` | SchemaGeneratorService |
| `Maatify\Seo\Shared\Service` | `Maatify\Seo\Metadata\Service` | MetaGeneratorService |
| `Maatify\Seo\Shared\Service` | `Maatify\Seo\Redirect\Service` | RedirectCommandService, RedirectManagerService, RedirectQueryService |
| `Maatify\Seo\Shared\Service` | `Maatify\Seo\SeoOverride\Service` | SeoOverrideCommandService, SeoOverrideQueryService |
| `Maatify\Seo\Shared\Service` | `Maatify\Seo\Sitemap\Service` | SitemapGeneratorService |
| `Maatify\Seo\Shared\Service\Internal` | `Maatify\Seo\Hreflang\Mapper` | HreflangTagNormalizer |
| `Maatify\Seo\Shared\Service\Internal` | `Maatify\Seo\Sitemap\Mapper` | SitemapCanonicalXmlWriter |
| `Maatify\Seo\Web\Builder` | `Maatify\Seo\Page\Builder` | All types |
| `Maatify\Seo\Web\DTO` | `Maatify\Seo\Page\DTO` | All types |
| `Maatify\Seo\Web\Hreflang` | `Maatify\Seo\Hreflang\Builder` | HreflangLinkBuilder |
| `Maatify\Seo\Web\Hreflang` | `Maatify\Seo\Hreflang\DTO` | HreflangLinkDTO |
| `Maatify\Seo\Web\Hreflang` | `Maatify\Seo\Hreflang\Mapper` | HreflangLinkRenderer |
| `Maatify\Seo\Web\Indexing` | `Maatify\Seo\Metadata\Builder` | All types |
| `Maatify\Seo\Web\Indexing\SearchConsole` | `Maatify\Seo\SearchConsole\Contract` | SearchConsoleTransportInterface |
| `Maatify\Seo\Web\Indexing\SearchConsole` | `Maatify\Seo\SearchConsole\Service` | SearchConsoleInspectionService |
| `Maatify\Seo\Web\Indexing\SearchConsole\DTO` | `Maatify\Seo\SearchConsole\DTO` | All types |
| `Maatify\Seo\Web\Indexing\SearchConsole\Exception` | `Maatify\Seo\SearchConsole\Exception` | All types |
| `Maatify\Seo\Web\Indexing\SearchConsole\Mapper` | `Maatify\Seo\SearchConsole\Mapper` | All types |
| `Maatify\Seo\Web\JsonLd\Builder` | `Maatify\Seo\JsonLd\Builder` | All other types |
| `Maatify\Seo\Web\JsonLd\Builder` | `Maatify\Seo\JsonLd\Exception` | JsonLdBuildException |
| `Maatify\Seo\Web\JsonLd\Builder\Concerns` | `Maatify\Seo\JsonLd\Builder\Concerns` | All types |
| `Maatify\Seo\Web\MerchantCenter` | `Maatify\Seo\MerchantCenter\Contract` | MerchantCenterTransportInterface |
| `Maatify\Seo\Web\MerchantCenter` | `Maatify\Seo\MerchantCenter\Service` | MerchantCenterDiagnosticsService |
| `Maatify\Seo\Web\MerchantCenter\DTO` | `Maatify\Seo\MerchantCenter\DTO` | All types |
| `Maatify\Seo\Web\MerchantCenter\Exception` | `Maatify\Seo\MerchantCenter\Exception` | All types |
| `Maatify\Seo\Web\MerchantCenter\Mapper` | `Maatify\Seo\MerchantCenter\Mapper` | All types |
| `Maatify\Seo\Web\Page` | `Maatify\Seo\Page\DTO` | SeoPagePresetOutputDTO |
| `Maatify\Seo\Web\Page` | `Maatify\Seo\Page\Factory` | ContentSeoPresetFactory, DomainSeoPresetFactoryHelper, EcommerceSeoPresetFactory, LocalBusinessSeoPresetFactory, SeoPagePresetFactory |
| `Maatify\Seo\Web\Render` | `Maatify\Seo\JsonLd\Mapper` | JsonLdScriptRenderer |
| `Maatify\Seo\Web\Render` | `Maatify\Seo\Metadata\Mapper` | MetaTagsHtmlRenderer, OpenGraphHtmlRenderer, TwitterCardHtmlRenderer |
| `Maatify\Seo\Web\Render` | `Maatify\Seo\Page\Mapper` | SeoHeadHtmlRenderer |
| `Maatify\Seo\Web\Robots` | `Maatify\Seo\Robots\Builder` | MetaRobotsBuilder |
| `Maatify\Seo\Web\Robots` | `Maatify\Seo\Robots\Mapper` | RobotsTxtRenderer |
| `Maatify\Seo\Web\Robots\DTO` | `Maatify\Seo\Robots\DTO` | All types |
| `Maatify\Seo\Web\Schema` | `Maatify\Seo\JsonLd\Adapter\Spatie` | All types |
| `Maatify\Seo\Web\SeoRender\Command` | `Maatify\Seo\Page\Command` | All types |
| `Maatify\Seo\Web\SeoRender\DTO` | `Maatify\Seo\Page\DTO` | All types |
| `Maatify\Seo\Web\SeoRender\Service` | `Maatify\Seo\Page\Service` | All types |
| `Maatify\Seo\Web\Sitemap` | `Maatify\Seo\Sitemap\Mapper` | All types |
| `Maatify\Seo\Web\Sitemap\DTO` | `Maatify\Seo\Sitemap\DTO` | All types |
| `Maatify\Seo\Web\Social` | `Maatify\Seo\Social\Builder` | OpenGraphBuilder, SocialPreviewBuilder, TwitterCardBuilder |
| `Maatify\Seo\Web\Social` | `Maatify\Seo\Social\Factory` | SocialImageFactory |
| `Maatify\Seo\Web\Social` | `Maatify\Seo\Social\ValueObject` | SocialImage, SocialMetaCollection, SocialMetaRenderOutput, SocialMetaTag |
| `Maatify\Seo\Web\Validation` | `Maatify\Seo\Validation\Builder` | SeoValidationBatchReportBuilder, SeoValidationReportBuilder |
| `Maatify\Seo\Web\Validation` | `Maatify\Seo\Validation\Config` | SeoValidationPreset |
| `Maatify\Seo\Web\Validation` | `Maatify\Seo\Validation\Mapper` | SeoValidationBatchReportExporter, SeoValidationReportExporter |
| `Maatify\Seo\Web\Validation` | `Maatify\Seo\Validation\Service` | SeoMetaValidator, SeoValidationScoreCalculator |
| `Maatify\Seo\Web\Validation\DTO` | `Maatify\Seo\Validation\DTO` | All types |
| `Maatify\Seo\Web\Validation\Input` | `Maatify\Seo\Validation\DTO` | All types |
| `Maatify\Seo\Web\Validation\Input\Hreflang` | `Maatify\Seo\Validation\DTO` | All types |
| `Maatify\Seo\Web\Validation\Input\Sitemap` | `Maatify\Seo\Validation\DTO` | All types |
| `Maatify\Seo\Web\Validation\JsonLd` | `Maatify\Seo\Validation\Service` | All types |
| `Maatify\Seo\Web\Validation\Profile` | `Maatify\Seo\Validation\Service` | All types |
| `Maatify\Seo\Web\Validation\Profile\Internal` | `Maatify\Seo\Validation\Service` | All types |
