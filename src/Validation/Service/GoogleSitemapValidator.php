<?php

declare(strict_types=1);

namespace Maatify\Seo\Validation\Service;

use Maatify\Seo\Validation\DTO\SeoCompanionValidationResultDTO;
use Maatify\Seo\Validation\DTO\SeoValidationContextDTO;
use Maatify\Seo\Validation\DTO\SitemapIndexEntryValidationInputDTO;
use Maatify\Seo\Validation\DTO\SitemapUrlValidationInputDTO;
use Maatify\Seo\Validation\DTO\SitemapValidationDocumentDTO;

final class GoogleSitemapValidator
{
    public function validate(
        SitemapValidationDocumentDTO $document,
        ?SeoValidationContextDTO $context = null,
    ): SeoCompanionValidationResultDTO {
        $diagnostics = [];

        $hostState = SitemapValidationSupport::scalarEvidence($context, 'google_sitemap.host_verification');
        $diagnostics[] = SitemapValidationSupport::diagnostic(
            'google_sitemap_host_context',
            $hostState === 'unverified_host' ? 'warning' : 'info',
            'Google host verification is represented only by caller-supplied evidence.',
            null,
            'sitemap_document',
            evidenceState: $hostState,
        );

        foreach ($document->entries as $entryIndex => $entry) {
            if ($entry instanceof SitemapIndexEntryValidationInputDTO) {
                $components = SitemapValidationSupport::urlComponents($entry->loc, false);
                // SitemapProtocolValidator reports a child on another site.
                if ($components !== null
                    && $document->location !== null
                    && SitemapValidationSupport::isSameAuthority($components, $document->location)
                    && !SitemapValidationSupport::isWithinUrlScope($components, $document->location)
                ) {
                    $diagnostics[] = SitemapValidationSupport::diagnostic(
                        'google_sitemap_index_child_outside_directory',
                        'warning',
                        'Google requires a child Sitemap to be in the directory of the Sitemap Index or below it.',
                        'sitemap',
                        'sitemap_index_entry',
                        $entryIndex,
                    );
                }
            }

            if (!$entry instanceof SitemapUrlValidationInputDTO) {
                continue;
            }

            if ($entry->priority !== null) {
                $diagnostics[] = SitemapValidationSupport::diagnostic(
                    'google_sitemap_priority_ignored',
                    'info',
                    'Google ignores the Sitemap priority value.',
                    'priority',
                    'sitemap_url',
                    $entryIndex,
                );
            }

            if ($entry->changefreq !== null) {
                $diagnostics[] = SitemapValidationSupport::diagnostic(
                    'google_sitemap_changefreq_ignored',
                    'info',
                    'Google ignores the Sitemap changefreq value.',
                    'changefreq',
                    'sitemap_url',
                    $entryIndex,
                );
            }

            if ($entry->lastmod !== null && trim($entry->lastmod) !== '') {
                $lastmodState = SitemapValidationSupport::indexedEvidence($context, 'google_sitemap.lastmod_accuracy', $entryIndex);
                $diagnostics[] = SitemapValidationSupport::diagnostic(
                    'google_sitemap_lastmod_accuracy',
                    $lastmodState === 'inaccurate' ? 'warning' : 'info',
                    'Google lastmod accuracy is represented only by caller-supplied evidence.',
                    'lastmod',
                    'sitemap_url',
                    $entryIndex,
                    evidenceState: $lastmodState,
                );
            }
        }

        return SitemapValidationSupport::result($diagnostics);
    }
}
