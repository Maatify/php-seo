<?php

declare(strict_types=1);

namespace Maatify\Seo\JsonLd\Builder;

use Maatify\Seo\JsonLd\Builder\Concerns\HasTypedValueNormalization;

final class ImageObjectJsonLdBuilder extends AbstractJsonLdBuilder
{
    use HasTypedValueNormalization;

    public function __construct()
    {
        parent::__construct([
            '@context' => 'https://schema.org',
            '@type' => 'ImageObject',
        ]);
    }

    public function setContentUrl(string $contentUrl): static
    {
        return $this->set('contentUrl', $contentUrl);
    }
    public function setUrl(string $url): static
    {
        return $this->set('url', $url);
    }
    public function setName(string $name): static
    {
        return $this->set('name', $name);
    }
    public function setDescription(string $description): static
    {
        return $this->set('description', $description);
    }
    public function setCaption(string $caption): static
    {
        return $this->set('caption', $caption);
    }
    public function setThumbnailUrl(string $thumbnailUrl): static
    {
        return $this->set('thumbnailUrl', $thumbnailUrl);
    }
    public function setWidth(int|string $width): static
    {
        return $this->set('width', $width);
    }
    public function setHeight(int|string $height): static
    {
        return $this->set('height', $height);
    }
    public function setUploadDate(string $uploadDate): static
    {
        return $this->set('uploadDate', $uploadDate);
    }
    /** @param string|array<string, mixed>|list<mixed>|JsonLdBuilderInterface $creator */
    public function setCreator(string|array|JsonLdBuilderInterface $creator): static
    {
        return $this->set('creator', $this->normalizeTypedValues($creator, 'Person'));
    }
    /** @param string|array<string, mixed>|list<mixed>|JsonLdBuilderInterface $copyrightHolder */
    public function setCopyrightHolder(string|array|JsonLdBuilderInterface $copyrightHolder): static
    {
        return $this->set('copyrightHolder', $this->normalizeTypedValues($copyrightHolder, 'Organization'));
    }
    public function setLicense(string $license): static
    {
        return $this->set('license', $license);
    }

    public function setCreditText(string $creditText): static
    {
        return $this->set('creditText', $creditText);
    }

    public function setCopyrightNotice(string $copyrightNotice): static
    {
        return $this->set('copyrightNotice', $copyrightNotice);
    }

    public function setAcquireLicensePage(string $acquireLicensePage): static
    {
        return $this->set('acquireLicensePage', $acquireLicensePage);
    }
}
