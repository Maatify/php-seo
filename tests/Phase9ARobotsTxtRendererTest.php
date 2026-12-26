<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use Maatify\Seo\Exception\SeoInvalidArgumentException;
use Maatify\Seo\Robots\DTO\RobotsRuleDTO;
use Maatify\Seo\Robots\DTO\RobotsTxtDTO;
use Maatify\Seo\Robots\Mapper\RobotsTxtRenderer;

function testPhase9ARobotsTxtRendererTestAssertSameValue(string $label, string $expected, string $actual): void
{
    if ($expected !== $actual) {
        fwrite(STDERR, "Assertion failed: {$label}\nExpected:\n{$expected}\nActual:\n{$actual}\n");
        exit(1);
    }
}

function assertException(string $label, \Closure $callback, string $expectedExceptionClass, string $expectedMessage): void
{
    try {
        $callback();
        fwrite(STDERR, "Assertion failed: {$label}\nExpected exception {$expectedExceptionClass} was not thrown.\n");
        exit(1);
    } catch (\Throwable $e) {
        if (!($e instanceof $expectedExceptionClass)) {
            fwrite(STDERR, "Assertion failed: {$label}\nExpected exception {$expectedExceptionClass}, but got " . get_class($e) . ".\n");
            exit(1);
        }
        if ($e->getMessage() !== $expectedMessage) {
            fwrite(STDERR, "Assertion failed: {$label}\nExpected message:\n{$expectedMessage}\nActual:\n{$e->getMessage()}\n");
            exit(1);
        }
    }
}

$renderer = new RobotsTxtRenderer();

// testRenderSingleRule
$rule = new RobotsRuleDTO(
    userAgent: '*',
    allow: ['/'],
    disallow: ['/admin'],
);
$dto = new RobotsTxtDTO(rules: [$rule]);

$expected = <<<TXT
User-agent: *
Allow: /
Disallow: /admin

TXT;

testPhase9ARobotsTxtRendererTestAssertSameValue('testRenderSingleRule', $expected, $renderer->render($dto));

// testRenderMultipleRules
$rule1 = new RobotsRuleDTO(
    userAgent: '*',
    allow: ['/'],
    disallow: ['/admin'],
);
$rule2 = new RobotsRuleDTO(
    userAgent: 'Googlebot',
    allow: ['/images'],
    disallow: ['/private'],
);
$dto = new RobotsTxtDTO(rules: [$rule1, $rule2]);

$expected = <<<TXT
User-agent: *
Allow: /
Disallow: /admin

User-agent: Googlebot
Allow: /images
Disallow: /private

TXT;

testPhase9ARobotsTxtRendererTestAssertSameValue('testRenderMultipleRules', $expected, $renderer->render($dto));

// testRenderWithSitemapAndComments
$rule = new RobotsRuleDTO(
    userAgent: '*',
    allow: ['/'],
    disallow: ['/admin'],
    comments: ['Rule comment', '', '   '],
);
$dto = new RobotsTxtDTO(
    rules: [$rule],
    sitemaps: ['https://example.com/sitemap.xml'],
    comments: ['Global comment'],
);

$expected = <<<TXT
# Global comment

# Rule comment
User-agent: *
Allow: /
Disallow: /admin

Sitemap: https://example.com/sitemap.xml

TXT;

testPhase9ARobotsTxtRendererTestAssertSameValue('testRenderWithSitemapAndComments', $expected, $renderer->render($dto));

// testRenderWithCrawlDelay
$rule = new RobotsRuleDTO(
    userAgent: '*',
    crawlDelay: 10,
);
$dto = new RobotsTxtDTO(rules: [$rule]);

$expected = <<<TXT
User-agent: *
Crawl-delay: 10
Disallow:

TXT;

testPhase9ARobotsTxtRendererTestAssertSameValue('testRenderWithCrawlDelay', $expected, $renderer->render($dto));

// testSeveralUserAgentsShareOneGroup
$expected = <<<TXT
# Shared rules
User-agent: Googlebot
User-agent: Bingbot
User-agent: Applebot
Disallow: /private

TXT;
testPhase9ARobotsTxtRendererTestAssertSameValue('testSeveralUserAgentsShareOneGroup', $expected, $renderer->render(new RobotsTxtDTO(rules: [
    new RobotsRuleDTO(userAgent: 'Googlebot', disallow: ['/private'], comments: ['Shared rules'], additionalUserAgents: ['Bingbot', 'Applebot']),
])));

// testRuleWithoutPathsDoesNotJoinTheNextGroup
$blockAll = new RobotsRuleDTO(userAgent: '*', disallow: ['/']);
$expected = <<<TXT
User-agent: Googlebot
Disallow:

