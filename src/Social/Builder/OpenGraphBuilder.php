<?php

declare(strict_types=1);

namespace Maatify\Seo\Social\Builder;

use Maatify\Seo\Social\ValueObject\SocialAudio;
use Maatify\Seo\Social\ValueObject\SocialImage;
use Maatify\Seo\Social\ValueObject\SocialMetaCollection;
use Maatify\Seo\Social\ValueObject\SocialMetaRenderOutput;
use Maatify\Seo\Social\ValueObject\SocialMetaTag;
use Maatify\Seo\Social\ValueObject\SocialVideo;

final class OpenGraphBuilder
{
    private ?string $title = null;
    private ?string $description = null;
    private ?string $type = null;
    private ?string $url = null;
    private ?string $siteName = null;
    private ?string $locale = null;
    /** @var list<string> */
    private array $alternateLocales = [];

    private ?string $determiner = null;

    /** @var list<SocialAudio> */
    private array $audio = [];

    /** @var list<SocialVideo> */
    private array $videos = [];

    /** @var list<SocialImage> */
    private array $images = [];

    private ?string $articlePublishedTime = null;
    private ?string $articleModifiedTime = null;
    private ?string $articleExpirationTime = null;
    private ?string $articleSection = null;

    /** @var list<string> */
    private array $articleAuthors = [];

    /** @var list<string> */
    private array $articleTags = [];

    public function __construct() {}

    public function setTitle(string $title): static
    {
        $this->title = $title;

        return $this;
    }

    public function setDescription(string $description): static
    {
        $this->description = $description;

        return $this;
    }

    public function setType(string $type): static
    {
        $this->type = $type;

        return $this;
    }

    public function setUrl(string $url): static
    {
        $this->url = $url;

        return $this;
    }

    public function setSiteName(string $siteName): static
    {
        $this->siteName = $siteName;

        return $this;
    }

    public function setLocale(string $locale): static
    {
        $this->locale = $locale;

        return $this;
    }

    /** @param list<string> $locales other locales the page is available in, such as `fr_FR` */
    public function setAlternateLocales(array $locales): static
    {
        $this->alternateLocales = $locales;

        return $this;
    }

    public function setDeterminer(string $determiner): static
    {
        $this->determiner = $determiner;

        return $this;
    }

    public function setAudio(string|SocialAudio $audio): static
    {
        $this->audio = [];

        return $this->addAudio($audio);
    }

    public function addAudio(string|SocialAudio $audio): static
    {
        $this->audio[] = is_string($audio) ? new SocialAudio($audio) : $audio;

        return $this;
    }

    public function setVideo(string|SocialVideo $video): static
    {
        $this->videos = [];

        return $this->addVideo($video);
    }

    public function addVideo(string|SocialVideo $video): static
    {
        $this->videos[] = is_string($video) ? new SocialVideo($video) : $video;

        return $this;
    }

    public function setImage(string|SocialImage $image): static
    {
        $this->images = [$this->normalizeImage($image)];

        return $this;
    }

    public function addImage(string|SocialImage $image): static
    {
        $this->images[] = $this->normalizeImage($image);

        return $this;
    }

    /**
     * @param list<string|SocialImage> $images
     */
    public function setImages(array $images): static
    {
        $this->images = [];

        foreach ($images as $image) {
            $this->images[] = $this->normalizeImage($image);
        }

        return $this;
    }

    /** @param string $time an ISO 8601 date or date and time */
    public function setArticlePublishedTime(string $time): static
    {
        $this->articlePublishedTime = $time;

        return $this;
    }

    /** @param string $time an ISO 8601 date or date and time */
    public function setArticleModifiedTime(string $time): static
    {
        $this->articleModifiedTime = $time;

        return $this;
    }

    /** @param string $time an ISO 8601 date or date and time */
    public function setArticleExpirationTime(string $time): static
    {
        $this->articleExpirationTime = $time;

        return $this;
    }

    /** @param list<string> $profileUrls URLs of the authors' `profile` pages, not their names */
    public function setArticleAuthors(array $profileUrls): static
    {
        $this->articleAuthors = $profileUrls;

        return $this;
    }

    public function setArticleSection(string $section): static
    {
        $this->articleSection = $section;

        return $this;
    }

