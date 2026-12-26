<?php

declare(strict_types=1);

namespace Maatify\Seo\JsonLd\Builder;

use Maatify\Seo\JsonLd\Builder\Concerns\HasTypedValueNormalization;

final class AggregateOfferJsonLdBuilder extends AbstractJsonLdBuilder
{
    use HasTypedValueNormalization;

    public function __construct()
    {
        parent::__construct([
            '@context' => 'https://schema.org',
            '@type' => 'AggregateOffer',
        ]);
    }

    public function setLowPrice(int|float|string $price): static
    {
        return $this->set('lowPrice', $price);
    }

    public function setHighPrice(int|float|string $price): static
    {
        return $this->set('highPrice', $price);
    }

    public function setPriceCurrency(string $currency): static
    {
        return $this->set('priceCurrency', $currency);
    }

    public function setOfferCount(int $count): static
    {
        return $this->set('offerCount', $count);
    }

    /** @param array<int|string, mixed>|JsonLdBuilderInterface ...$offers */
    public function setOffers(array|JsonLdBuilderInterface ...$offers): static
    {
        // Unpacking an array with string keys gives those keys to the arguments.
        $offers = array_values($offers);
        if ($offers === []) {
            return $this;
        }

        if (count($offers) === 1 && is_array($offers[0]) && $offers[0] === []) {
            return $this;
        }

        $nodes = $offers;
        $first = is_array($offers[0]) ? $this->reindexList($offers[0]) : null;
        if (count($offers) === 1 && $first !== null && array_is_list($first)) {
            $nodes = $first;
        }

        return $this->set('offers', count($nodes) === 1 ? $nodes[0] : $nodes);
    }

    /** @param array<int|string, mixed>|JsonLdBuilderInterface $offer */
    public function addOffer(array|JsonLdBuilderInterface $offer): static
    {
        $offers = $this->existingValues('offers');

        return $this->set('offers', $offers === [] ? $offer : [...$offers, $offer]);
    }

    public function setAvailability(string $availability): static
    {
        return $this->set('availability', $availability);
    }
}
