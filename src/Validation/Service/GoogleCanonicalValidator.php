<?php

declare(strict_types=1);

namespace Maatify\Seo\Validation\Service;

use Maatify\Seo\Common\Service\HttpUrlValidator;
use Maatify\Seo\Validation\DTO\SeoCompanionDiagnosticDTO;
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

        $diagnostics = [];
        // A relative reference has no scheme (RFC 3986, section 4.2).
        if ($canonical !== '' && preg_match('/\A[A-Za-z][A-Za-z0-9+.-]*:/', $canonical) !== 1) {
            $diagnostics[] = self::diagnostic(
                'canonical_relative_provider_best_practice',
                'Google recommends an absolute canonical URL instead of a relative canonical path.',
            );
        } elseif ($canonical !== '' && !HttpUrlValidator::isValid($canonical)) {
            $diagnostics[] = self::diagnostic(
                'canonical_invalid_url',
                'The canonical URL is not a valid absolute HTTP or HTTPS URL.',
            );
        }

        if (str_contains($canonical, '#')) {
            $diagnostics[] = self::diagnostic(
                'canonical_fragment_provider_best_practice',
                'Google recommends a canonical URL without a fragment, because it generally does not support URL fragments.',
            );
        }

        return SitemapValidationSupport::result($diagnostics);
    }

    private static function diagnostic(string $code, string $message): SeoCompanionDiagnosticDTO
    {
        return new SeoCompanionDiagnosticDTO(
            code: $code,
            severity: 'warning',
            message: $message,
            field: 'href',
            origin: 'provider',
            profile: 'google',
            target: new SeoDiagnosticTargetDTO('canonical'),
        );
    }
}
