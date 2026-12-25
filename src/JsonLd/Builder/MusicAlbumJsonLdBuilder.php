<?php

declare(strict_types=1);

namespace Maatify\Seo\JsonLd\Builder;

use Maatify\Seo\JsonLd\Builder\Concerns\HasTypedValueNormalization;

final class MusicAlbumJsonLdBuilder extends AbstractJsonLdBuilder
{
    use HasTypedValueNormalization;

    public function __construct()
    {
        parent::__construct([
            '@context' => 'https://schema.org',
            '@type' => 'MusicAlbum',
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
    /** @param string|array<string, mixed>|list<mixed>|JsonLdBuilderInterface $artist */
    public function setByArtist(string|array|JsonLdBuilderInterface $artist): static
    {
        return $this->set('byArtist', $this->normalizeTypedValues($artist, 'MusicGroup'));
    }
    public function setAlbumProductionType(string $albumProductionType): static
    {
        return $this->set('albumProductionType', $albumProductionType);
    }
    public function setAlbumReleaseType(string $albumReleaseType): static
    {
        return $this->set('albumReleaseType', $albumReleaseType);
    }
    public function setDatePublished(string $datePublished): static
    {
        return $this->set('datePublished', $datePublished);
    }
    /** @param string|array<int, string> $genre */
    public function setGenre(string|array $genre): static
    {
        return $this->set('genre', $genre);
    }
    /** @param array<int, string|array<string, mixed>|JsonLdBuilderInterface> $tracks */
    public function setTracks(array $tracks): static
    {
        /** @var list<array<string, mixed>|JsonLdBuilderInterface> $normalizedTracks */
        $normalizedTracks = [];
        foreach ($tracks as $track) {
            $normalizedTracks[] = $this->normalizeTrack($track);
        }

        return $this->set('track', $normalizedTracks);
    }
    /** @param string|array<string, mixed>|JsonLdBuilderInterface $track */
    public function addTrack(string|array|JsonLdBuilderInterface $track): static
    {
        return $this->appendValue('track', $this->normalizeTrack($track));
    }
    public function setNumTracks(int $numTracks): static
    {
        return $this->set('numTracks', $numTracks);
    }

    /**
     * @param string|array<string, mixed>|JsonLdBuilderInterface $track
     * @return array<string, mixed>|JsonLdBuilderInterface
     */
    private function normalizeTrack(string|array|JsonLdBuilderInterface $track): array|JsonLdBuilderInterface
    {
        return $this->normalizeTypedValue($track, 'MusicRecording', 'name');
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
