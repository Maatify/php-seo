<?php

declare(strict_types=1);

namespace Maatify\Seo\JsonLd\Builder;

use Maatify\Seo\JsonLd\Builder\Concerns\HasTypedValueNormalization;

final class WebSiteJsonLdBuilder extends AbstractJsonLdBuilder
{
    use HasTypedValueNormalization;

    public function __construct()
    {
        parent::__construct([
            '@context' => 'https://schema.org',
            '@type' => 'WebSite',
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

    /** @param string|array<string, mixed>|JsonLdBuilderInterface $publisher */
    public function setPublisher(string|array|JsonLdBuilderInterface $publisher): static
    {
        if (is_string($publisher)) {
            $publisher = [
                '@type' => 'Organization',
                'name' => $publisher,
            ];
        }

        return $this->set('publisher', $publisher);
    }

    public function setSearchAction(string $targetUrlTemplate, string $searchTermParameter = 'search_term_string'): static
    {
        return $this->set('potentialAction', [
            '@type' => 'SearchAction',
            'target' => $targetUrlTemplate,
            'query-input' => 'required name=' . $searchTermParameter,
        ]);
    }

    /** @param array<string, mixed>|list<mixed>|JsonLdBuilderInterface $potentialAction */
    public function setPotentialAction(array|JsonLdBuilderInterface $potentialAction): static
    {
        return $this->set('potentialAction', $this->normalizeTypedValues($potentialAction, 'SearchAction'));
    }

    /** @param string|array<int, string> $alternateName */
    public function setAlternateName(string|array $alternateName): static
    {
        return $this->set('alternateName', $alternateName);
    }
}
