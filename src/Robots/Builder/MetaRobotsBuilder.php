<?php

declare(strict_types=1);

namespace Maatify\Seo\Robots\Builder;

use Maatify\Seo\Exception\SeoInvalidArgumentException;

/**
 * Builds an ordered, duplicate-free robots meta directive list.
 */
final class MetaRobotsBuilder
{
    private const DIRECTIVE_ALL = 'all';
    private const DIRECTIVE_NONE = 'none';
    private const DIRECTIVE_INDEX = 'index';
    private const DIRECTIVE_NOINDEX = 'noindex';
    private const DIRECTIVE_INDEXIFEMBEDDED = 'indexifembedded';
    private const DIRECTIVE_FOLLOW = 'follow';
    private const DIRECTIVE_NOFOLLOW = 'nofollow';
    private const DIRECTIVE_NOARCHIVE = 'noarchive';
    private const DIRECTIVE_NOSNIPPET = 'nosnippet';
    private const DIRECTIVE_NOIMAGEINDEX = 'noimageindex';
    private const DIRECTIVE_NOTRANSLATE = 'notranslate';
    private const PREFIX_MAX_SNIPPET = 'max-snippet:';
    private const PREFIX_MAX_IMAGE_PREVIEW = 'max-image-preview:';
    private const PREFIX_MAX_VIDEO_PREVIEW = 'max-video-preview:';
    private const PREFIX_UNAVAILABLE_AFTER = 'unavailable_after:';

    /** @var list<string> */
    private array $directives = [];

    public function __construct() {}

    /**
     * Allow search engines to index the page and remove any noindex directive.
     */
    public function index(): static
    {
        return $this->expandCombined()->addExclusive(self::DIRECTIVE_INDEX, [self::DIRECTIVE_NOINDEX]);
    }

    /**
     * Prevent search engines from indexing the page and remove any index directive.
     */
    public function noIndex(): static
    {
        return $this->expandCombined()->addExclusive(self::DIRECTIVE_NOINDEX, [self::DIRECTIVE_INDEX]);
    }

    /**
     * Allow search engines to follow links and remove any nofollow directive.
     */
    public function follow(): static
    {
        return $this->expandCombined()->addExclusive(self::DIRECTIVE_FOLLOW, [self::DIRECTIVE_NOFOLLOW]);
    }

    /**
     * Prevent search engines from following links and remove any follow directive.
     */
    public function noFollow(): static
    {
        return $this->expandCombined()->addExclusive(self::DIRECTIVE_NOFOLLOW, [self::DIRECTIVE_FOLLOW]);
    }

    /**
     * Preserve the generic noarchive compatibility directive.
     *
     * Google no longer offers the cached-link feature this directive historically controlled.
     */
    public function noArchive(): static
    {
        return $this->add(self::DIRECTIVE_NOARCHIVE);
    }

    /**
     * Allow indexing of embedded content when the page itself is noindexed.
     */
    public function indexifembedded(): static
    {
        return $this->add(self::DIRECTIVE_INDEXIFEMBEDDED);
    }

    /**
     * Prevent search engines from showing text snippets or video previews.
     */
    public function noSnippet(): static
    {
        return $this->add(self::DIRECTIVE_NOSNIPPET);
    }

    /**
     * Prevent search engines from indexing images on the page.
     */
    public function noImageIndex(): static
    {
        return $this->add(self::DIRECTIVE_NOIMAGEINDEX);
    }

    /**
     * Prevent search engines from offering translated versions of the page.
     */
    public function noTranslate(): static
    {
        return $this->add(self::DIRECTIVE_NOTRANSLATE);
    }

    /**
     * Set the maximum snippet length in characters.
     *
     * @throws SeoInvalidArgumentException When $value is less than -1.
     */
    public function maxSnippet(int $value): static
    {
        $this->assertAtLeastMinusOne($value, 'max-snippet');

        return $this->replacePrefixed(self::PREFIX_MAX_SNIPPET, self::PREFIX_MAX_SNIPPET . $value);
    }

