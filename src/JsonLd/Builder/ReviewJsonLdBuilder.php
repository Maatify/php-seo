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

    /** @param string|array<string, mixed> $itemReviewed */
    public function setItemReviewed(string|array $itemReviewed): static
    {
        return $this->set('itemReviewed', $itemReviewed);
    }

    /** @param int|float|string|array<string, mixed>|list<mixed> $rating */
    public function setReviewRating(int|float|string|array $rating, ?float $bestRating = null, ?float $worstRating = null): static
    {
        $toNode = static fn(mixed $value): mixed => is_int($value) || is_float($value) ? ['@type' => 'Rating', 'ratingValue' => $value] : $value;
        $isList = is_array($rating) && array_is_list($rating);
        /** @var string|array<string, mixed>|list<mixed> $value */
        $value = $isList ? array_map($toNode, $rating) : $toNode($rating);
        $ratings = $this->normalizeTypedValues($value, 'Rating', 'ratingValue');
        $bounds = array_filter(['bestRating' => $bestRating, 'worstRating' => $worstRating], static fn(?float $bound): bool => $bound !== null);

        return $this->set('reviewRating', array_is_list($ratings)
            ? array_map(static fn(mixed $item): mixed => is_array($item) ? array_replace($item, $bounds) : $item, $ratings)
            : array_replace($ratings, $bounds));
    }

    /** @param string|array<string, mixed>|list<mixed> $author */
    public function setAuthor(string|array $author): static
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

    /** @param string|array<string, mixed>|list<mixed> $publisher */
    public function setPublisher(string|array $publisher): static
    {
        return $this->set('publisher', $this->normalizeTypedValues($publisher, 'Organization'));
    }
}
