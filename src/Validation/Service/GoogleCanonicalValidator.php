<?php

declare(strict_types=1);

namespace Maatify\Seo\Validation\Service;

use Maatify\Seo\Validation\DTO\SeoCompanionValidationResultDTO;
use Maatify\Seo\Validation\DTO\SeoDiagnosticTargetDTO;
use Maatify\Seo\Validation\DTO\SeoValidationContextDTO;

final class GoogleCanonicalValidator
{
    public function validate(
        string $canonical,
        ?SeoValidationContextDTO $context = null,
    ): SeoCompanionValidationResultDTO {
        unset($context);

        if ($canonical === '' || preg_match('/\A[A-Za-z][A-Za-z0-9+.-]*:\/\//', $canonical) === 1) {
            return SitemapValidationSupport::result([]);
        }

        return SitemapValidationSupport::result([
            new \Maatify\Seo\Validation\DTO\SeoCompanionDiagnosticDTO(
                code: 'canonical_relative_provider_best_practice',
                severity: 'warning',
                message: 'Google recommends an absolute canonical URL instead of a relative canonical path.',
                field: 'href',
                origin: 'provider',
                profile: 'google',
                target: new SeoDiagnosticTargetDTO('canonical'),
            ),
        ]);
    }
}