    /**
     * Set the maximum image preview size.
     *
     * @throws SeoInvalidArgumentException When $value is not none, standard, or large.
     */
    public function maxImagePreview(string $value): static
    {
        if (!in_array($value, ['none', 'standard', 'large'], true)) {
            throw SeoInvalidArgumentException::invalidValue('max-image-preview', 'Allowed values are: none, standard, large.');
        }

        return $this->replacePrefixed(self::PREFIX_MAX_IMAGE_PREVIEW, self::PREFIX_MAX_IMAGE_PREVIEW . $value);
    }

    /**
     * Set the maximum video preview length in seconds.
     *
     * @throws SeoInvalidArgumentException When $value is less than -1.
     */
    public function maxVideoPreview(int $value): static
    {
        $this->assertAtLeastMinusOne($value, 'max-video-preview');

        return $this->replacePrefixed(self::PREFIX_MAX_VIDEO_PREVIEW, self::PREFIX_MAX_VIDEO_PREVIEW . $value);
    }

    /**
     * Set an unavailable_after directive using the caller-provided date string.
     */
    public function unavailableAfter(string $value): static
    {
        return $this->replacePrefixed(self::PREFIX_UNAVAILABLE_AFTER, self::PREFIX_UNAVAILABLE_AFTER . $value);
    }

    /**
     * Add an arbitrary directive while preserving uniqueness and known exclusivity rules.
     *
     * `none` means `noindex, nofollow`, and `all` means `index, follow`, so each one replaces those four rules.
     * Known names are not case-sensitive. A comma separates directives, but all text after `unavailable_after:`
     * belongs to its date, because a date can contain a comma. Give that directive last or in its own call.
     */
    public function add(string $directive): static
    {
        $date = [];
        if (preg_match('/(?:^|,)\s*unavailable_after:/i', $directive, $match, PREG_OFFSET_CAPTURE) === 1) {
            $date = [ltrim(substr($directive, $match[0][1]), ',')];
            $directive = substr($directive, 0, $match[0][1]);
        }
        foreach ([...explode(',', $directive), ...$date] as $single) {
            $this->addSingle(trim($single));
        }

        return $this;
    }

    private function addSingle(string $directive): static
    {
        if ($directive === '') {
            return $this;
        }

        $directive = $this->withKnownNameInLowerCase($directive);

        return match ($directive) {
            self::DIRECTIVE_ALL, self::DIRECTIVE_NONE => $this->addExclusive($directive, [
                self::DIRECTIVE_ALL,
                self::DIRECTIVE_NONE,
                self::DIRECTIVE_INDEX,
                self::DIRECTIVE_NOINDEX,
                self::DIRECTIVE_FOLLOW,
                self::DIRECTIVE_NOFOLLOW,
            ]),
            self::DIRECTIVE_INDEX => $this->index(),
            self::DIRECTIVE_NOINDEX => $this->noIndex(),
            self::DIRECTIVE_FOLLOW => $this->follow(),
            self::DIRECTIVE_NOFOLLOW => $this->noFollow(),
            default => $this->addUniqueReplacingMatchingPrefix($directive),
        };
    }

    /** Crawlers read rule names without regard to case. A custom directive stays as given. */
    private function withKnownNameInLowerCase(string $directive): string
    {
        $lowerCase = strtolower($directive);
        if (str_starts_with($lowerCase, self::PREFIX_UNAVAILABLE_AFTER)) {
            return self::PREFIX_UNAVAILABLE_AFTER . substr($directive, strlen(self::PREFIX_UNAVAILABLE_AFTER));
        }

        $isKnown = in_array($lowerCase, [
            self::DIRECTIVE_ALL,
            self::DIRECTIVE_NONE,
            self::DIRECTIVE_INDEX,
            self::DIRECTIVE_NOINDEX,
            self::DIRECTIVE_INDEXIFEMBEDDED,
            self::DIRECTIVE_FOLLOW,
            self::DIRECTIVE_NOFOLLOW,
            self::DIRECTIVE_NOARCHIVE,
            self::DIRECTIVE_NOSNIPPET,
            self::DIRECTIVE_NOIMAGEINDEX,
            self::DIRECTIVE_NOTRANSLATE,
        ], true);
        foreach ([self::PREFIX_MAX_SNIPPET, self::PREFIX_MAX_IMAGE_PREVIEW, self::PREFIX_MAX_VIDEO_PREVIEW] as $prefix) {
            $isKnown = $isKnown || str_starts_with($lowerCase, $prefix);
        }

        return $isKnown ? $lowerCase : $directive;
    }