    /** @param list<string> $tags */
    public function setArticleTags(array $tags): static
    {
        $this->articleTags = $tags;

        return $this;
    }

    public function toCollection(): SocialMetaCollection
    {
        $collection = new SocialMetaCollection();

        $this->addScalarTags($collection);
        $this->addImageTags($collection);
        $this->addArticleTags($collection);

        return $collection;
    }

    public function toRenderOutput(): SocialMetaRenderOutput
    {
        return new SocialMetaRenderOutput($this->toCollection());
    }

    /**
     * @return list<array{name: string, content: string, attribute: string}>
     */
    public function toArray(): array
    {
        return $this->toCollection()->toArray();
    }

    public function toHtml(string $separator = "\n"): string
    {
        return $this->toCollection()->toHtml($separator);
    }

    private function normalizeImage(string|SocialImage $image): SocialImage
    {
        if ($image instanceof SocialImage) {
            return $image;
        }

        return new SocialImage($image);
    }

    private function addScalarTags(SocialMetaCollection $collection): void
    {
        $this->addTagWhenPresent($collection, 'og:title', $this->title);
        $this->addTagWhenPresent($collection, 'og:description', $this->description);
        $this->addTagWhenPresent($collection, 'og:type', $this->type);
        $this->addTagWhenPresent($collection, 'og:url', $this->url);
        $this->addTagWhenPresent($collection, 'og:site_name', $this->siteName);
        $this->addTagWhenPresent($collection, 'og:locale', $this->locale);
        foreach ($this->alternateLocales as $locale) {
            $this->addTagWhenPresent($collection, 'og:locale:alternate', $locale);
        }
        $this->addTagWhenPresent($collection, 'og:determiner', $this->determiner);

        foreach ($this->audio as $audio) {
            $this->addTagWhenPresent($collection, 'og:audio', $audio->url);
            $this->addTagWhenPresent($collection, 'og:audio:secure_url', $audio->secureUrl);
            $this->addTagWhenPresent($collection, 'og:audio:type', $audio->type);
        }

        foreach ($this->videos as $video) {
            $this->addTagWhenPresent($collection, 'og:video', $video->url);
            $this->addTagWhenPresent($collection, 'og:video:secure_url', $video->secureUrl);
            $this->addTagWhenPresent($collection, 'og:video:type', $video->type);
            $this->addTagWhenPresent($collection, 'og:video:width', $video->width === null ? null : (string) $video->width);
            $this->addTagWhenPresent($collection, 'og:video:height', $video->height === null ? null : (string) $video->height);
            $this->addTagWhenPresent($collection, 'og:video:alt', $video->alt);
        }
    }

    private function addArticleTags(SocialMetaCollection $collection): void
    {
        $this->addTagWhenPresent($collection, 'article:published_time', $this->articlePublishedTime);
        $this->addTagWhenPresent($collection, 'article:modified_time', $this->articleModifiedTime);
        $this->addTagWhenPresent($collection, 'article:expiration_time', $this->articleExpirationTime);
        foreach ($this->articleAuthors as $author) {
            $this->addTagWhenPresent($collection, 'article:author', $author);
        }
        $this->addTagWhenPresent($collection, 'article:section', $this->articleSection);
        foreach ($this->articleTags as $tag) {
            $this->addTagWhenPresent($collection, 'article:tag', $tag);
        }
    }

    private function addTagWhenPresent(SocialMetaCollection $collection, string $name, ?string $content): void
    {
        if ($content !== null) {
            $collection->add(new SocialMetaTag($name, $content, 'property'));
        }
    }

    private function addImageTags(SocialMetaCollection $collection): void
    {
        foreach ($this->images as $image) {
            $collection->add(new SocialMetaTag('og:image', $image->getUrl(), 'property'));
            $this->addTagWhenPresent($collection, 'og:image:secure_url', $image->getSecureUrl());
            $this->addTagWhenPresent($collection, 'og:image:type', $image->getType());

            if ($image->getWidth() !== null) {
                $collection->add(new SocialMetaTag('og:image:width', (string) $image->getWidth(), 'property'));
            }

            if ($image->getHeight() !== null) {
                $collection->add(new SocialMetaTag('og:image:height', (string) $image->getHeight(), 'property'));
            }

            $this->addTagWhenPresent($collection, 'og:image:alt', $image->getAlt());
        }
    }
}
