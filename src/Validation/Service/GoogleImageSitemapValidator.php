<?php

declare(strict_types=1);

namespace Maatify\Seo\Validation\Service;

use Maatify\Seo\Validation\DTO\SeoCompanionValidationResultDTO;
use Maatify\Seo\Validation\DTO\SeoValidationContextDTO;
use Maatify\Seo\Validation\DTO\SitemapUrlValidationInputDTO;
use Maatify\Seo\Validation\DTO\SitemapValidationDocumentDTO;

final class GoogleImageSitemapValidator
{
    public function validate(
        SitemapValidationDocumentDTO $document,
        ?SeoValidationContextDTO $context = null,
    ): SeoCompanionValidationResultDTO {
        $diagnostics = [];
        if ($document->type !== 'urlset') {
            return SitemapValidationSupport::result($diagnostics);
        }

        foreach ($document->entries as $entryIndex => $entry) {
            if (!$entry instanceof SitemapUrlValidationInputDTO) {
                continue;
            }

            if (count($entry->images) > 1000) {
                $diagnostics[] = SitemapValidationSupport::diagnostic(
                    'google_image_count_exceeds_limit',
                    'warning',
                    'The URL contains more than 1,000 image entries.',
                    'image',
                    'sitemap_url',
                    $entryIndex,
                );
            }

            foreach ($entry->images as $imageIndex => $image) {
                if (SitemapValidationSupport::isMissing($image->loc)) {
                    $diagnostics[] = SitemapValidationSupport::diagnostic(
                        'google_image_loc_missing',
                        'warning',
                        'A Google image entry requires a non-empty loc value.',
                        'loc',
                        'sitemap_image',
                        $entryIndex,
                        $imageIndex,
                    );
                } elseif (!SitemapValidationSupport::isAbsoluteUrl($image->loc, true)) {
                    $diagnostics[] = SitemapValidationSupport::diagnostic(
                        'google_image_loc_invalid_url',
                        'warning',
                        'The Google image loc must be an absolute URL.',
                        'loc',
                        'sitemap_image',
                        $entryIndex,
                        $imageIndex,
                    );
                }

                $verificationState = SitemapValidationSupport::indexedEvidence(
                    $context,
                    'google_image.cross_domain_verification',
                    $entryIndex,
                    $imageIndex,
                );
                $diagnostics[] = SitemapValidationSupport::diagnostic(
                    'google_image_cross_domain_verification',
                    $verificationState === 'unverified' ? 'warning' : 'info',
                    'Google cross-domain image verification is represented only by caller-supplied evidence.',
                    'image',
                    'sitemap_image',
                    $entryIndex,
                    $imageIndex,
                    $verificationState,
                );

                $crawlabilityState = SitemapValidationSupport::indexedEvidence(
                    $context,
                    'google_image.crawlability',
                    $entryIndex,
                    $imageIndex,
                );
                $diagnostics[] = SitemapValidationSupport::diagnostic(
                    'google_image_crawlability_context',
                    $crawlabilityState === 'inaccessible' ? 'warning' : 'info',
                    'Google image crawlability is represented only by caller-supplied evidence.',
                    'image',
                    'sitemap_image',
                    $entryIndex,
                    $imageIndex,
                    $crawlabilityState,
                );
            }
        }

        return SitemapValidationSupport::result($diagnostics);
    }
}
