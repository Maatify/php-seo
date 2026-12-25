<?php

declare(strict_types=1);

namespace Maatify\Seo\JsonLd\Builder;

use Maatify\Seo\JsonLd\Builder\Concerns\HasTypedValueNormalization;

final class VideoObjectJsonLdBuilder extends AbstractJsonLdBuilder
{
    use HasTypedValueNormalization;

    public function __construct()
    {
        parent::__construct([
            '@context' => 'https://schema.org',
            '@type' => 'VideoObject',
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
    /** @param string|array<int, string> $thumbnailUrl */
    public function setThumbnailUrl(string|array $thumbnailUrl): static
    {
        return $this->set('thumbnailUrl', $thumbnailUrl);
    }
    public function setUploadDate(string $uploadDate): static
    {
        return $this->set('uploadDate', $uploadDate);
    }
    public function setDuration(string $duration): static
    {
        return $this->set('duration', $duration);
    }
    public function setContentUrl(string $contentUrl): static
    {
        return $this->set('contentUrl', $contentUrl);
    }
    public function setEmbedUrl(string $embedUrl): static
    {
        return $this->set('embedUrl', $embedUrl);
    }
    /** @param string|array<string, mixed>|list<mixed>|JsonLdBuilderInterface $publisher */
    public function setPublisher(string|array|JsonLdBuilderInterface $publisher): static
    {
        return $this->set('publisher', $this->normalizeTypedValues($publisher, 'Organization'));
    }
    public function setTranscript(string $transcript): static
    {
        return $this->set('transcript', $transcript);
    }
    /** @param array<int, string> $regionsAllowed */
    public function setRegionsAllowed(array $regionsAllowed): static
    {
        return $this->set('regionsAllowed', $regionsAllowed);
    }

    public function addRegionAllowed(string $regionCode): static
    {
        $regionsAllowed = $this->get('regionsAllowed');
        if (!is_array($regionsAllowed)) {
            $regionsAllowed = [];
        }

        /** @var array<int, string> $normalizedRegionsAllowed */
        $normalizedRegionsAllowed = array_values(array_filter($regionsAllowed, 'is_string'));
        $normalizedRegionsAllowed[] = $regionCode;

        return $this->setRegionsAllowed($normalizedRegionsAllowed);
    }

    /** @param string|array<string, mixed>|list<mixed>|JsonLdBuilderInterface $creator */
    public function setCreator(string|array|JsonLdBuilderInterface $creator): static
    {
        return $this->set('creator', $this->normalizeTypedValues($creator, 'Person'));
    }

    public function setExpires(string $expires): static
    {
        return $this->set('expires', $expires);
    }

    /** @param array<string, mixed>|list<mixed>|JsonLdBuilderInterface $hasPart */
    public function setHasPart(array|JsonLdBuilderInterface $hasPart): static
    {
        return $this->set('hasPart', $this->normalizeTypedValues($hasPart, 'Clip'));
    }

    /** @param array<string, mixed>|list<mixed>|JsonLdBuilderInterface $potentialAction */
    public function setPotentialAction(array|JsonLdBuilderInterface $potentialAction): static
    {
        return $this->set('potentialAction', $this->normalizeTypedValues($potentialAction, 'SeekToAction'));
    }

    /** @param array<string, mixed>|list<mixed>|JsonLdBuilderInterface $publication */
    public function setPublication(array|JsonLdBuilderInterface $publication): static
    {
        return $this->set('publication', $this->normalizeTypedValues($publication, 'BroadcastEvent'));
    }

    /** @param array<string, mixed>|list<mixed>|JsonLdBuilderInterface $interactionStatistic */
    public function setInteractionStatistic(array|JsonLdBuilderInterface $interactionStatistic): static
    {
        return $this->set('interactionStatistic', $this->normalizeTypedValues($interactionStatistic, 'InteractionCounter'));
    }

    /** @param string|array<int, string> $ineligibleRegion */
    public function setIneligibleRegion(string|array $ineligibleRegion): static
    {
        return $this->set('ineligibleRegion', $ineligibleRegion);
    }
}
