<?php

declare(strict_types=1);

namespace Maatify\Seo\JsonLd\Builder;

use Maatify\Seo\JsonLd\Builder\Concerns\CombinesMainEntity;
use Maatify\Seo\JsonLd\Builder\Concerns\HasTypedValueNormalization;

final class SearchResultsPageJsonLdBuilder extends AbstractJsonLdBuilder
{
    use CombinesMainEntity;
    use HasTypedValueNormalization;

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
    /** @param string|array<string, mixed>|list<mixed>|JsonLdBuilderInterface $website */
    public function setIsPartOf(string|array|JsonLdBuilderInterface $website): static
    {
        return $this->set('isPartOf', $this->normalizeTypedValues($website, 'WebSite', 'url'));
    }
    /** @param string|array<string, mixed>|list<mixed>|JsonLdBuilderInterface $breadcrumb */
    public function setBreadcrumb(string|array|JsonLdBuilderInterface $breadcrumb): static
    {
        return $this->set('breadcrumb', $this->normalizeTypedValues($breadcrumb, 'BreadcrumbList', '@id'));
    }
    /** @param string|array<string, mixed>|list<mixed>|JsonLdBuilderInterface $image */
    public function setPrimaryImageOfPage(string|array|JsonLdBuilderInterface $image): static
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
    /** @param string|array<string, mixed>|list<mixed>|JsonLdBuilderInterface $about */
    public function setAbout(string|array|JsonLdBuilderInterface $about): static
    {
        return $this->set('about', $this->normalizeTypedValues($about, 'Thing'));
    }
    /** @param string|array<string, mixed>|list<mixed>|JsonLdBuilderInterface $mainEntity */
    public function setMainEntity(string|array|JsonLdBuilderInterface $mainEntity): static
    {
        return $this->set('mainEntity', $this->normalizeTypedValues($mainEntity, 'Thing'));
    }

    /** Adds a `SearchAction` with this query to the page's `mainEntity`. A second call replaces it. */
    public function setQuery(string $query): static
    {
        return $this->addMainEntity('query', ['@type' => 'SearchAction', 'query' => $query]);
    }

    /**
     * Adds an `ItemList` with these results to the page's `mainEntity`. A second call replaces it.
     *
     * @param array<int, string|array<string, mixed>|JsonLdBuilderInterface> $items
     */
    public function setItemListElement(array $items): static
    {
        $normalized = [];
        foreach (array_values($items) as $item) {
            $normalized[] = $this->normalizeResult($item, count($normalized) + 1);
        }

        return $this->setResults($normalized);
    }

    /**
     * Adds a result to the `ItemList` in the page's `mainEntity`.
     *
     * @param string|array<string, mixed>|JsonLdBuilderInterface $item
     */
    public function addResult(string|array|JsonLdBuilderInterface $item, ?string $name = null): static
    {
        $results = $this->results();
        $results[] = $this->normalizeResult($item, count($results) + 1, $name);

        return $this->setResults($results);
    }

    /** @return list<mixed> */
    private function results(): array
    {
        $itemList = $this->addedMainEntities['itemList'] ?? null;
        $results = is_array($itemList) ? $itemList['itemListElement'] ?? null : null;

        return is_array($results) ? array_values($results) : [];
    }

    /**
     * `SearchResultsPage` has no `itemListElement`, so the results go in an `ItemList`.
     *
     * @param list<mixed> $results
     */
    private function setResults(array $results): static
    {
        return $this->addMainEntity('itemList', ['@type' => 'ItemList', 'itemListElement' => $results]);
    }

    /**
     * @param string|array<string, mixed>|JsonLdBuilderInterface $item
     * @return array<string, mixed>
     */
    private function normalizeResult(string|array|JsonLdBuilderInterface $item, int $position, ?string $name = null): array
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
