<?php

declare(strict_types=1);

namespace Maatify\Seo\JsonLd\Builder;

use Maatify\Seo\JsonLd\Builder\Concerns\HasTypedValueNormalization;

final class ProductGroupJsonLdBuilder extends AbstractJsonLdBuilder
{
    use HasTypedValueNormalization;

    public function __construct()
    {
        parent::__construct([
            '@context' => 'https://schema.org',
            '@type' => 'ProductGroup',
        ]);
    }

    public function setName(string $name): static
    {
        return $this->set('name', $name);
    }

    public function setDescription(string $description): static
    {
        return $this->set('description', $description);
    }

    /** @param string|array<int|string, mixed>|JsonLdBuilderInterface $brand */
    public function setBrand(string|array|JsonLdBuilderInterface $brand): static
    {
        if (is_string($brand)) {
            $brand = [
                '@type' => 'Brand',
                'name' => $brand,
            ];
        }

        return $this->set('brand', $brand);
    }

    public function setUrl(string $url): static
    {
        return $this->set('url', $url);
    }

    public function setProductGroupID(string $id): static
    {
        return $this->set('productGroupID', $id);
    }

    /** @param array<int, string> $properties */
    public function setVariesBy(array $properties): static
    {
        return $this->set('variesBy', $properties);
    }

    /** @param array<int|string, mixed>|JsonLdBuilderInterface ...$variants */
    public function setHasVariant(array|JsonLdBuilderInterface ...$variants): static
    {
        // Unpacking an array with string keys gives those keys to the arguments.
        $variants = array_values($variants);
        if ($variants === []) {
            return $this;
        }

        if (count($variants) === 1 && is_array($variants[0]) && $variants[0] === []) {
            return $this;
        }

        $nodes = $variants;
        $first = is_array($variants[0]) ? $this->reindexList($variants[0]) : null;
        if (count($variants) === 1 && $first !== null && array_is_list($first)) {
            $nodes = $first;
        }

        return $this->set('hasVariant', count($nodes) === 1 ? $nodes[0] : $nodes);
    }

    /** @param array<int|string, mixed>|JsonLdBuilderInterface $variant */
    public function addVariant(array|JsonLdBuilderInterface $variant): static
    {
        $variants = $this->existingValues('hasVariant');

        return $this->set('hasVariant', $variants === [] ? $variant : [...$variants, $variant]);
    }

    /** @param array<string, mixed>|list<mixed>|JsonLdBuilderInterface $aggregateRating */
    public function setAggregateRating(array|JsonLdBuilderInterface $aggregateRating): static
    {
        return $this->set('aggregateRating', $this->normalizeTypedValues($aggregateRating, 'AggregateRating'));
    }

    /** @param array<string, mixed>|list<mixed>|JsonLdBuilderInterface $review */
    public function setReview(array|JsonLdBuilderInterface $review): static
    {
        return $this->set('review', $this->normalizeTypedValues($review, 'Review'));
    }

    public function setHasAdultConsideration(string $hasAdultConsideration): static
    {
        return $this->set('hasAdultConsideration', $hasAdultConsideration);
    }
}
