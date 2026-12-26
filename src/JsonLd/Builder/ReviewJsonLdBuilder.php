<?php

declare(strict_types=1);

namespace Maatify\Seo\JsonLd\Builder;

use Maatify\Seo\JsonLd\Builder\Concerns\HasTypedValueNormalization;

final class ReviewJsonLdBuilder extends AbstractJsonLdBuilder
{
    use HasTypedValueNormalization;

    public function __construct()
    {
        parent::__construct([
            '@context' => 'https://schema.org',
            '@type' => 'Review',
        ]);
    }

    /**
     * A string, also inside a list, becomes a `Thing` with that name. For a Google review snippet, pass a node or builder of a supported type.
     *
     * @param string|array<string, mixed>|list<mixed>|JsonLdBuilderInterface $itemReviewed
     */
    public function setItemReviewed(string|array|JsonLdBuilderInterface $itemReviewed): static
    {
        $itemReviewed = is_array($itemReviewed) ? $this->reindexList($itemReviewed) : $itemReviewed;
        $toNode = static fn(mixed $item): mixed => is_string($item) ? ['@type' => 'Thing', 'name' => $item] : $item;

        return $this->set('itemReviewed', is_array($itemReviewed) && array_is_list($itemReviewed) ? array_map($toNode, $itemReviewed) : $toNode($itemReviewed));
    }

    /**
     * The bounds are added to rating nodes only. An object with `@value`, `@list`, or `@set` cannot hold them, and the ratings inside it do not get them.
     *
     * @param int|float|string|array<string, mixed>|list<mixed>|JsonLdBuilderInterface $rating
     */
    public function setReviewRating(int|float|string|array|JsonLdBuilderInterface $rating, ?float $bestRating = null, ?float $worstRating = null): static
    {
        $toNode = static fn(mixed $value): mixed => is_int($value) || is_float($value) ? ['@type' => 'Rating', 'ratingValue' => $value] : $value;
        $rating = is_array($rating) ? $this->reindexList($rating) : $rating;
        $isList = is_array($rating) && array_is_list($rating);
        /** @var string|array<string, mixed>|list<mixed>|JsonLdBuilderInterface $value */
        $value = $isList ? array_map($toNode, $rating) : $toNode($rating);
        $ratings = $this->normalizeTypedValues($value, 'Rating', 'ratingValue');
        $bounds = array_filter(['bestRating' => $bestRating, 'worstRating' => $worstRating], static fn(?float $bound): bool => $bound !== null);

        $withBounds = function (mixed $item) use ($bounds): mixed {
            if ($item instanceof JsonLdBuilderInterface && $bounds !== []) {
                // Leave the caller's builder unchanged.
                $item = clone $item;
                foreach ($bounds as $key => $bound) {
                    $item->set($key, $bound);
                }
            }

            if (!is_array($item) || $bounds === [] || array_intersect(['@value', '@list', '@set'], array_keys($item)) !== []) {
                return $item;
            }

            /** @var array<string, mixed> $item */
            return $this->defaultTypedValue(array_replace($item, $bounds), 'Rating');
        };

        return $this->set('reviewRating', is_array($ratings) && array_is_list($ratings) ? array_map($withBounds, $ratings) : $withBounds($ratings));
    }

    /** @param string|array<string, mixed>|list<mixed>|JsonLdBuilderInterface $author */
    public function setAuthor(string|array|JsonLdBuilderInterface $author): static
    {
        return $this->set('author', $this->normalizeTypedValues($author, 'Person'));
    }

    public function setName(string $name): static
    {
        return $this->set('name', $name);
    }

    public function setReviewBody(string $reviewBody): static
    {
        return $this->set('reviewBody', $reviewBody);
    }

    public function setDatePublished(string $datePublished): static
    {
        return $this->set('datePublished', $datePublished);
    }

    /** @param string|array<string, mixed>|list<mixed>|JsonLdBuilderInterface $publisher */
    public function setPublisher(string|array|JsonLdBuilderInterface $publisher): static
    {
        return $this->set('publisher', $this->normalizeTypedValues($publisher, 'Organization'));
    }

