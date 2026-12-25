<?php

declare(strict_types=1);

namespace Maatify\Seo\JsonLd\Builder;

use Maatify\Seo\JsonLd\Builder\Concerns\HasTypedValueNormalization;

final class CollectionPageJsonLdBuilder extends AbstractJsonLdBuilder
{
    use HasTypedValueNormalization;

    public function __construct()
    {
        parent::__construct([
            '@context' => 'https://schema.org',
            '@type' => 'CollectionPage',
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

    /** @param array<int, string|array<string, mixed>|JsonLdBuilderInterface> $hasPart */
    public function setHasPart(array $hasPart): static
    {
        return $this->set('hasPart', array_map(fn(string|array|JsonLdBuilderInterface $part): array|JsonLdBuilderInterface => $this->normalizeTypedValue($part, 'WebPage', 'url'), array_values($hasPart)));
    }

    /** @param string|array<string, mixed>|JsonLdBuilderInterface $part */
    public function addHasPart(string|array|JsonLdBuilderInterface $part): static
    {
        $normalized = $this->existingNodes('hasPart');
        $normalized[] = $this->normalizeTypedValue($part, 'WebPage', 'url');
        return $this->set('hasPart', $normalized);
    }

}
