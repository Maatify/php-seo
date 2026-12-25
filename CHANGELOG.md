# Changelog

All notable changes to this project will be documented in this file.

## [Unreleased]
- **Changed (breaking):** Moved every class outside `Maatify\Seo\Exception` from the `Shared`, `Admin`, `Web`, and `Bootstrap` namespaces to capability-based namespaces, without aliases. See the [namespace migration guide](docs/guides/NAMESPACE_MIGRATION.md).
- **Changed (breaking):** Merged the two `SitemapIndexEntryDTO` classes into `Maatify\Seo\Sitemap\DTO\SitemapIndexEntryDTO`. A malformed URL now always reports `SeoErrorCode::INVALID_URL`.
- **Fixed:** Updating a redirect or SEO override with its current values no longer throws `SeoNotFoundException`. `RedirectRepositoryInterface::update()` and `SeoOverrideRepositoryInterface::update()` now document that `false` means no active row has the given ID.
- **Fixed:** A robots.txt rule without `allow` or `disallow` paths is now rendered with an empty `Disallow:`, so the next group's rules no longer apply to its user agent. To give several user agents the same rules, repeat the paths in each rule. `RobotsRuleDTO` accepts an empty string as a `disallow` path.
- **Fixed:** `RobotsTxtRenderer` now encodes `#` as `%23` in `allow` and `disallow` paths. Crawlers previously read the rest of the path as a comment, which widened the rule.
- **Fixed:** Sitemap generation now throws `SeoInvalidArgumentException` for text that is not valid UTF-8 or contains characters forbidden in XML 1.0. Previously one such value produced an unreadable sitemap without an error.
- **Fixed:** JSON-LD builder setters that apply a default `@type` now accept a list of values and type each item. Previously a list, such as several job locations or recipe authors, was merged into one malformed object.
- **Fixed:** JSON-LD validation no longer reports `json_ld_missing_type` for nested `@id` references and `@value` objects, and accepts `@graph` with one node object or inside a top-level list.
- **Fixed:** JSON-LD validation no longer reports `json_ld_invalid_relationship` for Schema.org subtypes and other types it does not know, such as `Store` as an offer's seller. `variesBy` accepts `PropertyValue`.
- **Changed (breaking):** Hreflang links, sitemap entries, robots.txt `Sitemap` URLs, and the canonical check now accept only absolute HTTP or HTTPS URLs. `mailto:`, `ftp:`, and other schemes were accepted before. An invalid URL in `SitemapUrlDTO` or `SitemapAlternateUrlDTO` now reports `SeoErrorCode::INVALID_URL` instead of `INVALID_EMPTY_FIELD`.
- **Fixed:** The same URLs may now contain non-ASCII characters and underscores in the host. Sitemap output percent-encodes non-ASCII characters; a sitemap URL with a non-ASCII host must use its Punycode form.
- **Fixed:** Title, description, and video description lengths are now measured in characters instead of bytes, so Arabic and other non-ASCII text no longer gets false "too long" warnings. Short non-ASCII text may now get a "too short" warning that its byte count used to hide.
- **Fixed:** Validation no longer reports `missing_og_image` when the Open Graph image is a list, an array or object with a `url`, or an `og:image:url` value.
- **Fixed:** The `html` of page presets now contains the same social tags as `socialHtml`. It previously left out `og:site_name`, `og:locale`, `twitter:site`, and `twitter:creator`. `socialHtml` and `socialTags` now leave out blank values, as `html` already did.
- **Changed (breaking):** The last breadcrumb may omit its URL, as Google allows. `BreadcrumbItemDTO::$url` is now `?string`, so code that reads it must handle `null`. `BreadcrumbJsonLdBuilder` and the page presets accept a `null` URL for the last item too.
- **Fixed:** Image and news sitemap elements now follow the order that Google's XML schemas require. Any code that compares the exact XML must expect `image:caption` and `image:geo_location` before `image:title`, and `news:access` and `news:genres` before `news:publication_date`.
- **Changed (breaking):** `ContactPageJsonLdBuilder` and `SearchResultsPageJsonLdBuilder` now write contact points, results, and the query under `mainEntity`, as `ContactPoint`, `ItemList`, and `SearchAction`. Schema.org does not define `contactPoint`, `itemListElement`, or `query` for these pages. The contact page preset changes the same way, and a new search page builder no longer starts with an empty `itemListElement`. An entity from `setMainEntity()` stays next to them in a list, and `remove('mainEntity')` removes them all.
- **Fixed:** An import dry run now rejects the rows that the import itself rejects, such as a 302 redirect or a 301 redirect without a target. It previously counted them as created.
- **Changed (breaking):** `MerchantCenterTransportException` and `SearchConsoleTransportException` now return `true` from `isRetryable()` for a provider 429 or 503. Their `getMeta()` now holds the provider HTTP status, error status, and error reason (from `ErrorInfo` or `errors`), without the provider message.
- **Changed (breaking):** `CanonicalUrlBuilder` now keeps the trailing slash of a base URL without a path, puts the query before the fragment, and `toHtml()` returns an empty string when there is no URL. `GoogleCanonicalValidator` now reports a fragment as `canonical_fragment_provider_best_practice`.
- **Changed (breaking):** The robots.txt validators now ignore a comment or tab on a `Sitemap` line and a byte order mark at the start of the file, so valid lines are no longer reported. An unencoded `#` in a `Sitemap` URL starts a comment, so such a URL is no longer reported either. `GoogleRobotsTxtValidator` now also reports lines that it does not know, as `robots_google_line_unknown`, and rules before the first user agent, as `robots_google_rule_before_user_agent`.
- **Changed (breaking):** `GoogleRobotsMetaValidator` no longer reports `none, indexifembedded`, because `none` includes `noindex`. It now also reports unknown rules, invalid values, conflicting rules, and rules that Google no longer uses, such as `noarchive`. `MetaRobotsBuilder` no longer outputs `none` or `all` together with an index or follow rule: `add('none')->noIndex()` gives `noindex, nofollow` instead of `none, noindex`.
- **Changed (breaking):** `SitemapVideoDTO` and raw video arrays now support the optional tags that Google documents: expiration date, rating, view count, family friendly, country restriction, platform, subscription, uploader, live, and tags. `jsonSerialize()` returns the new keys too. Raw arrays that already had these keys now render them, and an invalid value throws `SeoInvalidArgumentException`; the keys were ignored before.
- **Changed (breaking):** Every typed JSON-LD setter that accepts an array for a nested node also accepts a builder, for example `ArticleJsonLdBuilder::setAuthor(new PersonJsonLdBuilder())`. Before, most of them threw a `TypeError`. Add methods also keep values that were stored with `set()` and that they dropped or split before: a single builder in the `HowTo`, `FAQPage`, `CollectionPage`, `Movie`, `MusicAlbum`, `Dataset`, and `Organization` builders, and in the first three also a single node with an `@type` and the builders in a list.
- **Added:** `OfferJsonLdBuilder` has `setShippingDetails()`, `setHasMerchantReturnPolicy()`, `setPriceSpecification()`, and `setValidThrough()`.
- **Added:** `AggregateRatingJsonLdBuilder` has `setItemReviewed()`.
- **Added:** `LocalBusinessJsonLdBuilder` has `setOpeningHoursSpecification()`, `setReview()`, `setDepartment()`, `setMenu()`, and `setServesCuisine()`.
- **Added:** `VideoObjectJsonLdBuilder` has `setCreator()`, `setExpires()`, `setHasPart()`, `setPotentialAction()`, `setPublication()`, `setInteractionStatistic()`, and `setIneligibleRegion()`.
- **Added:** `ImageObjectJsonLdBuilder` has `setCreditText()`, `setCopyrightNotice()`, and `setAcquireLicensePage()`.
- **Added:** `OrganizationJsonLdBuilder` has `setAlternateName()`, `setLegalName()`, `setEmail()`, `setTelephone()`, `setFoundingDate()`, `setNumberOfEmployees()`, `setTaxID()`, `setVatID()`, `setDuns()`, `setLeiCode()`, `setNaics()`, `setIso6523Code()`, `setGlobalLocationNumber()`, and `setHasMerchantReturnPolicy()`.
- **Added:** `JobPostingJsonLdBuilder` has `setIdentifier()`, `setEducationRequirements()`, `setExperienceRequirements()`, and `setExperienceInPlaceOfEducation()`.
- **Added:** `EventJsonLdBuilder` has `setPreviousStartDate()`.
- **Added:** `RecipeJsonLdBuilder` has `setKeywords()` and `setVideo()`.
- **Added:** `ReviewJsonLdBuilder` has `setPositiveNotes()` and `setNegativeNotes()`.
- **Added:** `WebSiteJsonLdBuilder` has `setAlternateName()`.
- **Added:** `MovieJsonLdBuilder` has `setDateCreated()` and `setReview()`.
- **Added:** `SoftwareApplicationJsonLdBuilder` has `setReview()`.
- **Added:** `ProfilePageJsonLdBuilder` has `setDateCreated()`.
- **Added:** `PersonJsonLdBuilder` has `setAlternateName()`, `setIdentifier()`, `setInteractionStatistic()`, and `setAgentInteractionStatistic()`.
- **Added:** `ProductGroupJsonLdBuilder` has `setAggregateRating()`, `setReview()`, and `setHasAdultConsideration()`.
- **Added:** `DatasetJsonLdBuilder` has `setAlternateName()`, `setCitation()`, `setFunder()`, `setHasPart()`, `setIsPartOf()`, `setIdentifier()`, `setIsAccessibleForFree()`, `setMeasurementTechnique()`, `setSameAs()`, `setVariableMeasured()`, `setVersion()`, and `setIncludedInDataCatalog()`.
- **Fixed:** `GoogleImageSitemapValidator` now reports an image without a `loc` as `google_image_loc_missing`, and a relative or `data:` image `loc` as `google_image_loc_invalid_url`.
- **Changed (breaking):** `GoogleSitemapValidator` now accepts a Sitemap Index, which it rejected with `SeoInvalidArgumentException`. It reports a child Sitemap outside the directory of the index as `google_sitemap_index_child_outside_directory`.
- **Fixed:** `SitemapProtocolValidator` now reports a URL outside the Sitemap's location as `sitemap_location_scope_unverified` when there is no `sitemaps.cross_submission_authority` evidence for it. It previously reported nothing.
- **Fixed:** `SitemapProtocolValidator` now also reports `sitemap_loc_length_exceeds_measure_boundary` for a Sitemap Index entry.
- **Changed (breaking):** Sitemap output no longer rounds `priority` to one decimal. `0.85` was written as `0.9`; it is now written as given, with up to six decimals.
- **Changed (breaking):** Sitemap dates with a time zone offset above `14:00`, such as `+23:59`, are now rejected in `lastmod`, video dates, and the sitemap validators, because the Sitemaps XML schema rejects them.
- **Added:** `SeoValidationContextDTO` accepts the evidence `google_news.reference_time`. `GoogleNewsSitemapValidator` compares each publication date with it to report articles older than two days. Without it, the age stays `unknown`.
- **Changed (breaking):** `ReviewJsonLdBuilder::setItemReviewed()` now writes a string as a `Thing` with that name, because Schema.org expects an object. It previously wrote the plain text.
- **Changed (breaking):** `SchemaGeneratorService::generateGraph()`, which `SeoPageRenderService` uses for several schemas, now keeps a custom `@context`, such as one with prefixes, on its node. It previously removed it, so the prefixes had no definition. The plain Schema.org context is still written once.
- **Changed (breaking):** `SpatieSchemaAdapter` no longer decodes HTML character references in the output of `toScript()`, because browsers and crawlers do not decode them inside a `<script>` element. Text such as `&amp;` now stays as written.
- **Added:** `llms.txt`, a navigation entry point for AI consumers that links to the canonical package documentation.

