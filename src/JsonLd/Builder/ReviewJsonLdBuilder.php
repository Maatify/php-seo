<?php

declare(strict_types=1);

namespace Maatify\Seo\JsonLd\Builder;

use Maatify\Seo\JsonLd\Builder\Concerns\HasTypedValueNormalization;

final class ReviewJsonLdBuilder extends AbstractJsonLdBuilder
{
    use HasTypedValueNormalization;

    public function __construct()
    {
        parent::__construct([
            '@context' => 'https://schema.org',
            '@type' => 'Review',
        ]);
    }

    /**
     * A string, also inside a list, becomes a `Thing` with that name. For a Google review snippet, pass a node or builder of a supported type.
     *
     * @param string|array<string, mixed>|list<mixed>|JsonLdBuilderInterface $itemReviewed
     */
    public function setItemReviewed(string|array|JsonLdBuilderInterface $itemReviewed): static
    {
        $itemReviewed = is_array($itemReviewed) ? $this->reindexList($itemReviewed) : $itemReviewed;
        $toNode = static fn(mixed $item): mixed => is_string($item) ? ['@type' => 'Thing', 'name' => $item] : $item;

        return $this->set('itemReviewed', is_array($itemReviewed) && array_is_list($itemReviewed) ? array_map($toNode, $itemReviewed) : $toNode($itemReviewed));
    }

    /** @param int|float|string|array<string, mixed>|list<mixed>|JsonLdBuilderInterface $rating */
    public function setReviewRating(int|float|string|array|JsonLdBuilderInterface $rating, ?float $bestRating = null, ?float $worstRating = null): static
    {
        $toNode = static fn(mixed $value): mixed => is_int($value) || is_float($value) ? ['@type' => 'Rating', 'ratingValue' => $value] : $value;
        $rating = is_array($rating) ? $this->reindexList($rating) : $rating;
        $isList = is_array($rating) && array_is_list($rating);
        /** @var string|array<string, mixed>|list<mixed>|JsonLdBuilderInterface $value */
        $value = $isList ? array_map($toNode, $rating) : $toNode($rating);
        $ratings = $this->normalizeTypedValues($value, 'Rating', 'ratingValue');
        $bounds = array_filter(['bestRating' => $bestRating, 'worstRating' => $worstRating], static fn(?float $bound): bool => $bound !== null);

        $withBounds = function (mixed $item) use ($bounds): mixed {
            if ($item instanceof JsonLdBuilderInterface && $bounds !== []) {
                // Leave the caller's builder unchanged.
                $item = clone $item;
                foreach ($bounds as $key => $bound) {
                    $item->set($key, $bound);
                }
            }

            if (!is_array($item) || $bounds === []) {
                return $item;
            }

            /** @var array<string, mixed> $item */
            return $this->defaultTypedValue(array_replace($item, $bounds), 'Rating');
        };

        return $this->set('reviewRating', is_array($ratings) && array_is_list($ratings) ? array_map($withBounds, $ratings) : $withBounds($ratings));
    }

    /** @param string|array<string, mixed>|list<mixed>|JsonLdBuilderInterface $author */
    public function setAuthor(string|array|JsonLdBuilderInterface $author): static
    {
        return $this->set('author', $this->normalizeTypedValues($author, 'Person'));
    }

    public function setName(string $name): static
    {
        return $this->set('name', $name);
    }

    public function setReviewBody(string $reviewBody): static
    {
        return $this->set('reviewBody', $reviewBody);
    }

    public function setDatePublished(string $datePublished): static
    {
        return $this->set('datePublished', $datePublished);
    }

    /** @param string|array<string, mixed>|list<mixed>|JsonLdBuilderInterface $publisher */
    public function setPublisher(string|array|JsonLdBuilderInterface $publisher): static
    {
        return $this->set('publisher', $this->normalizeTypedValues($publisher, 'Organization'));
    }

    /** @param array<string, mixed>|list<mixed>|JsonLdBuilderInterface $positiveNotes */
    public function setPositiveNotes(array|JsonLdBuilderInterface $positiveNotes): static
    {
        return $this->set('positiveNotes', $this->normalizeTypedValues($positiveNotes, 'ItemList'));
    }

    /** @param array<string, mixed>|list<mixed>|JsonLdBuilderInterface $negativeNotes */
    public function setNegativeNotes(array|JsonLdBuilderInterface $negativeNotes): static
    {
        return $this->set('negativeNotes', $this->normalizeTypedValues($negativeNotes, 'ItemList'));
    }
}
