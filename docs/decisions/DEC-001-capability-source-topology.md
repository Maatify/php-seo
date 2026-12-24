# DEC-001: Capability-Based Source Topology Before the First Stable Release

- **Decision ID:** DEC-001
- **Status:** ACTIVE
- **Date:** 2026-12-25
- **Decision Authority:** Project Owner
- **Scope / Concern:** `src/` structure and the public PHP namespaces of `maatify/php-seo`
- **Canonical Contract / Current Owner:** `SEO_PACKAGE_REFERENCE.md`, sections "Architecture boundaries" and "Consumer-facing runtime API inventory"

## Context

Up to `v1.0.0-rc.2`, `src/` was divided into `Shared`, `Admin`, `Web`, and `Bootstrap`. Package Building Standard section 5 requires `Domain → Capability → Responsibility`, does not accept `Shared/`, a root `Admin/`, or technology roots for new responsibilities, and requires a package to correct its topology before its first Stable release.

The old namespaces were published in Release Candidates, so correcting them breaks every Host that imports them. After the first Stable release, the same correction would need a release boundary that independently permits a breaking change.

## Decision

1. The package uses the **Multi Capability** topology. The Package Reference lists the capabilities and their allowed dependencies.
2. The move happens during the Release Candidate stage and breaks the published namespaces. The Owner approved breaking contracts at this stage.
3. The old names have no aliases or compatibility layer.
4. The two published `SitemapIndexEntryDTO` classes become one, because both belong to `Sitemap/DTO/`.

## Rationale

- Waiting until after `v1.0.0` would either block the Stable release or carry a non-compliant layout into it.
- Aliases would keep more than 200 old names loadable, and the package would have to support them through the Stable line. The replacement is a mechanical import change with a complete mapping table.
- The former DTOs had the same fields and output. They differed only in the error code for a malformed URL, and `INVALID_URL` describes that error accurately.

## Consequences

- Hosts using a Release Candidate must update their imports with `docs/guides/NAMESPACE_MIGRATION.md`.
- A new capability or a new dependency between capabilities requires an update to the Package Reference. `tests/SourceTopologyTest.php` fails when the source and the declaration differ.
- `v1.0.0-rc.1` and `v1.0.0-rc.2` stay available with the old namespaces.