## [1.0.0-rc.2] - 2026-09-14
- **Summary:** Corrected Release Candidate for the `maatify/php-seo` package identity, with the current SEO ownership boundary, expanded validation capabilities, hardened CI, real MySQL persistence verification, consumer verification, and synchronized release-facing documentation.
- **Changed:** Removed SEO ownership of slug lifecycle and history, including the public Slug History runtime, Admin, persistence, and schema surfaces. The Host owns slug lifecycle; SEO does not require a Slug library.
- **Changed:** Updated the Admin metadata import/export schema from `1.0` to `2.0`; current import/export data contains only SEO overrides and redirects.
- **Changed:** Adopted and pinned the PHP engineering standards set and synchronized repository governance with the current authorities.
- **Changed:** Normalized the Composer package identity to `maatify/php-seo`.
- **Changed:** Migrated package exceptions to the shared `maatify/exceptions` taxonomy while preserving the package's established exception contracts.
- **Changed:** Hardened CI and static-analysis verification, including real MySQL persistence coverage and the external Consumer Verification Harness.
- **Changed:** Synchronized the release-facing README, Packagist badges, Composer installation guidance, and pre-release security presentation for `v1.0.0-rc.2`.
- **Added:** The canonical `SEO_PACKAGE_REFERENCE.md` and synchronized current package documentation with its verified contracts.
- **Added:** Phase 24 adopted a normative `MetaGeneratorService` output contract that resolves the Stack 0 material decision through a successor contract while preserving runtime behavior.
- **Added:** The Phase 24 standalone regression lock covers 22 normative contract cases.
- **Fixed:** A Phase 24 test-only correction removed unauthorized exact fallback `HostUrlGeneratorInterface` call-count assertions; no production `src/` behavior changed.
- **Added:** Advanced Product structured-data composition, including `ProductGroup`, `AggregateOffer`, and typed nested builder composition.
- **Added:** scoped structural and property-range semantic validation for selected JSON-LD types: `Product`, `Offer`, `AggregateOffer`, and `ProductGroup`, while preserving the legacy validation/report/score contracts.
- **Added:** Phase 20 standalone CLI-friendly examples for SEO validation, Product audits, redirects, overrides, page rendering, and robots output; no CLI package or runtime dependency was introduced.
- **Added:** Phase 21 explicit PHP syntax gate, focused structured-data validation CI gate, and release/package-readiness checklist/procedures; the pre-existing PHP 8.2/8.3/8.4 matrix was preserved.
- **Added:** Optional Search Console URL Inspection evidence boundary under `Maatify\Seo\Web\Indexing\SearchConsole`; provider transport and credentials remain host-owned and separate from core validation.
- **Added:** Optional Merchant Center Eligibility Diagnostics boundary under `Maatify\Seo\Web\MerchantCenter`; provider results remain separate from core validation and scoring.
- **Changed:** Expanded the pre-existing Usage Guide in Phase 8 with an end-to-end homepage example and the then-current validation boundary; later Stack 8 documentation records the completed scoped contract.
- **Added:** Architecture remediation Stack 0 contract characterization and Stack 1 additive validation/diagnostic foundation.
- **Added:** Architecture remediation Stack 2 RFC 9309 and Google robots validation profiles, separate from the pre-existing robots.txt output helpers.
- **Changed:** Architecture remediation Stack 3 unified canonical in-memory sitemap serialization across existing public entry points.
- **Added:** Architecture remediation Stack 4 companion Sitemaps.org, Google Sitemap, Image, Video, and News validation profiles; existing sitemap element support remains compatible.
- **Added:** Architecture remediation Stack 5 Open Graph companion protocol diagnostics while preserving legacy results and scores.
- **Added:** Architecture remediation Stack 6 canonical and hreflang companion profiles and normalization; ISO registry membership remains deferred.
- **Added:** Architecture remediation Stack 7 contract characterization of generic Schema.org generation, scoped validation, and deferred provider eligibility.
- **Changed:** Architecture remediation Stack 8 synchronized current documentation, lifecycle records, and the normative-versus-historical documentation hierarchy.
- **Fixed:** Strict sitemap date validation now rejects malformed calendar ATOM dates. Valid YYYY-MM-DD and ATOM timestamps remain accepted.
- **Fixed:** Raw top-level sitemap URL validation is now aligned with the typed DTO contract.
- **Fixed:** Sitemap priority validation correctly enforces a finite number within `0.0..1.0` (rejecting `NAN`, `+INF`, and `-INF`).

