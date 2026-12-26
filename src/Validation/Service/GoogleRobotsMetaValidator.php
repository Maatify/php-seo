<?php

declare(strict_types=1);

namespace Maatify\Seo\Validation\Service;

use Maatify\Seo\Common\Service\HttpUrlNormalizer;
use Maatify\Seo\Common\Service\HttpUrlValidator;
use Maatify\Seo\Validation\DTO\RobotsMetaValidationInputDTO;
use Maatify\Seo\Validation\DTO\SeoCompanionDiagnosticDTO;
use Maatify\Seo\Validation\DTO\SeoCompanionValidationResultDTO;
use Maatify\Seo\Validation\DTO\SeoDiagnosticTargetDTO;
use Maatify\Seo\Validation\DTO\SeoValidationContextDTO;

final class GoogleRobotsMetaValidator
{
    private const KNOWN_RULES = ['all', 'index', 'noindex', 'follow', 'nofollow', 'none', 'nosnippet', 'indexifembedded', 'notranslate', 'noimageindex'];
    private const UNUSED_RULES = ['noarchive', 'nocache', 'nositelinkssearchbox'];

    public function validate(
        RobotsMetaValidationInputDTO $input,
        ?SeoValidationContextDTO $context = null,
    ): SeoCompanionValidationResultDTO {
        $diagnostics = [];
        $rules = [];
        $limits = [];
        $unavailableAfterValues = [];

        foreach ($input->directives as $directive) {
            $trimmedDirective = trim($directive);
            if ($trimmedDirective === '') {
                continue;
            }

            $parts = explode(':', $trimmedDirective, 2);
            $name = strtolower(trim($parts[0]));
            $value = trim($parts[1] ?? '');
            if ($name === 'unavailable_after') {
                $unavailableAfterValues[] = $value;
                continue;
            }

            $isValidValue = match ($name) {
                'max-snippet', 'max-video-preview' => preg_match('/\A(?:-1|\d+)\z/', $value) === 1,
                'max-image-preview' => in_array(strtolower($value), ['none', 'standard', 'large'], true),
                default => null,
            };
            if ($isValidValue === false) {
                $diagnostics[] = self::diagnostic('robots_meta_invalid_value', 'warning', "The value of {$name} is missing or is not one that Google accepts.");
            }
            if ($isValidValue === true) {
                // max-snippet:050 is the same limit as max-snippet:50.
                $limits[$name][preg_replace('/\A0+(?=\d)/', '', strtolower($value))] = true;
            }
            if ($isValidValue !== null) {
                continue;
            }

            $rule = strtolower($trimmedDirective);
            if (in_array($rule, self::UNUSED_RULES, true)) {
                $diagnostics[] = self::diagnostic('robots_meta_rule_unused_by_google', 'info', "Google does not use the {$rule} rule.");
            } elseif (in_array($rule, self::KNOWN_RULES, true)) {
                $rules[$rule] = true;
            } else {
                $diagnostics[] = self::diagnostic('robots_meta_unknown_rule', 'warning', 'Google does not document this rule. Each directive in the input must hold one rule.');
            }
        }

        $hasNoIndex = isset($rules['noindex']) || isset($rules['none']);
        $hasNoFollow = isset($rules['nofollow']) || isset($rules['none']);
        // nosnippet forbids text snippets and video previews, which is the same as a limit of 0 for both.
        $hasSnippetConflict = isset($rules['nosnippet']) && array_diff(array_keys(($limits['max-snippet'] ?? []) + ($limits['max-video-preview'] ?? [])), [0]) !== [];
        $hasRepeatedLimit = array_filter($limits, static fn(array $values): bool => count($values) > 1) !== [];
        if ($hasSnippetConflict || $hasRepeatedLimit || ($hasNoIndex && (isset($rules['index']) || isset($rules['all']))) || ($hasNoFollow && (isset($rules['follow']) || isset($rules['all'])))) {
            $diagnostics[] = self::diagnostic('robots_meta_conflicting_rules', 'warning', 'The rules conflict, and Google applies the more restrictive one.');
        }

        if ($hasNoIndex && self::hasOtherCanonical($input)) {
            $diagnostics[] = self::diagnostic('robots_meta_noindex_with_other_canonical', 'warning', 'noindex blocks the page from Search. To make Google prefer another page of the same site, use the canonical link alone.');
        }

        foreach ($input->directives as $directive) {
            if (strtolower(trim($directive)) !== 'indexifembedded' || $hasNoIndex) {
                continue;
            }

            $diagnostics[] = self::diagnostic('robots_meta_indexifembedded_without_noindex', 'warning', 'indexifembedded is present without noindex.');
        }

        if (array_filter($unavailableAfterValues, self::holdsOtherRules(...)) !== []) {
            $diagnostics[] = self::diagnostic('robots_meta_rule_inside_unavailable_after', 'warning', 'The unavailable_after value also holds another rule, which this validator reads as part of the date. Each directive in the input must hold one rule.');
        }

        $evidenceState = self::recognizabilityEvidence($context);
        foreach ($unavailableAfterValues as $value) {
            if ($value === '') {
                $diagnostics[] = self::diagnostic('robots_meta_unavailable_after_missing', 'warning', 'unavailable_after requires a non-empty value.');
                continue;
            }

            $diagnostics[] = new SeoCompanionDiagnosticDTO(
                code: 'robots_meta_unavailable_after_recognizability',
                severity: $evidenceState === 'unrecognized' ? 'warning' : 'info',
                message: 'The recognizability of unavailable_after is represented by caller-supplied evidence.',
                field: 'meta',
                origin: 'provider',
                profile: 'google',
                evidenceState: $evidenceState,
                target: new SeoDiagnosticTargetDTO('robots_meta'),
            );
        }

        return new SeoCompanionValidationResultDTO(diagnostics: $diagnostics);
    }

