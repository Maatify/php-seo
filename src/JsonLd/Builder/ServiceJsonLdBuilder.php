<?php

declare(strict_types=1);

namespace Maatify\Seo\JsonLd\Builder;

use Maatify\Seo\JsonLd\Builder\Concerns\HasTypedValueNormalization;

final class ServiceJsonLdBuilder extends AbstractJsonLdBuilder
{
    use HasTypedValueNormalization;

    public function __construct()
    {
        parent::__construct([
            '@context' => 'https://schema.org',
            '@type' => 'Service',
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

    public function setServiceType(string $serviceType): static
    {
        return $this->set('serviceType', $serviceType);
    }

    /** @param string|array<string, mixed>|list<mixed>|JsonLdBuilderInterface $provider */
    public function setProvider(string|array|JsonLdBuilderInterface $provider): static
    {
        return $this->set('provider', $this->normalizeTypedValues($provider, 'Organization'));
    }

    /** @param string|array<string, mixed>|list<mixed>|JsonLdBuilderInterface $areaServed */
    public function setAreaServed(string|array|JsonLdBuilderInterface $areaServed): static
    {
        return $this->set('areaServed', $this->normalizeTypedValues($areaServed, 'Place'));
    }

    /** @param array<string, mixed>|list<array<string, mixed>|JsonLdBuilderInterface>|JsonLdBuilderInterface $offers */
    public function setOffers(array|JsonLdBuilderInterface $offers): static
    {
        return $this->set('offers', $offers);
    }

    /** @param array<string, mixed>|list<mixed>|JsonLdBuilderInterface $aggregateRating */
    public function setAggregateRating(array|JsonLdBuilderInterface $aggregateRating): static
    {
        return $this->set('aggregateRating', $this->normalizeTypedValues($aggregateRating, 'AggregateRating'));
    }
}