## [1.0.0-rc.1] - 2026-07-05
- **Summary:** Initial Release Candidate for the Maatify SEO library including fully implemented core, shared, admin, and web layers, robust JSON-LD schema support, metadata generation, output showcase, and final verifications.
- **Added:** Finalized package licensing (MIT) and Composer metadata for v1.0.0-rc.1 release readiness.
- **Added:** Implementation of Phase 13I Commerce JSON-LD Builders (`ReviewJsonLdBuilder`, `AggregateRatingJsonLdBuilder`, `OfferJsonLdBuilder`, `ServiceJsonLdBuilder`, `LocalBusinessJsonLdBuilder`) to fluently generate JSON-LD output.
- **Added:** Implementation of Phase 13F WebSite JSON-LD Builder (`WebSiteJsonLdBuilder`) to fluently generate WebSite JSON-LD output.
- **Added:** Implementation of Phase 11G SEO Validation Batch Report Exporter including `SeoValidationBatchReportExporter` to export batch reports to Array, JSON, Summary Array, and Markdown.
- **Added:** Implementation of Phase 11F SEO Validation Batch Report Helpers including `SeoValidationBatchReportBuilder` and `SeoValidationBatchReportDTO` to build SEO validation reports for multiple entities in one batch.
- **Added:** Implementation of Phase 11E SEO Validation Report Exporter including `SeoValidationReportExporter` to export reports to Array, JSON, Summary Array, and Markdown.
- **Added:** Implementation of Phase 10E News Sitemap Support in `SitemapXmlStringRenderer` and addition of `SitemapNewsDTO` for standard Google news sitemap indexing.
- **Added:** Implementation of Phase 11D SEO Validation Presets including `SeoValidationPreset` providing pre-configured validation and score option arrays.
- **Added:** Implementation of Phase 11C SEO Validation Report Helpers including `SeoValidationReportBuilder` and `SeoValidationReportDTO` for comprehensive combined reporting.
- **Added:** Implementation of Phase 11B SEO Validation Score Helpers including `SeoValidationScoreCalculator` and `SeoValidationScoreDTO` to generate actionable scores and grades.
- **Added:** Implementation of Phase 11A SEO Validation Helpers including `SeoMetaValidator`, `SeoValidationResultDTO`, and `SeoValidationIssueDTO` for framework-agnostic metadata auditing.
- **Added:** Implementation of Phase 10D Video Sitemap Support in `SitemapXmlStringRenderer` and addition of `SitemapVideoDTO` for standard Google video sitemap indexing.
- **Added:** Implementation of Phase 10C Image Sitemap Support in `SitemapXmlStringRenderer` and addition of `SitemapImageDTO` for standard Google image sitemap indexing.
- **Added:** Implementation of Phase 10B Sitemap Hreflang / Alternate URL Support in `SitemapXmlStringRenderer` and addition of `SitemapAlternateUrlDTO` for multi-language indexing.
- **Added:** Implementation of Phase 10A Sitemap Index String Renderer (`SitemapIndexXmlStringRenderer`) to directly render XML sitemap index strings.
- **Added:** Implementation of Phase 9A Robots.txt Output Helpers (`RobotsTxtRenderer`) to generate `robots.txt` strings in a framework-neutral way.
- **Added:** Implementation of Phase 7E Sitemap String Output Helpers (`SitemapXmlStringRenderer`) to directly render XML sitemap strings.
- **Added:** Implementation of Phase 7D Optional Spatie Schema Integration to provide a framework-neutral adapter for `spatie/schema-org`.
- **Added:** Implementation of Phase 7C Fluent SEO Builder to provide a framework-neutral fluent interface for dynamic output construction.
- **Added:** Phase 7B (Usability & Rendering) Render Output DTOs (`SeoHeadHtmlDTO`) implemented and verified.
- **Added:** Phase 7A (Usability & Rendering) HTML rendering helpers (`SeoHeadHtmlRenderer`, etc.) implemented and verified.
- **Added:** Phase 6D (Final Module Compliance Audit) completed and verified.
- **Added:** Phase 6C (Bootstrap/DI Full Wiring) implementation including `Bootstrap/SeoBindings.php`.
- **Added:** Phase 6B (Web Layer) implementation including `Web/SeoRender/Service/SeoPageRenderService`, `Web/SeoRender/Command/RenderSeoPageCommand`, and `Web/SeoRender/DTO/SeoPagePayloadDTO`.
- **Added:** Phase 6A (Admin Layer) implementation including `AdminSeoOverride`, `AdminRedirect`, and `AdminSlugHistory` services, DTOs, and commands.
- **Added:** Phase 5 (Documentation & Polish) implementation including final validations and verification reports.
- **Added:** Phase 4 (Sitemap Generation) implementation including `SitemapGeneratorService` and heavily-validated DTOs (`SitemapUrlDTO`, `SitemapIndexEntryDTO`, etc.) to generate/render valid in-memory XML strings.
- **Added:** Phase 3C (Redirect & Slug Services) implementation including `RedirectManagerService`, `SlugHistoryService`, and corresponding DTOs.
- **Added:** Phase 3B (JSON-LD Schema Generator) implementation including `SchemaGeneratorService` and various strictly typed schema DTOs.
- **Added:** Phase 3A (Meta Generator) implementation including `GenerateMetaTagsCommand`, `MetaTagsDTO`, and `MetaGeneratorService`.
- **Added:** Phase 2C (Service Layer) implementations for redirect, slug history, and SEO overrides.
- **Added:** Phase 2B (Repository Layer) containing PDO implementations for standard CRUD.
- **Added:** Phase 2A (Schema) including `maa_seo_slug_history`, `maa_seo_redirects`, and `maa_seo_overrides` tables.
- Initial foundational release (Phase 1).

[Unreleased]: https://github.com/Maatify/php-seo/compare/v1.0.0-rc.2...HEAD
[1.0.0-rc.2]: https://github.com/Maatify/php-seo/releases/tag/v1.0.0-rc.2
[1.0.0-rc.1]: https://github.com/Maatify/php-seo/releases/tag/v1.0.0-rc.1
