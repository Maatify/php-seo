<?php

declare(strict_types=1);

namespace Maatify\Seo\Validation\Service;

use Maatify\Seo\Validation\DTO\RobotsTxtValidationInputDTO;
use Maatify\Seo\Validation\DTO\SeoCompanionDiagnosticDTO;
use Maatify\Seo\Validation\DTO\SeoCompanionValidationResultDTO;
use Maatify\Seo\Validation\DTO\SeoDiagnosticTargetDTO;
use Maatify\Seo\Validation\DTO\SeoValidationContextDTO;

final class GoogleRobotsTxtValidator
{
    private const GOOGLE_PARSE_LIMIT_BYTES = 512000;

    public function validate(
        RobotsTxtValidationInputDTO $input,
        ?SeoValidationContextDTO $context = null,
    ): SeoCompanionValidationResultDTO {
        $diagnostics = [];

        if (strlen($input->content) > self::GOOGLE_PARSE_LIMIT_BYTES) {
            $diagnostics[] = new SeoCompanionDiagnosticDTO(
                code: 'robots_google_document_size_exceeds_parse_limit',
                severity: 'warning',
                message: 'The robots.txt document exceeds the Google 500 KiB parse limit.',
                field: 'document',
                origin: 'provider',
                profile: 'google',
                target: new SeoDiagnosticTargetDTO('robots_document'),
            );
        }

        if (preg_match('//u', $input->content) !== 1) {
            $diagnostics[] = new SeoCompanionDiagnosticDTO(
                code: 'robots_google_document_invalid_utf8',
                severity: 'warning',
                message: 'The raw robots.txt document is not valid UTF-8.',
                field: 'document',
                origin: 'provider',
                profile: 'google',
                target: new SeoDiagnosticTargetDTO('robots_document'),
            );
        }

        $hasUserAgent = false;
        $maxDiagnostics = count($diagnostics) + RobotsTxtParser::MAX_LINE_DIAGNOSTICS;
        foreach (RobotsTxtParser::parse($input->content) as $record) {
            if (count($diagnostics) >= $maxDiagnostics) {
                $diagnostics[] = new SeoCompanionDiagnosticDTO(
                    code: 'robots_google_diagnostics_limit_reached',
                    severity: 'info',
                    message: "The document has too many problems to list all of them. Line {$record['line']} and the lines after it were not checked.",
                    field: 'document',
                    origin: 'provider',
                    profile: 'google',
                    target: new SeoDiagnosticTargetDTO('robots_document'),
                );
                break;
            }

            // Crawl-delay is a real field that Google does not use, so it is not a mistake to report.
            if (!in_array($record['name'], ['user-agent', 'allow', 'disallow', 'sitemap', 'crawl-delay'], true)) {
                $diagnostics[] = new SeoCompanionDiagnosticDTO(
                    code: 'robots_google_line_unknown',
                    severity: 'warning',
                    message: 'The line is not a user-agent, allow, disallow, or sitemap line, which are the fields that Google supports.',
                    field: 'line',
                    origin: 'provider',
                    profile: 'google',
                    target: new SeoDiagnosticTargetDTO('robots_rule', line: $record['line']),
                );
                continue;
            }

            if ($record['name'] === 'user-agent') {
                $hasUserAgent = true;
                continue;
            }

            if ($record['name'] === 'allow' || $record['name'] === 'disallow') {
                if (!$hasUserAgent) {
                    $diagnostics[] = new SeoCompanionDiagnosticDTO(
                        code: 'robots_google_rule_before_user_agent',
                        severity: 'warning',
                        message: 'The rule comes before the first user-agent line, so it belongs to no group.',
                        field: 'user_agent',
                        origin: 'provider',
                        profile: 'google',
                        target: new SeoDiagnosticTargetDTO('robots_rule', line: $record['line']),
                    );
                }

                if ($record['value'] !== '' && !str_starts_with($record['value'], '/')) {
                    $diagnostics[] = new SeoCompanionDiagnosticDTO(
                        code: 'robots_google_present_path_leading_slash',
                        severity: 'warning',
                        message: 'A present Google Allow/Disallow path should begin with /.',
                        field: 'path',
                        origin: 'provider',
                        profile: 'google',
                        target: new SeoDiagnosticTargetDTO('robots_rule', line: $record['line']),
                    );
                }

                continue;
            }

            if ($record['name'] !== 'sitemap') {
                continue;
            }

            if (trim($record['value']) === '' || !AbsoluteAuthorityUrlLexicalProfile::accepts($record['value'], false)) {
                $diagnostics[] = new SeoCompanionDiagnosticDTO(
                    code: 'robots_google_sitemap_url_not_fully_qualified',
                    severity: 'warning',
                    message: 'The Google Sitemap directive must contain a fully-qualified absolute URL.',
                    field: 'sitemap',
                    origin: 'provider',
                    profile: 'google',
                    target: new SeoDiagnosticTargetDTO('robots_rule', line: $record['line']),
                );
            }
        }

        return new SeoCompanionValidationResultDTO(diagnostics: $diagnostics);
    }
}
