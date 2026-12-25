<?php

declare(strict_types=1);

namespace Maatify\Seo\JsonLd\Builder;

use Maatify\Seo\JsonLd\Builder\Concerns\HasTypedValueNormalization;

final class MovieJsonLdBuilder extends AbstractJsonLdBuilder
{
    use HasTypedValueNormalization;

    public function __construct()
    {
        parent::__construct([
            '@context' => 'https://schema.org',
            '@type' => 'Movie',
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
    /** @param string|array<int, string>|array<string, mixed>|JsonLdBuilderInterface $image */
    public function setImage(string|array|JsonLdBuilderInterface $image): static
    {
        return $this->set('image', $image);
    }
    public function setDescription(string $description): static
    {
        return $this->set('description', $description);
    }
    /** @param string|array<string, mixed>|list<mixed>|JsonLdBuilderInterface $director */
    public function setDirector(string|array|JsonLdBuilderInterface $director): static
    {
        return $this->set('director', $this->normalizeTypedValues($director, 'Person'));
    }
    /** @param array<int, string|array<string, mixed>|JsonLdBuilderInterface> $actors */
    public function setActors(array $actors): static
    {
        /** @var list<array<string, mixed>|JsonLdBuilderInterface> $normalizedActors */
        $normalizedActors = [];
        foreach ($actors as $actor) {
            $normalizedActors[] = $this->normalizePerson($actor);
        }

        return $this->set('actor', $normalizedActors);
    }
    /** @param string|array<string, mixed>|JsonLdBuilderInterface $actor */
    public function addActor(string|array|JsonLdBuilderInterface $actor): static
    {
        return $this->appendValue('actor', $this->normalizePerson($actor));
    }
    /** @param string|array<string, mixed>|list<mixed>|JsonLdBuilderInterface $productionCompany */
    public function setProductionCompany(string|array|JsonLdBuilderInterface $productionCompany): static
    {
        return $this->set('productionCompany', $this->normalizeTypedValues($productionCompany, 'Organization'));
    }
    public function setDatePublished(string $datePublished): static
    {
        return $this->set('datePublished', $datePublished);
    }
    public function setDuration(string $duration): static
    {
        return $this->set('duration', $duration);
    }
    /** @param string|array<int, string> $genre */
    public function setGenre(string|array $genre): static
    {
        return $this->set('genre', $genre);
    }
    /** @param array<string, mixed>|list<mixed>|JsonLdBuilderInterface $aggregateRating */
    public function setAggregateRating(array|JsonLdBuilderInterface $aggregateRating): static
    {
        return $this->set('aggregateRating', $this->normalizeTypedValues($aggregateRating, 'AggregateRating'));
    }

    public function setDateCreated(string $dateCreated): static
    {
        return $this->set('dateCreated', $dateCreated);
    }

    /** @param array<string, mixed>|list<mixed>|JsonLdBuilderInterface $review */
    public function setReview(array|JsonLdBuilderInterface $review): static
    {
        return $this->set('review', $this->normalizeTypedValues($review, 'Review'));
    }

    /**
     * @param string|array<string, mixed>|JsonLdBuilderInterface $person
     * @return array<string, mixed>|JsonLdBuilderInterface
     */
    private function normalizePerson(string|array|JsonLdBuilderInterface $person): array|JsonLdBuilderInterface
    {
        return $this->normalizeTypedValue($person, 'Person', 'name');
    }

    /** @param array<string, mixed>|JsonLdBuilderInterface $value */
    private function appendValue(string $key, array|JsonLdBuilderInterface $value): static
    {
        $values = $this->get($key);
        if ($values instanceof JsonLdBuilderInterface) {
            $values = [$values];
        } elseif (!is_array($values)) {
            $values = [];
        } elseif (isset($values['@type'])) {
            /** @var array<string, mixed> $existingValue */
            $existingValue = $values;
            $values = [$existingValue];
        } else {
            /** @var list<array<string, mixed>> $values */
            $values = array_values($values);
        }

        $values[] = $value;

        return $this->set($key, $values);
    }
}
