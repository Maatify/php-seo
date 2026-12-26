<?php

declare(strict_types=1);

namespace Maatify\Seo\Robots\DTO;

use Maatify\Seo\Exception\SeoInvalidArgumentException;

final readonly class RobotsRuleDTO
{
    /**
     * @param string $userAgent crawler name or `*`, without `#`
     * @param list<string> $allow
     * @param list<string> $disallow An empty string is the RFC 9309 empty pattern, which restricts nothing.
     * @param int|float|null $crawlDelay
     * @param list<string> $comments
     * @param list<string> $additionalUserAgents other crawlers that follow the same rule
     */
    public function __construct(
        public string $userAgent,
        public array $allow = [],
        public array $disallow = [],
        public int|float|null $crawlDelay = null,
        public array $comments = [],
        public array $additionalUserAgents = [],
    ) {
        self::assertUserAgent($this->userAgent, 'userAgent');
        foreach ($this->additionalUserAgents as $index => $additionalUserAgent) {
            self::assertUserAgent($additionalUserAgent, "additionalUserAgents {$index}");
        }

        foreach ($this->allow as $index => $path) {
            if (trim($path) === '') {
                throw SeoInvalidArgumentException::emptyField('allow path');
            }
            self::assertSafeValue($path, "allow path {$index}");
        }

        foreach ($this->disallow as $index => $path) {
            if ($path !== '' && trim($path) === '') {
                throw SeoInvalidArgumentException::emptyField('disallow path');
            }
            self::assertSafeValue($path, "disallow path {$index}");
        }

        foreach ($this->comments as $index => $comment) {
            self::assertSafeValue($comment, "comment {$index}");
        }

        if ($this->crawlDelay !== null && $this->crawlDelay < 0) {
            throw SeoInvalidArgumentException::invalidValue('crawlDelay', 'must be greater than or equal to 0.');
        }
    }

    private static function assertUserAgent(string $userAgent, string $field): void
    {
        if (trim($userAgent) === '') {
            throw SeoInvalidArgumentException::emptyField($field);
        }
        if (str_contains($userAgent, '#')) {
            throw SeoInvalidArgumentException::invalidValue($field, 'must not contain #, which starts a comment.');
        }
        self::assertSafeValue($userAgent, $field);
    }

    private static function assertSafeValue(string $value, string $field): void
    {
        if (preg_match('/[\x00-\x1F\x7F]/', $value) === 1) {
            throw SeoInvalidArgumentException::invalidValue($field, 'Control characters are not allowed.');
        }
    }
}
