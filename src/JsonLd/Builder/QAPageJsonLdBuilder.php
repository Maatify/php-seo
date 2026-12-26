<?php

declare(strict_types=1);

namespace Maatify\Seo\JsonLd\Builder;

use Maatify\Seo\JsonLd\Builder\Concerns\HasPostNormalization;

/** A page about one question that users can answer. For a list of questions with the site's own answers, use FAQPageJsonLdBuilder. */
final class QAPageJsonLdBuilder extends AbstractJsonLdBuilder
{
    use HasPostNormalization;

    public function __construct()
    {
        parent::__construct([
            '@context' => 'https://schema.org',
            '@type' => 'QAPage',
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

    /**
     * Sets the question of the page. Google expects exactly one, with its answers in `acceptedAnswer` or `suggestedAnswer`.
     *
     * This method adds the missing types of the question, its answers and comments, and of their authors and media.
     * It does not change a part that is a builder, so set the types inside that builder yourself.
     *
     * @param array<string, mixed>|list<mixed>|JsonLdBuilderInterface $question
     */
    public function setMainEntity(array|JsonLdBuilderInterface $question): static
    {
        return $this->set('mainEntity', $this->normalizePosts($question, 'Question', 'name'));
    }
}