    /**
     * A list is written as one `ItemList` with a `ListItem` for each statement, as Google expects.
     * A list that already holds an `ItemList` is kept. A list inside `@set` or `@list` is written the same way when a
     * statement in it has no type.
     *
     * @param array<string, mixed>|list<mixed>|JsonLdBuilderInterface $positiveNotes
     */
    public function setPositiveNotes(array|JsonLdBuilderInterface $positiveNotes): static
    {
        return $this->set('positiveNotes', $this->normalizeNotes($positiveNotes));
    }

    /**
     * Takes the same values as `setPositiveNotes()`.
     *
     * @param array<string, mixed>|list<mixed>|JsonLdBuilderInterface $negativeNotes
     */
    public function setNegativeNotes(array|JsonLdBuilderInterface $negativeNotes): static
    {
        return $this->set('negativeNotes', $this->normalizeNotes($negativeNotes));
    }

    /**
     * @param array<string, mixed>|list<mixed>|JsonLdBuilderInterface $notes
     * @return array<string, mixed>|list<mixed>|JsonLdBuilderInterface
     */
    private function normalizeNotes(array|JsonLdBuilderInterface $notes): array|JsonLdBuilderInterface
    {
        if (is_array($notes) && $this->isContainer($notes)) {
            /** @var array<string, mixed> $notes */
            return $this->normalizeNotesContainer($notes);
        }

        $statements = is_array($notes) ? $this->reindexList($notes) : [];
        if ($statements === [] || !array_is_list($statements)) {
            return $this->normalizeTypedValues($notes, 'ItemList');
        }

        foreach ($statements as $statement) {
            if ($this->isItemList($statement)) {
                return $this->normalizeTypedValues($notes, 'ItemList');
            }
        }

        $items = [];
        foreach ($statements as $index => $statement) {
            $items[] = $this->normalizeStatement($statement, $index + 1);
        }

        return ['@type' => 'ItemList', 'itemListElement' => $items];
    }

    /**
     * The type `ItemList` belongs to the whole list, not to each statement in it.
     *
     * @param array<string, mixed> $container
     * @return array<string, mixed>
     */
    private function normalizeNotesContainer(array $container): array
    {
        $keyword = array_key_exists('@list', $container) ? '@list' : '@set';
        $notes = $container[$keyword];
        if (!is_array($notes)) {
            return $container;
        }

        $notes = $this->reindexList($notes);
        $container[$keyword] = $notes;
        if ($this->defaultTypedValue($container, 'ListItem') !== $container) {
            /** @var array<string, mixed>|list<mixed> $notes */
            $container[$keyword] = $this->normalizeNotes($notes);
        }

        return $container;
    }

    private function normalizeStatement(mixed $statement, int $position): mixed
    {
        if (is_string($statement)) {
            return ['@type' => 'ListItem', 'name' => $statement, 'position' => $position];
        }

        // A builder is resolved when the schema is output, so its name cannot be copied here.
        if ($statement instanceof JsonLdBuilderInterface) {
            return ['@type' => 'ListItem', 'position' => $position, 'item' => $statement];
        }

        if (is_array($statement) && $this->isContainer($statement)) {
            /** @var array<string, mixed> $statement */
            return $this->defaultTypedValue($statement, 'ListItem');
        }

        // A value that is not a node, such as a number or an object with `@value`, stays as given.
        if (!is_array($statement) || $statement === [] || array_intersect(['@value', '@list', '@set'], array_keys($statement)) !== []) {
            return $statement;
        }

        if (in_array($statement['@type'] ?? 'ListItem', ['ListItem', ['ListItem']], true)) {
            return ['@type' => 'ListItem', ...array_diff_key($statement, ['@type' => true]), 'position' => $position];
        }

        $listItem = ['@type' => 'ListItem', 'position' => $position, 'item' => $statement];
        if (is_string($statement['name'] ?? null)) {
            $listItem['name'] = $statement['name'];
        }

        return $listItem;
    }

    /** A node with only an `@id` refers to a list that is written elsewhere. */
    private function isItemList(mixed $value): bool
    {
        $node = $value instanceof JsonLdBuilderInterface ? $value->toArray() : $value;

        return is_array($node) && (
            in_array('ItemList', (array) ($node['@type'] ?? []), true)
            || array_key_exists('itemListElement', $node)
            || array_keys($node) === ['@id']
        );
    }
}
