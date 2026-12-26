<?php

declare(strict_types=1);

namespace Maatify\Seo\JsonLd\Builder\Concerns;

use Maatify\Seo\Common\Service\JsonDepth;
use Maatify\Seo\JsonLd\Builder\JsonLdBuilderInterface;
use Maatify\Seo\JsonLd\Exception\JsonLdBuildException;

/** Adds the missing types inside a user post: a question, an answer, a comment, or a forum post. */
trait HasPostNormalization
{
    use HasTypedValueNormalization;

    /**
     * Text becomes a post with that text. Answers, comments, authors, media, statistics, and shared content inside a post get their types too.
     *
     * @param string|array<string, mixed>|list<mixed>|JsonLdBuilderInterface $value
     * @return array<string, mixed>|list<mixed>|JsonLdBuilderInterface
     */
    private function normalizePosts(string|array|JsonLdBuilderInterface $value, string $type, string $stringKey = 'text'): array|JsonLdBuilderInterface
    {
        if (is_array($value) && JsonDepth::isTooDeep($value)) {
            throw JsonLdBuildException::schemaContainsItself();
        }

        $value = $this->normalizeTypedValues($value, $type, $stringKey);
        if (!is_array($value)) {
            return $value;
        }

        if (array_is_list($value)) {
            return array_map(function (mixed $post): mixed {
                if (!is_array($post)) {
                    return $post;
                }

                /** @var array<string, mixed> $post */
                return $this->normalizePostParts($post);
            }, $value);
        }

        /** @var array<string, mixed> $value */
        return $this->normalizePostParts($value);
    }

    /**
     * @param array<string, mixed> $post
     * @return array<string, mixed>
     */
    private function normalizePostParts(array $post): array
    {
        if ($this->isContainer($post)) {
            return $this->mapContainer($post, function (array $item): array {
                /** @var array<string, mixed> $item */
                return $this->normalizePostParts($item);
            });
        }

        foreach (['acceptedAnswer' => 'Answer', 'suggestedAnswer' => 'Answer', 'comment' => 'Comment'] as $property => $type) {
            $part = $post[$property] ?? null;
            if (is_string($part) || is_array($part) || $part instanceof JsonLdBuilderInterface) {
                /** @var string|array<string, mixed>|list<mixed>|JsonLdBuilderInterface $part */
                $post[$property] = $this->normalizePosts($part, $type);
            }
        }

        $author = $post['author'] ?? null;
        if (is_string($author) || is_array($author)) {
            /** @var string|array<string, mixed>|list<mixed> $author */
            $post['author'] = $this->normalizeTypedValues($author, 'Person');
        }

        foreach (['image' => 'ImageObject', 'video' => 'VideoObject', 'interactionStatistic' => 'InteractionCounter'] as $property => $type) {
            $part = $post[$property] ?? null;
            if (is_array($part)) {
                /** @var array<string, mixed>|list<mixed> $part */
                $post[$property] = $this->typeNodesAndKeepText($part, $type);
            }
        }

        $sharedContent = $post['sharedContent'] ?? null;
        if (is_string($sharedContent) || is_array($sharedContent)) {
            /** @var string|array<string, mixed>|list<mixed> $sharedContent */
            $post['sharedContent'] = $this->normalizeTypedValues($sharedContent, 'WebPage', 'url');
        }

        return $post;
    }
}