    /** A date may hold a comma too, so only the name of a known rule after a comma counts. */
    private static function holdsOtherRules(string $unavailableAfter): bool
    {
        foreach (array_slice(explode(',', strtolower($unavailableAfter)), 1) as $part) {
            $name = trim(explode(':', $part, 2)[0]);
            if (in_array($name, [...self::KNOWN_RULES, ...self::UNUSED_RULES, 'max-snippet', 'max-video-preview', 'max-image-preview', 'unavailable_after'], true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Compares two absolute URLs on the same host. Google gives this advice for one site only,
     * and recommends noindex for content that is syndicated to another site.
     */
    private static function hasOtherCanonical(RobotsMetaValidationInputDTO $input): bool
    {
        $canonicalUrl = trim($input->canonicalUrl ?? '');
        $pageUrl = trim($input->pageUrl ?? '');

        return HttpUrlValidator::isValid($canonicalUrl)
            && HttpUrlValidator::isValid($pageUrl)
            && HttpUrlNormalizer::normalize($canonicalUrl) !== HttpUrlNormalizer::normalize($pageUrl)
            && strcasecmp(HttpUrlValidator::host($canonicalUrl), HttpUrlValidator::host($pageUrl)) === 0;
    }

    private static function diagnostic(string $code, string $severity, string $message): SeoCompanionDiagnosticDTO
    {
        return new SeoCompanionDiagnosticDTO(
            code: $code,
            severity: $severity,
            message: $message,
            field: 'meta',
            origin: 'provider',
            profile: 'google',
            target: new SeoDiagnosticTargetDTO('robots_meta'),
        );
    }

    private static function recognizabilityEvidence(?SeoValidationContextDTO $context): string
    {
        $evidence = $context?->evidence['robots_meta.unavailable_after_recognizability'] ?? null;

        return is_string($evidence) && in_array($evidence, ['recognized', 'unrecognized', 'unknown'], true)
            ? $evidence
            : 'unknown';
    }
}