    /**
     * Remove an exact directive string when present.
     */
    public function remove(string $directive): static
    {
        $this->directives = array_values(array_filter(
            $this->directives,
            static fn(string $existing): bool => $existing !== $directive,
        ));

        return $this;
    }

    /**
     * Remove all directives.
     */
    public function clear(): static
    {
        $this->directives = [];

        return $this;
    }

    /**
     * Determine whether an exact directive string exists.
     */
    public function has(string $directive): bool
    {
        return in_array($directive, $this->directives, true);
    }

    /**
     * @return list<string>
     */
    public function toArray(): array
    {
        return $this->directives;
    }

    /**
     * Render directives as a comma-separated robots content string.
     */
    public function build(): string
    {
        return implode(', ', $this->directives);
    }

    /**
     * Render directives as a comma-separated robots content string.
     */
    public function __toString(): string
    {
        return $this->build();
    }

    /**
     * Render an escaped robots meta tag.
     *
     * @param string $name `robots` for all crawlers, or one crawler, such as `googlebot` or `googlebot-news`
     *
     * @throws SeoInvalidArgumentException when the name holds characters other than letters, digits, "-", and "_"
     */
    public function toHtml(string $name = 'robots'): string
    {
        if (preg_match('/\A[A-Za-z0-9_-]+\z/', $name) !== 1) {
            throw SeoInvalidArgumentException::invalidValue('name', 'Expected a crawler name of letters, digits, "-", and "_".');
        }

        $content = htmlspecialchars($this->build(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

        return '<meta name="' . $name . '" content="' . $content . '">';
    }

    /**
     * Split `none` or `all` into its two rules, so that changing one of them keeps the other.
     */
    private function expandCombined(): static
    {
        $expanded = [];
        foreach ($this->directives as $directive) {
            array_push($expanded, ...match ($directive) {
                self::DIRECTIVE_NONE => [self::DIRECTIVE_NOINDEX, self::DIRECTIVE_NOFOLLOW],
                self::DIRECTIVE_ALL => [self::DIRECTIVE_INDEX, self::DIRECTIVE_FOLLOW],
                default => [$directive],
            });
        }
        $this->directives = $expanded;

        return $this;
    }

    /**
     * @param list<string> $excludedDirectives
     */
    private function addExclusive(string $directive, array $excludedDirectives): static
    {
        foreach ($excludedDirectives as $excludedDirective) {
            $this->remove($excludedDirective);
        }

        return $this->addUnique($directive);
    }

    private function addUniqueReplacingMatchingPrefix(string $directive): static
    {
        foreach ([self::PREFIX_MAX_SNIPPET, self::PREFIX_MAX_IMAGE_PREVIEW, self::PREFIX_MAX_VIDEO_PREVIEW, self::PREFIX_UNAVAILABLE_AFTER] as $prefix) {
            if (str_starts_with($directive, $prefix)) {
                return $this->replacePrefixed($prefix, $directive);
            }
        }

        return $this->addUnique($directive);
    }

    private function replacePrefixed(string $prefix, string $directive): static
    {
        $this->directives = array_values(array_filter(
            $this->directives,
            static fn(string $existing): bool => !str_starts_with($existing, $prefix),
        ));

        return $this->addUnique($directive);
    }

    private function addUnique(string $directive): static
    {
        if (!$this->has($directive)) {
            $this->directives[] = $directive;
        }

        return $this;
    }

    private function assertAtLeastMinusOne(int $value, string $field): void
    {
        if ($value < -1) {
            throw SeoInvalidArgumentException::invalidValue($field, 'Value must be greater than or equal to -1.');
        }
    }
}
