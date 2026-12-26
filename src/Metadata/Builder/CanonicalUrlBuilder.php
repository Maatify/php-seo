<?php

declare(strict_types=1);

namespace Maatify\Seo\Metadata\Builder;

use Maatify\Seo\Common\Service\HttpUrlEncoder;
use Maatify\Seo\Exception\SeoInvalidArgumentException;

final class CanonicalUrlBuilder
{
    private ?string $baseUrl;
    private string $path = '';

    /** @var array<string, string|int|float|bool|null> */
    private array $queryParams = [];

    public function __construct(?string $baseUrl = null)
    {
        $this->baseUrl = $baseUrl;
    }

    public function setBaseUrl(string $baseUrl): static
    {
        $this->baseUrl = $baseUrl;

        return $this;
    }

    public function setPath(string $path): static
    {
        $this->path = $path;

        return $this;
    }

    /**
     * @param array<string, string|int|float|bool|null> $queryParams
     */
    public function setQueryParams(array $queryParams): static
    {
        $this->queryParams = $queryParams;

        return $this;
    }

    public function addQueryParam(string $key, string|int|float|bool|null $value): static
    {
        $this->queryParams[$key] = $value;

        return $this;
    }

    public function removeQueryParam(string $key): static
    {
        unset($this->queryParams[$key]);

        return $this;
    }

    public function clearQueryParams(): static
    {
        $this->queryParams = [];

        return $this;
    }

    /**
     * @param list<string> $allowedKeys
     */
    public function preserveQueryParams(array $allowedKeys): static
    {
        $allowed = array_flip($allowedKeys);

        $this->queryParams = array_filter(
            $this->queryParams,
            static fn(string $key): bool => isset($allowed[$key]),
            ARRAY_FILTER_USE_KEY,
        );

        return $this;
    }

    public function build(): string
    {
        $url = $this->buildUrlWithoutQueryString();
        $queryString = http_build_query($this->normalizedQueryParams(), '', '&', PHP_QUERY_RFC3986);

        return self::withQuery($url, $queryString);
    }

    /** Returns an empty string when there is no URL to render. */
    public function toHtml(): string
    {
        $url = $this->build();
        if (trim($url) === '') {
            return '';
        }

        $href = htmlspecialchars($url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

        return '<link rel="canonical" href="' . $href . '">';
    }

    /**
     * Returns the value of an HTTP `Link` header, for files without HTML such as a PDF.
     * Returns an empty string when there is no URL.
     *
     * @throws SeoInvalidArgumentException when the URL is not an absolute HTTP or HTTPS URL, or its host is not ASCII
     */
    public function toLinkHeader(): string
    {
        $url = $this->build();

        return trim($url) === '' ? '' : HttpUrlEncoder::toLinkHeaderTarget($url) . '; rel="canonical"';
    }

    private function buildUrlWithoutQueryString(): string
    {
        if ($this->baseUrl === null) {
            return $this->path;
        }

        if ($this->path === '') {
            return $this->baseUrl;
        }

        // The path goes before the query and fragment of the base URL. A fragment of the path wins.
        [$base, $fragment] = explode('#', $this->baseUrl, 2) + [1 => ''];
        [$base, $query] = explode('?', $base, 2) + [1 => ''];
        $url = self::withQuery(rtrim($base, '/') . '/' . ltrim($this->path, '/'), $query);

        return $fragment === '' || str_contains($url, '#') ? $url : $url . '#' . $fragment;
    }

    private static function withQuery(string $url, string $query): string
    {
        if ($query === '') {
            return $url;
        }

        $parts = explode('#', $url, 2);
        $parts[0] .= (str_contains($parts[0], '?') ? '&' : '?') . $query;

        return implode('#', $parts);
    }

    /**
     * @return array<string, string|int|float|bool>
     */
    private function normalizedQueryParams(): array
    {
        $queryParams = [];

        foreach ($this->queryParams as $key => $value) {
            if ($value === null) {
                continue;
            }

            $queryParams[$key] = $value;
        }

        return $queryParams;
    }
}
