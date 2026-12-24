<?php

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

use Maatify\Seo\Validation\DTO\SeoValidationContextDTO;
use Maatify\Seo\Validation\DTO\HreflangValidationClusterDTO;
use Maatify\Seo\Validation\DTO\HreflangValidationLinkDTO;
use Maatify\Seo\Validation\DTO\HreflangValidationPageDTO;
use Maatify\Seo\Validation\DTO\RobotsMetaValidationInputDTO;
use Maatify\Seo\Validation\DTO\RobotsTxtValidationInputDTO;
use Maatify\Seo\Validation\DTO\SitemapImageValidationInputDTO;
use Maatify\Seo\Validation\DTO\SitemapValidationDocumentDTO;
use Maatify\Seo\Validation\DTO\SitemapUrlValidationInputDTO;
use Maatify\Seo\Validation\Service\GoogleCanonicalValidator;
use Maatify\Seo\Validation\Service\GoogleHreflangClusterValidator;
use Maatify\Seo\Validation\Service\GoogleImageSitemapValidator;
use Maatify\Seo\Validation\Service\GoogleRobotsMetaValidator;
use Maatify\Seo\Validation\Service\GoogleRobotsTxtValidator;
use Maatify\Seo\Validation\Service\GoogleSitemapValidator;
use Maatify\Seo\Validation\Service\OpenGraphProtocolValidator;
use Maatify\Seo\Validation\Service\Rfc9309RobotsValidator;
use Maatify\Seo\Validation\Service\SitemapProtocolValidator;

$context = new SeoValidationContextDTO([
    'robots_meta.unavailable_after_recognizability' => 'unknown',
    'google_sitemap.host_verification' => 'unknown',
]);
$recognizedContext = new SeoValidationContextDTO([
    'robots_meta.unavailable_after_recognizability' => 'recognized',
]);
$unrecognizedContext = new SeoValidationContextDTO([
    'robots_meta.unavailable_after_recognizability' => 'unrecognized',
]);

$robotsInput = new RobotsTxtValidationInputDTO("User-agent: *\nDisallow: *\nCrawl-delay: 2\n");
$robotsMetaInput = new RobotsMetaValidationInputDTO(['unavailable_after:31-Dec-2026 23:59:59 GMT']);

$sitemapDocument = new SitemapValidationDocumentDTO('urlset', [
    new SitemapUrlValidationInputDTO(
        loc: 'https://example.com/guides/seo',
        images: [new SitemapImageValidationInputDTO(loc: 'https://cdn.example.com/images/seo.png')],
    ),
]);

$hreflangCluster = new HreflangValidationClusterDTO([
    new HreflangValidationPageDTO('https://example.com/en/seo', [
        new HreflangValidationLinkDTO('en', 'https://example.com/en/seo'),
        new HreflangValidationLinkDTO('fr', 'https://example.com/fr/seo'),
    ]),
    new HreflangValidationPageDTO('https://example.com/fr/seo', [
        new HreflangValidationLinkDTO('en', 'https://example.com/en/seo'),
        new HreflangValidationLinkDTO('fr', 'https://example.com/fr/seo'),
    ]),
]);

$results = [
    'rfc9309_robots' => (new Rfc9309RobotsValidator())->validate($robotsInput, $context),
    'google_robots_txt' => (new GoogleRobotsTxtValidator())->validate($robotsInput, $context),
    'google_robots_meta_recognized' => (new GoogleRobotsMetaValidator())->validate($robotsMetaInput, $recognizedContext),
    'google_robots_meta_unrecognized' => (new GoogleRobotsMetaValidator())->validate($robotsMetaInput, $unrecognizedContext),
    'google_robots_meta_unknown' => (new GoogleRobotsMetaValidator())->validate($robotsMetaInput, $context),
    'sitemap_protocol' => (new SitemapProtocolValidator())->validate($sitemapDocument, $context),
    'google_sitemap' => (new GoogleSitemapValidator())->validate($sitemapDocument, $context),
    'google_image_sitemap' => (new GoogleImageSitemapValidator())->validate($sitemapDocument, $context),
    'google_canonical' => (new GoogleCanonicalValidator())->validate('/guides/seo', $context),
    'google_hreflang' => (new GoogleHreflangClusterValidator())->validate($hreflangCluster, $context),
    'open_graph' => (new OpenGraphProtocolValidator())->validate([
        'openGraph' => ['title' => 'SEO guide'],
    ], context: $context),
];

$summary = [];
foreach ($results as $profile => $result) {
    $summary[$profile] = array_map(
        static fn ($diagnostic): array => [
            'code' => $diagnostic->code,
            'severity' => $diagnostic->severity,
            'origin' => $diagnostic->origin,
            'profile' => $diagnostic->profile,
            'field' => $diagnostic->field,
            'evidence_state' => $diagnostic->evidenceState,
        ],
        $result->diagnostics,
    );
}

echo json_encode($summary, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) . "\n";
