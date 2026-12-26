<?php

declare(strict_types=1);

namespace Maatify\Seo\JsonLd\Builder;

use Maatify\Seo\JsonLd\Builder\Concerns\HasPostNormalization;

/** The first post of a discussion, with its replies in `comment`. For a question with answers, use QAPageJsonLdBuilder. */
final class DiscussionForumPostingJsonLdBuilder extends AbstractJsonLdBuilder
{
    use HasPostNormalization;

    public function __construct()
    {
        parent::__construct([
            '@context' => 'https://schema.org',
            '@type' => 'DiscussionForumPosting',
        ]);
    }

    public function setHeadline(string $headline): static
    {
        return $this->set('headline', $headline);
    }

    public function setText(string $text): static
    {
        return $this->set('text', $text);
    }

    public function setUrl(string $url): static
    {
        return $this->set('url', $url);
    }

    /** @param string|array<string, mixed>|list<mixed>|JsonLdBuilderInterface $mainEntityOfPage */
    public function setMainEntityOfPage(string|array|JsonLdBuilderInterface $mainEntityOfPage): static
    {
        return $this->set('mainEntityOfPage', $this->normalizeTypedValues($mainEntityOfPage, 'WebPage', '@id'));
    }

    /** @param string|array<string, mixed>|list<mixed>|JsonLdBuilderInterface $author */
    public function setAuthor(string|array|JsonLdBuilderInterface $author): static
    {
        return $this->set('author', $this->normalizeTypedValues($author, 'Person'));
    }

    public function setDatePublished(string $datePublished): static
    {
        return $this->set('datePublished', $datePublished);
    }

    public function setDateModified(string $dateModified): static
    {
        return $this->set('dateModified', $dateModified);
    }

    /** @param string|array<string, mixed>|list<mixed>|JsonLdBuilderInterface $image */
    public function setImage(string|array|JsonLdBuilderInterface $image): static
    {
        return $this->set('image', $this->typeNodesAndKeepText($image, 'ImageObject'));
    }

    /** @param array<string, mixed>|list<mixed>|JsonLdBuilderInterface $video */
    public function setVideo(array|JsonLdBuilderInterface $video): static
    {
        return $this->set('video', $this->normalizeTypedValues($video, 'VideoObject'));
    }

    /**
     * Sets the replies in the order of the page. Text becomes a comment with that text.
     *
     * This method adds the missing types of the comments, the comments inside them, and their authors, media, statistics, and shared content.
     * It does not change a part that is a builder, so set the types inside that builder yourself.
     *
     * @param string|array<string, mixed>|list<mixed>|JsonLdBuilderInterface $comment
     */
    public function setComment(string|array|JsonLdBuilderInterface $comment): static
    {
        return $this->set('comment', $this->normalizePosts($comment, 'Comment'));
    }

    /** @param string|array<string, mixed>|JsonLdBuilderInterface $comment */
    public function addComment(string|array|JsonLdBuilderInterface $comment): static
    {
        return $this->appendValue('comment', $this->normalizePosts($comment, 'Comment'));
    }

    public function setCommentCount(int $commentCount): static
    {
        return $this->set('commentCount', $commentCount);
    }

    /** @param array<string, mixed>|list<mixed>|JsonLdBuilderInterface $interactionStatistic */
    public function setInteractionStatistic(array|JsonLdBuilderInterface $interactionStatistic): static
    {
        return $this->set('interactionStatistic', $this->normalizeTypedValues($interactionStatistic, 'InteractionCounter'));
    }

    /** @param string|array<string, mixed>|list<mixed>|JsonLdBuilderInterface $isPartOf The forum or group, as a URL or a node. */
    public function setIsPartOf(string|array|JsonLdBuilderInterface $isPartOf): static
    {
        return $this->set('isPartOf', $this->normalizeTypedValues($isPartOf, 'WebPage', 'url'));
    }

    /** @param string|array<string, mixed>|list<mixed>|JsonLdBuilderInterface $sharedContent A shared link as a URL, or a node of another type. */
    public function setSharedContent(string|array|JsonLdBuilderInterface $sharedContent): static
    {
        return $this->set('sharedContent', $this->normalizeTypedValues($sharedContent, 'WebPage', 'url'));
    }

    /** @param string $creativeWorkStatus Google reads `Deleted`, for a deleted post that stays for context. */
    public function setCreativeWorkStatus(string $creativeWorkStatus): static
    {
        return $this->set('creativeWorkStatus', $creativeWorkStatus);
    }

    /** @param string $digitalSourceType For example `TrainedAlgorithmicMediaDigitalSource`, for a post written by an AI model. */
    public function setDigitalSourceType(string $digitalSourceType): static
    {
        return $this->set('digitalSourceType', $digitalSourceType);
    }
}
