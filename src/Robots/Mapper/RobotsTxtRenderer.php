<?php

declare(strict_types=1);

namespace Maatify\Seo\Robots\Mapper;

use Maatify\Seo\Robots\DTO\RobotsRuleDTO;
use Maatify\Seo\Robots\DTO\RobotsTxtDTO;

final class RobotsTxtRenderer
{
    public function render(RobotsTxtDTO $robotsTxt): string
    {
        $lines = [];

        foreach ($robotsTxt->comments as $comment) {
            $comment = trim($comment);
            if ($comment !== '') {
                $lines[] = "# {$comment}";
            }
        }

        if (count($lines) > 0 && (count($robotsTxt->rules) > 0 || count($robotsTxt->sitemaps) > 0)) {
            $lines[] = '';
        }

        $ruleBlocks = [];
        foreach ($robotsTxt->rules as $rule) {
            $ruleBlocks[] = $this->renderRule($rule);
        }

        if (count($ruleBlocks) > 0) {
            $lines[] = implode("\n\n", $ruleBlocks);
        }

        if (count($robotsTxt->sitemaps) > 0) {
            if (count($lines) > 0 && end($lines) !== '') {
                $lines[] = '';
            }
            foreach ($robotsTxt->sitemaps as $sitemap) {
                $lines[] = "Sitemap: {$sitemap}";
            }
        }

        return trim(implode("\n", $lines)) . "\n";
    }

    public function renderRule(RobotsRuleDTO $rule): string
    {
        $lines = [];

        foreach ($rule->comments as $comment) {
            $comment = trim($comment);
            if ($comment !== '') {
                $lines[] = "# {$comment}";
            }
        }

        foreach ([$rule->userAgent, ...$rule->additionalUserAgents] as $userAgent) {
            $lines[] = "User-agent: {$userAgent}";
        }

        if ($rule->crawlDelay !== null) {
            $lines[] = "Crawl-delay: {$rule->crawlDelay}";
        }

        foreach ($rule->allow as $allow) {
            $lines[] = 'Allow: ' . self::encodePath($allow);
        }

        foreach ($rule->disallow as $disallow) {
            $lines[] = $disallow === '' ? 'Disallow:' : 'Disallow: ' . self::encodePath($disallow);
        }

        // Without a rule line, crawlers merge this user agent into the next group.
        if ($rule->allow === [] && $rule->disallow === []) {
            $lines[] = 'Disallow:';
        }

        return implode("\n", $lines);
    }

    /** Crawlers read an unencoded "#" as the start of a comment, which would shorten and widen the rule. */
    private static function encodePath(string $path): string
    {
        return str_replace('#', '%23', $path);
    }
}
