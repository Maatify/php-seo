<?php

declare(strict_types=1);

namespace Maatify\Seo\JsonLd\Builder;

use Maatify\Seo\JsonLd\Builder\Concerns\HasTypedValueNormalization;

final class SearchResultsPageJsonLdBuilder extends AbstractJsonLdBuilder
{
    use HasTypedValueNormalization;

    /** @var list<array<string, mixed>>|null */
    private ?array $results = null;
    private ?string $query = null;

    public function __construct()
    {
        parent::__construct([
            '@context' => 'https://schema.org',
            '@type' => 'SearchResultsPage',
        ]);
    }

    public function setName(string $name): static
    {
        return $this->set('name', $name);
    }
    public function setUrl(string $url): static
    {
        return $this->set('url', $url);
    }
    public function setDescription(string $description): static
    {
        return $this->set('description', $description);
    }
    /** @param string|array<string, mixed>|list<mixed> $website */
    public function setIsPartOf(string|array $website): static
    {
        return $this->set('isPartOf', $this->normalizeTypedValues($website, 'WebSite', 'url'));
    }
    /** @param string|array<string, mixed>|list<mixed> $breadcrumb */
    public function setBreadcrumb(string|array $breadcrumb): static
    {
        return $this->set('breadcrumb', $this->normalizeTypedValues($breadcrumb, 'BreadcrumbList', '@id'));
    }
    /** @param string|array<string, mixed>|list<mixed> $image */
    public function setPrimaryImageOfPage(string|array $image): static
    {
        return $this->set('primaryImageOfPage', $this->normalizeTypedValues($image, 'ImageObject', 'url'));
    }
    public function setDatePublished(string $datePublished): static
    {
        return $this->set('datePublished', $datePublished);
    }
    public function setDateModified(string $dateModified): static
    {
        return $this->set('dateModified', $dateModified);
    }
    /** @param string|array<string, mixed>|list<mixed> $about */
    public function setAbout(string|array $about): static
    {
        return $this->set('about', $this->normalizeTypedValues($about, 'Thing'));
    }
    /** @param string|array<string, mixed>|list<mixed> $mainEntity */
    public function setMainEntity(string|array $mainEntity): static
    {
        return $this->set('mainEntity', $this->normalizeTypedValues($mainEntity, 'Thing'));
    }

    /** Adds a `SearchAction` with this query to the page's `mainEntity`. */
    public function setQuery(string $query): static
    {
        $this->query = $query;

        return $this->setSearchEntities();
    }

    /**
     * Adds an `ItemList` with these results to the page's `mainEntity`.
     *
     * @param array<int, string|array<string, mixed>> $items
     */
    public function setItemListElement(array $items): static
    {
        $normalized = [];
        foreach (array_values($items) as $item) {
            $normalized[] = $this->normalizeResult($item, count($normalized) + 1);
        }
        $this->results = $normalized;

        return $this->setSearchEntities();
    }

    /** @param string|array<string, mixed> $item */
    public function addResult(string|array $item, ?string $name = null): static
    {
        $this->results[] = $this->normalizeResult($item, count($this->results ?? []) + 1, $name);

        return $this->setSearchEntities();
    }

    /** `SearchResultsPage` has no `query` or `itemListElement`, so both go under `mainEntity` with their own types. */
    private function setSearchEntities(): static
    {
        $entities = [];
        if ($this->results !== null) {
            $entities[] = ['@type' => 'ItemList', 'itemListElement' => $this->results];
        }
        if ($this->query !== null) {
            $entities[] = ['@type' => 'SearchAction', 'query' => $this->query];
        }

        return $this->set('mainEntity', count($entities) === 1 ? $entities[0] : $entities);
    }

    /**
     * @param string|array<string, mixed> $item
     * @return array<string, mixed>
     */
    private function normalizeResult(string|array $item, int $position, ?string $name = null): array
    {
        if (is_array($item) && ($item['@type'] ?? null) === 'ListItem') {
            $item['position'] = $position;
            if ($name !== null && !isset($item['name'])) {
                $item['name'] = $name;
            }
            return $item;
        }
        $listItem = ['@type' => 'ListItem', 'position' => $position, 'item' => $item];
        if ($name !== null) {
            $listItem['name'] = $name;
        }
        return $listItem;
    }
}
