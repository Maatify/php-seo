<div align="center">

# Maatify SEO Library

<picture>
  <source media="(prefers-color-scheme: dark)" srcset="https://www.maatify.dev/company-profile/maatify_logo_white.svg">
  <source media="(prefers-color-scheme: light)" srcset="https://www.maatify.dev/company-profile/maatify_logo_dark.svg">
  <img alt="Maatify.dev" src="https://www.maatify.dev/company-profile/maatify_logo_dark.svg">
</picture>

[![Status](https://img.shields.io/badge/Status-Pre--Stable%20%2F%20Development-orange?style=for-the-badge)](SEO_PACKAGE_REFERENCE.md)
[![PHP](https://img.shields.io/badge/PHP-%5E8.2-777BB4?style=for-the-badge)](composer.json)
[![License](https://img.shields.io/badge/License-MIT-green?style=for-the-badge)](LICENSE)
[![PHPStan](https://img.shields.io/badge/PHPStan-Level%20Max-4E8CAE?style=for-the-badge)](docs/CI.md)
[![Maatify Ecosystem](https://img.shields.io/badge/Maatify-Ecosystem-blueviolet?style=for-the-badge)](https://github.com/Maatify)

[![Packagist](https://img.shields.io/badge/Packagist-maatify%2Fphp--seo-F28D1A?style=for-the-badge)](https://packagist.org/packages/maatify/php-seo)
[![Monthly Downloads](https://img.shields.io/packagist/dm/maatify/php-seo?style=for-the-badge)](https://packagist.org/packages/maatify/php-seo)
[![Total Downloads](https://img.shields.io/packagist/dt/maatify/php-seo?style=for-the-badge)](https://packagist.org/packages/maatify/php-seo)
[![Install](https://img.shields.io/badge/Install-composer%20require%20maatify%2Fphp--seo-blue?style=for-the-badge)](https://packagist.org/packages/maatify/php-seo)

[![Changelog](https://img.shields.io/badge/Changelog-View-blue?style=for-the-badge)](CHANGELOG.md)
[![Package Reference](https://img.shields.io/badge/Package%20Reference-Read-blue?style=for-the-badge)](SEO_PACKAGE_REFERENCE.md)
[![Security Policy](https://img.shields.io/badge/Security-Policy-blue?style=for-the-badge)](SECURITY.md)
[![Contributing Guide](https://img.shields.io/badge/Contributing-Guide-blue?style=for-the-badge)](CONTRIBUTING.md)

Framework-agnostic SEO tools for PHP: metadata, structured data, sitemaps, validation, and host-integrated persistence.

</div>

---

## Package Summary

`maatify/php-seo` is a standalone PHP library that builds SEO metadata and structured output for a host application. It provides framework-neutral builders, validators, renderers, service contracts, and PDO adapters for its own SEO tables. The host owns HTTP routing and responses, its entities and application data, credentials, and delivery decisions.

The Host also owns entity URLs and the full slug lifecycle: generation, normalization, uniqueness, current values, history, and old-slug lookup. SEO does not require a Slug library; it can receive an optional Host-provided slug only as an input to `HostUrlGeneratorInterface`. If a Host uses a separate Slug library, the Host or an adapter connects it to SEO.

The package remains **Pre-Stable**. The Release Candidate represented by this release tree is **v1.0.0-rc.2**; it is a pre-release of the intended `v1.0.0` Stable line and does not establish a supported Stable release line. External publication and installability are determined by the actual tag and Composer distribution channel.

## Key Features

- Create metadata, canonical links, hreflang links, robots directives, HTML head output, and sitemap XML strings.
- Build Schema.org-oriented JSON-LD through typed builders. Validation is scoped; generation does not establish complete Schema.org validation or Google Rich Results or Merchant eligibility.
- Generate sitemap data and XML through base/strict DTO fields; provider/profile validation boundaries remain separate from generic generation.
- Validate SEO metadata and selected protocol/profile boundaries, with reports, scores, and exports.
- Use package-owned PDO repositories and schemas for redirects and SEO overrides. The host supplies PDO and connection configuration; the package ships concrete PDO repositories and its own schemas.
- Generate Open Graph and Twitter Card compatibility output; Twitter/X provider conformance was not source-verified.
- Integrate optional Search Console and Merchant Center transport contracts while keeping HTTP, OAuth, credentials, and network behavior in the host.
- Use optional `spatie/schema-org` adaptation when that integration is needed.

## Requirements

- PHP `^8.2`
- PHP extensions: `ext-ctype`, `ext-filter`, `ext-json`, `ext-pdo`, and `ext-xmlwriter`
- Runtime package: `maatify/exceptions ^1.0`
- Optional integration: `spatie/schema-org`
- The persistence adapters use MySQL-compatible schemas through PDO. CI's MySQL `8.4.11` image is a reproducibility fixture, not a declared minimum supported MySQL version.

## Installation and Current Access

The Composer identity is `maatify/php-seo`, and the package is available on [Packagist](https://packagist.org/packages/maatify/php-seo).

For the `v1.0.0-rc.2` Release Candidate:

```bash
composer require maatify/php-seo:1.0.0-rc.2
```

The examples and documentation in this branch use namespaces that are not in `v1.0.0-rc.2`. With that release, use its [tagged documentation](https://github.com/Maatify/php-seo/tree/v1.0.0-rc.2), or map the names with the [namespace migration guide](docs/guides/NAMESPACE_MIGRATION.md).

To work from the repository checkout instead:

```bash
git clone https://github.com/Maatify/php-seo.git
cd php-seo
composer update --no-interaction --prefer-dist --no-progress
```

See [CONTRIBUTING.md](CONTRIBUTING.md) and [docs/CI.md](docs/CI.md) for local setup and verification requirements.

## Quick Usage

Create metadata and render the HTML head output through the public runtime API:

```php
use Maatify\Seo\Metadata\DTO\MetaTagsDTO;
use Maatify\Seo\Page\Mapper\SeoHeadHtmlRenderer;

$metaTags = new MetaTagsDTO(
    title: 'About Us',
    description: 'Learn more about our website.',
    canonicalUrl: 'https://example.com/about',
    openGraphTitle: 'About Us',
    openGraphDescription: 'Learn more about our website.',
    openGraphUrl: 'https://example.com/about',
    openGraphType: 'website',
);

$renderer = new SeoHeadHtmlRenderer();
echo $renderer->render($metaTags);
```

The host decides how to deliver the returned output. The [usage guide](docs/guides/USAGE_GUIDE.md) includes a capability decision map and executed output examples; the [integration guide](docs/guides/INTEGRATION_GUIDE.md) explains Host wiring, and the [Package Reference](SEO_PACKAGE_REFERENCE.md) remains the canonical contract.

## Documentation

- [Documentation index](docs/README.md)
- [Canonical package reference](SEO_PACKAGE_REFERENCE.md)
- [Usage guide](docs/guides/USAGE_GUIDE.md)
- [Integration guide](docs/guides/INTEGRATION_GUIDE.md)
- [CI operations and local verification](docs/CI.md)
- [Engineering handbook](docs/SEO/library/README.md)
- [Changelog](CHANGELOG.md)
- [Security policy](SECURITY.md)
- [Contributing guide](CONTRIBUTING.md)

## Quality Status

The repository configures these verification gates:

- Standalone test matrix on PHP 8.2, 8.3, 8.4, and 8.5.
- PHPStan level max over `src` and `tests`.
- Strict Composer validation, platform requirement checks, compatible dependency resolution, Composer security and abandoned-package audit, and lowest dependencies on PHP 8.2.
- Real MySQL persistence Integration, including PHP 8.2/current dependencies, PHP 8.5/current dependencies, and PHP 8.2/lowest dependencies.
- Consumer Verification Harness on PHP 8.2 and PHP 8.5.
- GitHub Actions workflow lint and the terminal required check, `CI Gate`.

These are configured checks. Their presence does not establish that a particular CI run passed, that `v1.0.0-rc.2` is externally published, or that the package is eligible for Stable release.

## License

This package is licensed under the [MIT License](LICENSE).

## 👤 Author

Engineered by **Mohamed Abdulalim** ([@megyptm](https://github.com/megyptm))<br>
Backend Lead & Technical Architect<br>
[https://www.maatify.dev](https://www.maatify.dev)

---

<div align="center">

[Built with ❤️ by Maatify.dev — Unified Ecosystem for Modern PHP Libraries](https://www.maatify.dev)

</div>
