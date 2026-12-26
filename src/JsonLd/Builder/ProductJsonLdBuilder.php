<?php

declare(strict_types=1);

namespace Maatify\Seo\JsonLd\Builder;

use Maatify\Seo\JsonLd\Builder\Concerns\HasTypedValueNormalization;
use Maatify\Seo\JsonLd\Exception\JsonLdBuildException;

final class ProductJsonLdBuilder extends AbstractJsonLdBuilder
{
    use HasTypedValueNormalization;

    private bool $hasExplicitOffers = false;

    /** True while `offers` holds the offer that setPrice() and the other scalar setters created. */
    private bool $hasImplicitOffer = false;

    public function __construct()
    {
        parent::__construct([
            '@context' => 'https://schema.org',
            '@type' => 'Product',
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

    public function setSku(string $sku): static
    {
        return $this->set('sku', $sku);
    }

    public function setGtin(string $gtin): static
    {
        return $this->set('gtin', $gtin);
    }

    public function setMpn(string $mpn): static
    {
        return $this->set('mpn', $mpn);
    }

    public function setColor(string $color): static
    {
        return $this->set('color', $color);
    }

    public function setSize(string $size): static
    {
        return $this->set('size', $size);
    }

    public function setMaterial(string $material): static
    {
        return $this->set('material', $material);
    }

    public function setPattern(string $pattern): static
    {
        return $this->set('pattern', $pattern);
    }

    /** @param string|array<int|string, mixed>|JsonLdBuilderInterface $productGroup */
    public function setIsVariantOf(string|array|JsonLdBuilderInterface $productGroup): static
    {
        if (is_string($productGroup)) {
            $productGroup = [
                '@type' => 'ProductGroup',
                'productGroupID' => $productGroup,
            ];
        }

        return $this->set('isVariantOf', $productGroup);
    }

    public function setInProductGroupWithID(string $productGroupID): static
    {
        return $this->set('inProductGroupWithID', $productGroupID);
    }

    public function setBrand(string $brand): static
    {
        return $this->set('brand', [
            '@type' => 'Brand',
            'name' => $brand,
        ]);
    }

    /** @param string|array<int, string>|JsonLdBuilderInterface $image */
    public function setImage(string|array|JsonLdBuilderInterface $image): static
    {
        return $this->set('image', $image);
    }

    /**
     * Text is a category of the site. An object is a `CategoryCode` with `inCodeSet` and `codeValue`, for a Google product
     * category. A list can hold both.
     *
     * @param string|array<string, mixed>|list<mixed>|JsonLdBuilderInterface $category
     */
    public function setCategory(string|array|JsonLdBuilderInterface $category): static
    {
        return $this->set('category', $this->typeNodesAndKeepText($category, 'CategoryCode'));
    }

    /**
     * Google supports only `PeopleAudience`, with `suggestedGender`, `suggestedMinAge`, and `suggestedMaxAge` in years.
     * In place of the two ages, it also accepts `suggestedAge` with `minValue` and `maxValue`.
     *
     * @param array<string, mixed>|JsonLdBuilderInterface $audience
     */
    public function setAudience(array|JsonLdBuilderInterface $audience): static
    {
        return $this->set('audience', $this->normalizeTypedValues($audience, 'PeopleAudience'));
    }

    /**
     * Google requires `issuedBy` and `name`, and reads at most 10 certifications.
     *
     * @param array<string, mixed>|list<mixed>|JsonLdBuilderInterface $certification
     */
    public function setHasCertification(array|JsonLdBuilderInterface $certification): static
    {
        return $this->set('hasCertification', $this->normalizeTypedValues($certification, 'Certification'));
    }

    /** Google supports only `https://schema.org/SexualContentConsideration`. */
    public function setHasAdultConsideration(string $hasAdultConsideration): static
    {
        return $this->set('hasAdultConsideration', $hasAdultConsideration);
    }

    /**
     * Links a 3D model, the only `subjectOf` value that Google documents for a product, at most one per product.
     * Another type needs its own `@type`.
     *
     * @param string|array<string, mixed>|list<mixed>|JsonLdBuilderInterface $subjectOf text, also inside a list, is the URL of a `.gltf` or `.glb` file
     */
    public function setSubjectOf(string|array|JsonLdBuilderInterface $subjectOf): static
    {
        $subjectOf = is_array($subjectOf) ? $this->reindexList($subjectOf) : $subjectOf;
        $toNode = static fn(mixed $item): mixed => is_string($item) ? ['encoding' => ['@type' => 'MediaObject', 'contentUrl' => $item]] : $item;
        /** @var array<string, mixed>|list<mixed>|JsonLdBuilderInterface $value */
        $value = is_array($subjectOf) && array_is_list($subjectOf) ? array_map($toNode, $subjectOf) : $toNode($subjectOf);

        return $this->set('subjectOf', $this->normalizeTypedValues($value, '3DModel'));
    }

    public function setUrl(string $url): static
    {
        return $this->set('url', $url);
    }

    public function setCurrency(string $currency): static
    {
        return $this->setOfferField('priceCurrency', $currency);
    }

    public function setPrice(int|float|string $price): static
    {
        return $this->setOfferField('price', $price);
    }

    public function setAvailability(string $schemaAvailability): static
    {
        return $this->setOfferField('availability', $schemaAvailability);
    }

    public function setCondition(string $schemaCondition): static
    {
        return $this->setOfferField('itemCondition', $schemaCondition);
    }

    public function setOfferUrl(string $url): static
    {
        return $this->setOfferField('url', $url);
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

        $this->set('offers', count($nodes) === 1 ? $nodes[0] : $nodes);
        $this->hasExplicitOffers = true;

        return $this;
    }

    /** @param array<int|string, mixed>|JsonLdBuilderInterface $offer */
    public function addOffer(array|JsonLdBuilderInterface $offer): static
    {
        $offers = $this->hasImplicitOffer ? [] : $this->existingValues('offers');
        $this->hasExplicitOffers = true;

        return $this->set('offers', $offers === [] ? $offer : [...$offers, $offer]);
    }

    public function set(string $key, mixed $value): static
    {
        if ($key === 'offers') {
            $this->hasImplicitOffer = false;
        }

        return parent::set($key, $value);
    }

    public function remove(string $key): static
    {
        parent::remove($key);

        if ($key === 'offers') {
            $this->hasExplicitOffers = false;
            $this->hasImplicitOffer = false;
        }

        return $this;
    }

    public function setAggregateRating(float $ratingValue, int $reviewCount): static
    {
        return $this->set('aggregateRating', [
            '@type' => 'AggregateRating',
            'ratingValue' => $ratingValue,
            'reviewCount' => $reviewCount,
        ]);
    }

    public function addReview(string $author, int|float $rating, string $reviewBody): static
    {
        return $this->appendValue('review', [
            '@type' => 'Review',
            'author' => [
                '@type' => 'Person',
                'name' => $author,
            ],
            'reviewRating' => [
                '@type' => 'Rating',
                'ratingValue' => $rating,
            ],
            'reviewBody' => $reviewBody,
        ]);
    }

    private function setOfferField(string $key, mixed $value): static
    {
        if ($this->hasExplicitOffers) {
            throw new JsonLdBuildException('Cannot set legacy offer fields after explicit offers have been configured.');
        }

        $offer = $this->get('offers');
        $isImplicitOffer = $this->hasImplicitOffer || $offer === null || $offer === [];
        $offer ??= ['@type' => 'Offer'];
        if (!is_array($offer) || is_int(array_key_first($offer))) {
            throw new JsonLdBuildException('Cannot set legacy offer fields because set() stored offers that are not one offer array.');
        }

        $offer[$key] = $value;
        $this->set('offers', $offer);
        $this->hasImplicitOffer = $isImplicitOffer;

        return $this;
    }
}
