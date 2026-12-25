<?php

declare(strict_types=1);

namespace Maatify\Seo\JsonLd\Builder;

use Maatify\Seo\JsonLd\Builder\Concerns\CombinesMainEntity;
use Maatify\Seo\JsonLd\Builder\Concerns\HasTypedValueNormalization;

final class ContactPageJsonLdBuilder extends AbstractJsonLdBuilder
{
    use CombinesMainEntity;
    use HasTypedValueNormalization;

    public function __construct()
    {
        parent::__construct([
            '@context' => 'https://schema.org',
            '@type' => 'ContactPage',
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

    /**
     * Adds the contact points to the page's `mainEntity`, because `ContactPage` has no `contactPoint`.
     * A second call replaces them.
     *
     * @param string|array<string, mixed>|list<mixed> $contactPoint
     */
    public function setContactPoint(string|array $contactPoint): static
    {
        return $this->addMainEntity('contactPoint', $this->normalizeTypedValues($contactPoint, 'ContactPoint', 'contactType'));
    }

}