User-agent: *
Disallow: /

TXT;

foreach ([new RobotsRuleDTO(userAgent: 'Googlebot'), new RobotsRuleDTO(userAgent: 'Googlebot', disallow: [''])] as $unrestricted) {
    testPhase9ARobotsTxtRendererTestAssertSameValue(
        'testRuleWithoutPathsDoesNotJoinTheNextGroup',
        $expected,
        $renderer->render(new RobotsTxtDTO(rules: [$unrestricted, $blockAll])),
    );
}

// testCrawlDelayRuleDoesNotJoinTheNextGroup
$expected = <<<TXT
User-agent: Googlebot
Crawl-delay: 5
Disallow:

User-agent: *
Disallow: /

TXT;

testPhase9ARobotsTxtRendererTestAssertSameValue(
    'testCrawlDelayRuleDoesNotJoinTheNextGroup',
    $expected,
    $renderer->render(new RobotsTxtDTO(rules: [new RobotsRuleDTO(userAgent: 'Googlebot', crawlDelay: 5), $blockAll])),
);

// testHashInPathIsEncoded
$rule = new RobotsRuleDTO(userAgent: '*', allow: ['/a#b#c'], disallow: ['/#/admin', '/done%23']);
$expected = <<<TXT
User-agent: *
Allow: /a%23b%23c
Disallow: /%23/admin
Disallow: /done%23

TXT;

testPhase9ARobotsTxtRendererTestAssertSameValue('testHashInPathIsEncoded', $expected, $renderer->render(new RobotsTxtDTO(rules: [$rule])));

// testEmptyUserAgentThrowsException
assertException(
    'testEmptyUserAgentThrowsException',
    static fn() => new RobotsRuleDTO(userAgent: '   '),
    SeoInvalidArgumentException::class,
    'Field [userAgent] must not be empty.',
);

// testHashInUserAgentThrowsException
foreach (['Good#Bot', '#', 'Bot #note'] as $commentedUserAgent) {
    assertException(
        'testHashInUserAgentThrowsException',
        static fn() => new RobotsRuleDTO(userAgent: $commentedUserAgent),
        SeoInvalidArgumentException::class,
        'Field [userAgent] is invalid: must not contain #, which starts a comment.',
    );
    assertException(
        'testHashInAdditionalUserAgentThrowsException',
        static fn() => new RobotsRuleDTO(userAgent: '*', additionalUserAgents: ['Bingbot', $commentedUserAgent]),
        SeoInvalidArgumentException::class,
        'Field [additionalUserAgents 1] is invalid: must not contain #, which starts a comment.',
    );
}

// testEmptyAllowPathThrowsException
assertException(
    'testEmptyAllowPathThrowsException',
    static fn() => new RobotsRuleDTO(userAgent: '*', allow: ['/valid', '  ']),
    SeoInvalidArgumentException::class,
    'Field [allow path] must not be empty.',
);

// testBlankDisallowPathThrowsException
assertException(
    'testBlankDisallowPathThrowsException',
    static fn() => new RobotsRuleDTO(userAgent: '*', disallow: ['   ']),
    SeoInvalidArgumentException::class,
    'Field [disallow path] must not be empty.',
);

// testInvalidCrawlDelayThrowsException
assertException(
    'testInvalidCrawlDelayThrowsException',
    static fn() => new RobotsRuleDTO(userAgent: '*', crawlDelay: -5),
    SeoInvalidArgumentException::class,
    'Field [crawlDelay] is invalid: must be greater than or equal to 0.',
);

// testInvalidSitemapThrowsException
assertException(
    'testInvalidSitemapThrowsException',
    static fn() => new RobotsTxtDTO(sitemaps: ['not-a-url']),
    SeoInvalidArgumentException::class,
    'URL [not-a-url] is invalid.',
);

// testOnlySitemap
$dto = new RobotsTxtDTO(
    sitemaps: ['https://example.com/sitemap.xml'],
);

$expected = <<<TXT
Sitemap: https://example.com/sitemap.xml

TXT;

testPhase9ARobotsTxtRendererTestAssertSameValue('testOnlySitemap', $expected, $renderer->render($dto));

// testOnlyComments
$dto = new RobotsTxtDTO(
    comments: ['Just a comment'],
);

$expected = <<<TXT
# Just a comment

TXT;

testPhase9ARobotsTxtRendererTestAssertSameValue('testOnlyComments', $expected, $renderer->render($dto));

echo "Phase 9A RobotsTxtRenderer tests passed.\n";
