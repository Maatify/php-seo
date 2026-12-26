# Maatify SEO — Package Reference

This document describes the current repository/package contract for Maatify SEO. It is derived from the current Composer metadata, runtime source, shipped schemas, maintained tests, and CI configuration. It is the single canonical human-readable package reference; it does not establish external Packagist publication, a Stable release, or release readiness.

## Package identity and requirements

- Composer package: **maatify/php-seo**
- PHP: **^8.2**
- Runtime requirements: **ext-ctype**, **ext-filter**, **ext-json**, **ext-pdo**, **ext-xmlwriter**, and **maatify/exceptions ^1.0**
- Optional integration: **spatie/schema-org**, suggested for adapting Spatie schema objects
- PSR-4 namespace prefix `Maatify\Seo\` maps to `src/`

The package is standalone and framework-neutral. It has no Laravel, Symfony, Slim, or PHP-DI dependency. It computes SEO values and returns DTOs, arrays, HTML/XML strings, or typed results. It does not own host controllers, routes, HTTP requests or responses, templates, credentials, or application data.

## Architecture boundaries

```text
Source Topology: Multi Capability

Capabilities:
- Metadata
- SeoOverride
- MetadataTransfer
- Redirect
- Page
- Preview
- Social
- Hreflang
- Robots
- Sitemap
- JsonLd
- Validation
- SearchConsole
- MerchantCenter
```

Each capability is a directory under `src/`, divided by responsibility: for example, `src/Redirect/Repository/Pdo/` or `src/Sitemap/DTO/`. The `Management/` directory inside Redirect and SeoOverride holds their host-facing admin commands, DTOs, and services.

| Capability | Owns | Uses |
| --- | --- | --- |
| Metadata | Page meta tags, canonical URLs, and their HTML output | SeoOverride |
| SeoOverride | Stored per-entity overrides | — |
| MetadataTransfer | Import and export of overrides and redirects | SeoOverride, Redirect |
| Redirect | Stored redirects and redirect decisions | — |
| Page | Page presets, the fluent builder, head rendering, and the page payload | Metadata, JsonLd, Redirect, Robots, Sitemap, Social |
| Preview | Search-result and social previews | Metadata, Page |
| Social | Open Graph and Twitter Card builders | — |
| Hreflang | Hreflang links and tag normalization | — |
| Robots | Robots meta values and robots.txt output | — |
| Sitemap | Sitemap DTOs, generation, and XML output | Hreflang |
| JsonLd | Schema DTOs, JSON-LD builders, and script output | — |
| Validation | SEO, protocol, and Google profile validation and reports | Hreflang, Sitemap |
| SearchConsole | Search Console URL Inspection mapping | — |
| MerchantCenter | Merchant Center diagnostics mapping | — |

Four responsibilities are package-wide and sit directly under `src/`: `Common/` for the HTTP URL rule, encoding, and comparison, the PDO error mode check, and the Google API error reader that several capabilities share, `Contract/` for Host integration ports, `Exception/` for the SEO exception families and error codes, and `Factory/` for the framework-neutral service bindings. Any capability may use `Common/`, `Contract/`, and `Exception/`.

**SeoBindings** supplies reusable service maps for shared, admin, web, or combined bindings. The host supplies a configured PDO instance and may supply HostUrlGeneratorInterface; a host container can adapt the maps to its own resolution mechanism. This does not couple the package to a specific container.

Services, builders, and renderers return values for the host to use. The host decides how to route requests, emit HTTP responses, render templates, deliver files, and integrate its own entities and application lifecycle.

## Persistence contract

The host supplies a configured **PDO**. It must use `PDO::ERRMODE_EXCEPTION`, the default since PHP 8.0; the repositories throw SeoConfigurationException otherwise. The package ships concrete **PdoRedirectRepository** and **PdoSeoOverrideRepository** implementations in **Maatify\Seo\Redirect\Repository\Pdo** and **Maatify\Seo\SeoOverride\Repository\Pdo**, together with package-owned SQL assets:

| Schema asset | Package-owned table |
| --- | --- |
| [schema/maa_seo_redirects.sql](schema/maa_seo_redirects.sql) | maa_seo_redirects |
| [schema/maa_seo_overrides.sql](schema/maa_seo_overrides.sql) | maa_seo_overrides |

These schemas use MySQL semantics, InnoDB, utf8mb4, and utf8mb4_unicode_ci. The repositories operate on these package-owned tables; they do not require Host foreign keys or Host-table joins. Host data remains Host-owned, and the Host does not need to implement a parallel ORM persistence layer. The package uses deleted_at for soft-delete state where applicable; command services expose soft-delete and explicit hard-delete operations.

The SQL files are shipped assets for deployment/integration. The package does not claim that a schema is installed automatically. CI uses mysql:8.4.11 as a reproducibility fixture; this is not the package's minimum supported MySQL product version.

See the [integration guide](docs/guides/INTEGRATION_GUIDE.md) for wiring and schema setup.

## Consumer-facing runtime API inventory

The inventory below is organized by capability and namespace. It lists intended Host integration and consumption types from the current source tree, not every autoloadable implementation detail.

### Bindings, Host contracts, and exceptions

- **Maatify\Seo\Factory**: SeoBindings.
- **Maatify\Seo\Contract**: HostEntityProviderInterface, HostSearchContextInterface, HostUrlGeneratorInterface.
- **Maatify\Seo\Exception**: SeoExceptionInterface, SeoInvalidArgumentException, SeoNotFoundException, SeoConflictException, SeoCodeAlreadyExistsException, SeoConfigurationException, SeoErrorCode.

SeoExceptionInterface extends Throwable. Package exceptions use maatify/exceptions while preserving the existing numeric SEO PHP exception codes through normal getCode() behavior where a numeric SEO code is defined.

The core taxonomy is:

| SEO family | Shared code | Category | Application HTTP status | Safe |
| --- | --- | --- | --- | --- |
| Invalid argument | INVALID_ARGUMENT | VALIDATION | 400 | yes |
| Not found | RESOURCE_NOT_FOUND | NOT_FOUND | 404 | yes |
| Conflict / code already exists | CONFLICT | CONFLICT | 409 | yes |
| Configuration | MAATIFY_ERROR | SYSTEM | 500 | no |

Search Console and Merchant Center exceptions have separate catchable family bases:

- **SearchConsoleException**
  - SearchConsoleInvalidRequestException
  - SearchConsoleMalformedResponseException
  - SearchConsoleTransportException
- **MerchantCenterException**
  - MerchantCenterInvalidRequestException
  - MerchantCenterMalformedResponseException
  - MerchantCenterTransportException

Provider invalid requests map to **INVALID_ARGUMENT / VALIDATION / 400 / safe**. Malformed provider responses and transport failures map to **MAATIFY_ERROR / SYSTEM / 500 / unsafe**. Each transport exception may also expose its provider response code through the readonly httpStatus property. That property is distinct from the shared application getHttpStatus(): a provider HTTP 403 does not by itself become an application HTTP 403.

**JsonLdBuildException** is a SYSTEM / MAATIFY_ERROR / 500 package exception.

### Metadata

- **Maatify\Seo\Metadata\Command**: GenerateMetaTagsCommand.
- **Maatify\Seo\Metadata\DTO**: MetaTagsDTO.
- **Maatify\Seo\Metadata\Service**: MetaGeneratorService.
- **Maatify\Seo\Metadata\Builder**: CanonicalUrlBuilder.
- **Maatify\Seo\Metadata\Mapper**: MetaTagsHtmlRenderer, OpenGraphHtmlRenderer, TwitterCardHtmlRenderer.

### Redirects and SEO overrides

- **Maatify\Seo\Redirect\Command**: CreateRedirectCommand, UpdateRedirectCommand, ResolveRedirectCommand.
- **Maatify\Seo\Redirect\DTO**: RedirectDTO, RedirectDecisionDTO.
- **Maatify\Seo\Redirect\Repository**: RedirectRepositoryInterface, implemented by Pdo\PdoRedirectRepository.
- **Maatify\Seo\Redirect\Service**: RedirectCommandService, RedirectManagerService, RedirectQueryService.
- **Maatify\Seo\SeoOverride\Command**: CreateSeoOverrideCommand, UpdateSeoOverrideCommand.
- **Maatify\Seo\SeoOverride\DTO**: SeoOverrideDTO.
- **Maatify\Seo\SeoOverride\Repository**: SeoOverrideRepositoryInterface, implemented by Pdo\PdoSeoOverrideRepository.
- **Maatify\Seo\SeoOverride\Service**: SeoOverrideCommandService, SeoOverrideQueryService.

The command and query services operate through the repository contracts. Redirect management independently resolves stored redirect decisions and, when configured with command services, records redirect or gone outcomes; URL generation remains a Host integration. SEO overrides are queried by entity and language, and missing active overrides are reported as not found so the metadata service can retain defaults.

### Admin capabilities

- **Maatify\Seo\Redirect\Management\Command**: CreateAdminRedirectCommand, UpdateAdminRedirectCommand.
- **Maatify\Seo\Redirect\Management\DTO**: AdminRedirectDTO.
- **Maatify\Seo\Redirect\Management\Service**: AdminRedirectCommandService, AdminRedirectQueryService.
- **Maatify\Seo\SeoOverride\Management\Command**: CreateSeoOverrideCommand, UpdateSeoOverrideCommand.
- **Maatify\Seo\SeoOverride\Management\DTO**: AdminSeoOverrideDTO.
- **Maatify\Seo\SeoOverride\Management\Service**: AdminSeoOverrideCommandService, AdminSeoOverrideQueryService.
- **Maatify\Seo\MetadataTransfer\DTO**: SeoMetadataExportDTO, SeoMetadataImportResultDTO.
- **Maatify\Seo\MetadataTransfer\Service**: SeoMetadataExporter, SeoMetadataImporter.
- **Maatify\Seo\Preview\DTO**: SerpPreviewDTO, SocialPreviewDTO.
- **Maatify\Seo\Preview\Factory**: SerpPreviewFactory, SocialPreviewFactory.

These types provide admin-oriented domain operations and preview/import/export results. They do not supply an admin UI, controller, or route.

### Page composition

- **Maatify\Seo\Page\Builder**: FluentSeoBuilder.
- **Maatify\Seo\Page\Command**: RenderSeoPageCommand.
- **Maatify\Seo\Page\DTO**: SeoHeadHtmlDTO, SeoPagePayloadDTO, SeoPagePresetOutputDTO.
- **Maatify\Seo\Page\Factory**: SeoPagePresetFactory, EcommerceSeoPresetFactory, ContentSeoPresetFactory, LocalBusinessSeoPresetFactory.
- **Maatify\Seo\Page\Mapper**: SeoHeadHtmlRenderer.
- **Maatify\Seo\Page\Service**: SeoPageRenderService.

### Hreflang

- **Maatify\Seo\Hreflang\Builder**: HreflangLinkBuilder.
- **Maatify\Seo\Hreflang\DTO**: HreflangLinkDTO.
- **Maatify\Seo\Hreflang\Mapper**: HreflangLinkRenderer.

Lexical shape checks or normalization do not prove membership in an ISO registry. The current Hreflang boundary does not imply ISO 639 registry membership; that remains tied to a separately versioned standards-data contract.

### Social metadata

- **Maatify\Seo\Social\Builder**: OpenGraphBuilder, TwitterCardBuilder, SocialPreviewBuilder.
- **Maatify\Seo\Social\Factory**: SocialImageFactory.
- **Maatify\Seo\Social\ValueObject**: SocialMetaTag, SocialMetaCollection, SocialMetaRenderOutput, SocialImage, SocialAudio, SocialVideo.

The package generates Open Graph and Twitter Card compatibility output. Open Graph behavior has been source-reviewed where documented. Twitter/X provider conformance was not source-verified; the presence of builders or renderers does not establish provider conformance.

### Robots and sitemaps

- **Maatify\Seo\Robots\Builder**: MetaRobotsBuilder.
- **Maatify\Seo\Robots\DTO**: RobotsRuleDTO, RobotsTxtDTO.
- **Maatify\Seo\Robots\Mapper**: RobotsTxtRenderer.
- **Maatify\Seo\Sitemap\DTO**: SitemapAlternateUrlDTO, SitemapGenerationResultDTO, SitemapImageDTO, SitemapIndexEntryDTO, SitemapNewsDTO, SitemapUrlDTO, SitemapVideoDTO.
- **Maatify\Seo\Sitemap\Mapper**: SitemapIndexXmlStringRenderer, SitemapXmlStringRenderer.
- **Maatify\Seo\Sitemap\Service**: SitemapGeneratorService.

Rendering produces strings; the Host chooses delivery and response behavior. Sitemap protocol and named Google profile validators are separate from generic generation.

### JSON-LD and Schema.org-oriented generation

- **Maatify\Seo\JsonLd\DTO**: BreadcrumbItemDTO, BreadcrumbListDTO, BreadcrumbSchemaDTO, GenericSchemaDTO, JsonLdSchemaDTO, OrganizationSchemaDTO, ProductSchemaDTO, WebPageSchemaDTO, WebsiteSchemaDTO.
- **Maatify\Seo\JsonLd\Service**: SchemaGeneratorService.
- **Maatify\Seo\JsonLd\Mapper**: JsonLdScriptRenderer.
- **Maatify\Seo\JsonLd\Exception**: JsonLdBuildException.
- **Maatify\Seo\JsonLd\Adapter\Spatie**: SpatieSchemaAdapter. The Spatie dependency is optional and only needed when using this integration.

The **Maatify\Seo\JsonLd\Builder** namespace contains JsonLdBuilderInterface, AbstractJsonLdBuilder, and the concrete builders:

AboutPageJsonLdBuilder, AggregateOfferJsonLdBuilder, AggregateRatingJsonLdBuilder, ArticleJsonLdBuilder, AudioObjectJsonLdBuilder, BookJsonLdBuilder, BreadcrumbJsonLdBuilder, CollectionPageJsonLdBuilder, ContactPageJsonLdBuilder, CourseJsonLdBuilder, DatasetJsonLdBuilder, DiscussionForumPostingJsonLdBuilder, EventJsonLdBuilder, FAQPageJsonLdBuilder, HowToJsonLdBuilder, ImageObjectJsonLdBuilder, ItemListJsonLdBuilder, JobPostingJsonLdBuilder, LocalBusinessJsonLdBuilder, MovieJsonLdBuilder, MusicAlbumJsonLdBuilder, OfferJsonLdBuilder, OrganizationJsonLdBuilder, PersonJsonLdBuilder, ProductGroupJsonLdBuilder, ProductJsonLdBuilder, ProfilePageJsonLdBuilder, QAPageJsonLdBuilder, RecipeJsonLdBuilder, ReviewJsonLdBuilder, SearchResultsPageJsonLdBuilder, ServiceJsonLdBuilder, SoftwareApplicationJsonLdBuilder, VideoObjectJsonLdBuilder, WebPageJsonLdBuilder, and WebSiteJsonLdBuilder.

Builders construct Schema.org-oriented output. Generation does not establish complete Schema.org validation or Google Rich Results or Merchant eligibility.

### SEO validation

- **Maatify\Seo\Validation\Service**: SeoMetaValidator, JsonLdSemanticValidator, SeoValidationScoreCalculator, GoogleCanonicalValidator, GoogleHreflangClusterValidator, GoogleImageSitemapValidator, GoogleNewsSitemapValidator, GoogleRobotsMetaValidator, GoogleRobotsTxtValidator, GoogleSitemapValidator, GoogleVideoSitemapValidator, OpenGraphProtocolValidator, Rfc9309RobotsValidator, SitemapProtocolValidator.
- **Maatify\Seo\Validation\Builder**: SeoValidationReportBuilder, SeoValidationBatchReportBuilder.
- **Maatify\Seo\Validation\Config**: SeoValidationPreset.
- **Maatify\Seo\Validation\Mapper**: SeoValidationReportExporter, SeoValidationBatchReportExporter.
- **Maatify\Seo\Validation\DTO** (results and reports): SeoCompanionDiagnosticDTO, SeoCompanionValidationResultDTO, SeoDiagnosticTargetDTO, SeoValidationBatchReportDTO, SeoValidationContextDTO, SeoValidationIssueDTO, SeoValidationReportDTO, SeoValidationResultDTO, SeoValidationScoreDTO.
- **Maatify\Seo\Validation\DTO** (validation inputs): RobotsMetaValidationInputDTO, RobotsTxtValidationInputDTO, HreflangValidationClusterDTO, HreflangValidationLinkDTO, HreflangValidationPageDTO, SitemapImageValidationInputDTO, SitemapIndexEntryValidationInputDTO, SitemapNewsValidationInputDTO, SitemapUrlValidationInputDTO, SitemapValidationDocumentDTO, SitemapValidationLocationDTO, SitemapVideoValidationInputDTO.

JsonLdSemanticValidator and SeoMetaValidator use structural checks and scoped structural and property-range semantic validation for Product, Offer, AggregateOffer, and ProductGroup. This is not complete Schema.org semantic or lexical proof. In the current URL, Date, DateTime, ItemAvailability, and OfferItemCondition property-range boundaries, non-empty strings remain accepted representations; URL/date grammar, enumeration membership, provider-vocabulary lookup, reachability, and DNS/network checks are not thereby performed. Unknown extension properties and valid out-of-scope types or relationship targets are not rejected solely for being outside the fixed deep-validation catalog.

This layer does not claim complete Schema.org coverage, required-property completeness, or provider eligibility. Google required/recommended properties are not a provider-eligibility profile in this validator. Merchant eligibility remains a separate capability, and a complete provider capability matrix belongs to a separately approved, date-stamped contract.

### External-provider capabilities

**Search Console** types live under **Maatify\Seo\SearchConsole**:

- Service and transport boundary: SearchConsoleInspectionService, SearchConsoleTransportInterface, SearchConsoleResponseMapper.
- Request/transport/result DTOs: SearchConsoleInspectionRequestDTO, SearchConsoleTransportResponseDTO, SearchConsoleInspectionResultDTO, SearchConsoleIndexStatusResultDTO, SearchConsoleRichResultsResultDTO, SearchConsoleRichResultItemDTO, SearchConsoleRichResultIssueDTO, SearchConsoleDetectedItemDTO.
- Exceptions: SearchConsoleException and its invalid-request, malformed-response, and transport subclasses.

This optional boundary maps URL Inspection API results. It is not a live page fetch or a replacement for the Rich Results Test. The Host supplies HTTP and OAuth behavior and credentials; the package transport interface does not make network calls or provide retries, persistence, queues, or scheduling. Missing rich-results data remains null rather than becoming a passing verdict, and unknown provider values are preserved.

**Merchant Center** types live under **Maatify\Seo\MerchantCenter**:

- Service and transport boundary: MerchantCenterDiagnosticsService, MerchantCenterTransportInterface, MerchantCenterResponseMapper.
- Request/transport/result DTOs: MerchantCenterProductRequestDTO, MerchantCenterAggregateRequestDTO, MerchantCenterTransportResponseDTO, MerchantCenterProductStatusResultDTO, MerchantCenterAggregateStatusListResultDTO, MerchantCenterAggregateStatusResultDTO, MerchantCenterAggregateStatisticsDTO, MerchantCenterAggregateIssueDTO, MerchantCenterDestinationStatusDTO, MerchantCenterItemIssueDTO.
- Exceptions: MerchantCenterException and its invalid-request, malformed-response, and transport subclasses.

This boundary maps product and aggregate product-status diagnostics from already-decoded provider response data. The Host supplies HTTP, OAuth, and credential handling. Provider results remain separate from core SEO validation; unknown provider values are preserved, missing values remain null or empty as modeled, except that a missing counter in the aggregate `stats` is `"0"`, and no synthetic overall eligibility verdict is derived. No retry behavior is promised.

**Provider verification status**

The package owns the mapping from decoded Google responses to its DTOs and exceptions, so External Provider Verification applies to both boundaries.

| Boundary | Provider contract | Deterministic verification | Controlled live verification |
| --- | --- | --- | --- |
| Search Console | URL Inspection API v1, `urlInspection.index.inspect` | tests/Phase22SearchConsoleExternalVerificationTest.php and tests/SearchConsoleProviderFixtureTest.php | `MATCH` for the response mapping in three read-only scenarios (2026-12-26) |
| Merchant Center | Merchant API v1, `products.get` and `aggregateProductStatuses.list` | tests/Phase23MerchantCenterEligibilityDiagnosticsTest.php and tests/MerchantCenterProviderFixtureTest.php | `MATCH` for the response mapping of one disapproved product and one empty aggregate list in a test account (2026-12-27); a non-empty aggregate list is outstanding |

- **Fixtures:** The payloads in the Phase22 and Phase23 tests and in the provider examples are classified as `SYNTHETIC_CONTRACT_CASE`. They use placeholder identifiers such as `example.com` and `accounts/123`, and no captured provider response is recorded for them (`contains_real_secrets = false`).
- **Search Console live check (2026-12-26):** Three read-only requests on one Domain property covered an indexed page, a URL unknown to Google, and an indexed page with product rich results. The service and mapper at revision `01b1340` accepted the three response shapes, and no required field was missing. A URL unknown to Google came without `lastCrawlTime`, both canonicals, `crawledAs`, and `referringUrls`, and only the page with rich results had `richResultsResult`. None of the three had `sitemap`. The sanitized responses are in tests/Fixtures/SearchConsole/url-inspection.json, classified as `REAL_PROVIDER_CAPTURE` with their provenance and limits. The requests were sent from Google APIs Explorer, so they prove nothing about a Host transport, error responses, or other rich result types.
- **Merchant Center live check (2026-12-27):** Requests in a Merchant Center test account read one placeholder product without an image, and the aggregate statuses of the account. The service and mapper at revision `1ece81e` accepted both response shapes, and no required field was missing. The product was disapproved in one country: Google left out `approvedCountries` and `pendingCountries`, and one of its two issues came without `attribute`. The product issues had the `resolution` value `merchant_action` in lowercase; the mapper passes this value on unchanged. The aggregate list came back as an empty object, also about 20 minutes after the product was added. The sanitized responses are in tests/Fixtures/MerchantCenter/merchant-api.json, classified as `REAL_PROVIDER_CAPTURE` with their provenance and limits. The requests were sent from Google APIs Explorer, so they prove nothing about a Host transport or a live account.
- **Documentation check (2026-12-25):** The names and JSON types of the fields read by both mappers match the official Google references for the [URL Inspection method](https://developers.google.com/webmaster-tools/v1/urlInspection.index/inspect) and its [result](https://developers.google.com/webmaster-tools/v1/urlInspection.index/UrlInspectionResult), [products](https://developers.google.com/merchant/api/reference/rest/products_v1/accounts.products), [aggregate product statuses](https://developers.google.com/merchant/api/reference/rest/issueresolution_v1/accounts.aggregateProductStatuses), and their [list method](https://developers.google.com/merchant/api/reference/rest/issueresolution_v1/accounts.aggregateProductStatuses/list). This is a documentation comparison, not an observed provider response.
- **Why live verification matters:** The mappers reject a response that lacks a field they require, but the Google references do not say whether every such field is always present. An example is the `items` list of each Search Console detected item. A real response shows whether Google sends them in the scenario it covers; it cannot prove that they are always present. An aggregate status with a zero count is still unobserved: the mapper reads a missing count in `stats` as `"0"`, because JSON APIs based on Protocol Buffers [can omit fields that hold default values](https://protobuf.dev/programming-guides/json/), but it is not confirmed that Google omits it.
- **What stays open:** No aggregate status with `stats` or issues, no page token, and no provider error mapping was checked against a real Merchant Center response. That needs an account whose aggregate statuses are filled, OAuth credentials, and authorization for that account and scenario.

Baseline CI does not call Google. Repeat the affected checks when Google changes one of these contracts or the package changes its mapping.

### Implementation-only details

The runtime contains supporting types that are not presented here as consumer contracts: types marked `@internal` (such as SitemapCanonicalXmlWriter, HreflangTagNormalizer, the validation support classes, and DomainSeoPresetFactoryHelper), the JSON-LD normalization concern, and JsonLdBuilderTrait. The Json-LD interface and abstract/concrete builders are the documented builder extension and consumption surface; implementation traits and helper mechanics are not primary API.

## MetaGeneratorService behavior

**MetaGeneratorService** constructs host-agnostic metadata from Host-provided defaults and active SEO overrides. The detailed [MetaGeneratorService contract](docs/SEO/library/META_GENERATOR_SERVICE_CONTRACT.md) is the current resolved behavior, not an unresolved Phase decision.

- The default title is trimmed. A null or blank trimmed default description becomes null; otherwise the trimmed value is used.
- Active title and description overrides are applied independently. Null or blank trimmed override values do not clear defaults; non-blank values replace only their corresponding default.
- A missing active override represented by SeoNotFoundException leaves defaults in place. Other override lookup failures propagate.
- Canonical precedence is: non-blank explicit command canonical, then the value returned by optional HostUrlGeneratorInterface, then null. An explicit usable canonical short-circuits the Host URL generator. The Host-generated value is returned as supplied; this service does not trim or validate it.
- The service trims robots only; it does not apply additional robots normalization.
- It mirrors final title/description into the current Open Graph and Twitter title/description fields and the final canonical into Open Graph URL and canonical URL. Open Graph type/image and Twitter card/image remain null in this service output.

## Redirects and SEO overrides

Redirect and SEO-override command/query services depend on repository interfaces. The package ships corresponding PDO repositories. Their state is stored in the package-owned tables, with soft-delete-aware queries and explicit hard-delete operations where exposed.

RedirectManagerService resolves the package's redirect decision from a ResolveRedirectCommand and may record permanent (301), temporary (302 or 307), or gone (410) redirect data when the relevant command service is configured. It returns domain results; selecting an HTTP status or emitting a response remains Host work.

Redirect records are independent SEO data: recording or resolving a redirect does not depend on recording a slug change. The Host decides when to create a redirect and applies the returned decision to its HTTP response.

The Host owns entity and route lifecycle, including slug generation, normalization, uniqueness, current values, history, and old-slug lookup. SEO does not require a Slug library or store slug lifecycle data. `HostUrlGeneratorInterface` is an SEO-owned Host port: a Host may use its own routing and data, a framework router, an optional Slug library, or an adapter to generate entity URLs. SEO may pass a Host-provided slug to that port as an input; any connection between SEO and a separate Slug library belongs to the Host or adapter.

SEO override lookup is scoped by entity and language; the resulting active override is consumed field-by-field by MetaGeneratorService. The Host continues to own its entities, identity model, and application data.

## Structured-data, canonical, and provider boundaries

The exact structured-data validation wording is **scoped structural and property-range semantic validation** for Product, Offer, AggregateOffer, and ProductGroup. The implementation does not claim complete Schema.org validation. Lexical acceptance is not proof that a value belongs to a standards registry, enumeration, or provider vocabulary.

Canonical and hreflang generation or lexical validation does not prove ISO 639 registry membership. Standards-data membership is a separately versioned standards-data contract. Provider-specific eligibility is also distinct: Google required/recommended properties and Merchant eligibility are not inferred by generic JSON-LD generation or the scoped semantic validator.

Open Graph behavior is source-reviewed where documented. Twitter/X provider conformance was not source-verified. External-provider capabilities are limited to their typed, documented request/response boundaries; they do not promise network retries or guarantee provider outcomes.

## Verification represented by current CI

The repository's CI configuration includes:

- Standalone verification on PHP 8.2, 8.3, 8.4, and 8.5.
- PHPStan level max over src and tests, dependency resolution, lowest-dependency verification on minimum PHP, strict Composer validation, and platform requirement checks.
- Composer security audit with abandoned-package failures and workflow lint.
- Real MySQL persistence Integration with PHP 8.2/current dependencies, PHP 8.5/current dependencies, and PHP 8.2/lowest dependencies.
- Consumer Verification Harness on PHP 8.2 and PHP 8.5. It installs through a staged Composer path repository, loads the consumer's production autoloader, and runs the MySQL workflow from a separate consumer root.

The staged path repository proves package-consumer behavior; it does not prove external Packagist publication. mysql:8.4.11 is the CI reproducibility fixture, not a minimum-product compatibility claim. The required terminal status is CI Gate. Configured gates alone do not establish that a current workflow run has passed or that the package is Stable or release-ready.

## Further documentation

- [Usage guide](docs/guides/USAGE_GUIDE.md) — feature-oriented examples and output boundaries.
- [Integration guide](docs/guides/INTEGRATION_GUIDE.md) — Host wiring, PDO, and schemas.
- [MetaGeneratorService contract](docs/SEO/library/META_GENERATOR_SERVICE_CONTRACT.md) — resolved override, canonical, and output behavior.
- [Structured data architecture](docs/SEO/library/STRUCTURED_DATA_ARCHITECTURE.md) — JSON-LD composition and scoped validation.
- [CI operations](docs/CI.md) — local commands and configured workflow gates.
