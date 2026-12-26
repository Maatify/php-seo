<?php

declare(strict_types=1);

namespace Maatify\Seo\JsonLd\Builder\Concerns;

use Maatify\Seo\Common\Service\JsonDepth;
use Maatify\Seo\JsonLd\Builder\JsonLdBuilderInterface;
use Maatify\Seo\JsonLd\Exception\JsonLdBuildException;

trait HasTypedValueNormalization
{
    /**
     * Applies the default type to one value, or to each item of a non-empty list.
     *
     * A builder keeps its own type, and is resolved when the schema is output.
     *
     * @param string|array<string, mixed>|list<mixed>|JsonLdBuilderInterface $value
     * @return array<string, mixed>|list<mixed>|JsonLdBuilderInterface
     */
    protected function normalizeTypedValues(string|array|JsonLdBuilderInterface $value, string $type, string $stringKey = 'name'): array|JsonLdBuilderInterface
    {
        $value = is_array($value) ? $this->reindexList($value) : $value;
        if (is_array($value) && $value !== [] && array_is_list($value)) {
            return array_map(function (mixed $item) use ($type, $stringKey): mixed {
                if (is_string($item)) {
                    return $this->normalizeTypedValue($item, $type, $stringKey);
                }

                if (!is_array($item)) {
                    return $item;
                }

                /** @var array<string, mixed> $item */
                return $this->defaultTypedValue($item, $type);
            }, $value);
        }

        /** @var string|array<string, mixed>|JsonLdBuilderInterface $value */
        return $this->normalizeTypedValue($value, $type, $stringKey);
    }

    /**
     * Applies the default type to nodes, for a property that also accepts plain text.
     *
     * @param string|array<string, mixed>|list<mixed>|JsonLdBuilderInterface $value
     * @return string|array<string, mixed>|list<mixed>|JsonLdBuilderInterface
     */
    protected function typeNodesAndKeepText(string|array|JsonLdBuilderInterface $value, string $type): string|array|JsonLdBuilderInterface
    {
        if (is_string($value)) {
            return $value;
        }

        $value = is_array($value) ? $this->reindexList($value) : $value;
        if (is_array($value) && $value !== [] && array_is_list($value)) {
            return array_map(function (mixed $item) use ($type): mixed {
                if (!is_array($item)) {
                    return $item;
                }

                /** @var array<string, mixed> $item */
                return $this->defaultTypedValue($item, $type);
            }, $value);
        }

        /** @var array<string, mixed>|JsonLdBuilderInterface $value */
        return $this->normalizeTypedValues($value, $type);
    }

    /**
     * @param string|array<string, mixed>|JsonLdBuilderInterface $value
     * @return array<string, mixed>|JsonLdBuilderInterface
     */
    protected function normalizeTypedValue(string|array|JsonLdBuilderInterface $value, string $type, string $stringKey): array|JsonLdBuilderInterface
    {
        if ($value instanceof JsonLdBuilderInterface) {
            return $value;
        }

        if (is_string($value)) {
            return ['@type' => $type, $stringKey => $value];
        }

        return $this->defaultTypedValue($value, $type);
    }

    /**
     * Returns everything that a property holds now as a list, so that a new value can be added to it.
     *
     * @return list<mixed>
     */
    protected function existingValues(string $key): array
    {
        $current = $this->get($key);
        if (!is_array($current)) {
            return $current === null ? [] : [$current];
        }

        // A string key means that the array is one node.
        return array_filter(array_keys($current), is_string(...)) === [] ? array_values($current) : [$current];
    }

    private function appendValue(string $key, mixed $value): static
    {
        return $this->set($key, [...$this->existingValues($key), $value]);
    }

    /**
     * An empty value describes nothing, and a node with only an `@id` refers to a node that has its own type.
     * An object with `@value`, `@list`, or `@set` is not a node, so it cannot have an entity type. The nodes inside
     * `@list` and `@set` get the type instead, and text inside them stays as given.
     *
     * @param array<string, mixed>|JsonLdBuilderInterface $value
     * @return array<string, mixed>|JsonLdBuilderInterface
     */
    protected function defaultTypedValue(array|JsonLdBuilderInterface $value, string $type): array|JsonLdBuilderInterface
    {
        if (is_array($value) && $this->isContainer($value)) {
            return $this->mapContainer($value, function (array $item) use ($type): array {
                /** @var array<string, mixed> $item */
                return (array) $this->defaultTypedValue($item, $type);
            });
        }

        if (is_array($value) && $value !== [] && array_keys($value) !== ['@id'] && !isset($value['@type']) && array_intersect(['@value', '@list', '@set'], array_keys($value)) === []) {
            $value['@type'] = $type;
        }

        return $value;
    }

    /**
     * Whether the value only holds the values of a property, in `@list` or `@set`.
     *
     * @param array<array-key, mixed> $value
     */
    protected function isContainer(array $value): bool
    {
        $keys = array_values(array_diff(array_keys($value), ['@index']));

        return $keys === ['@list'] || $keys === ['@set'];
    }

    /**
     * Changes each array inside a `@list` or `@set` container, whether it holds one value or a list. A list directly
     * inside a list is not a node, so it stays as given.
     *
     * @param array<string, mixed> $container
     * @param callable(array<array-key, mixed>): array<array-key, mixed> $change
     * @return array<string, mixed>
     */
    protected function mapContainer(array $container, callable $change): array
    {
        if (JsonDepth::isTooDeep($container)) {
            throw JsonLdBuildException::schemaContainsItself();
        }

        $keyword = array_key_exists('@list', $container) ? '@list' : '@set';
        $content = $container[$keyword];
        if (is_array($content)) {
            $content = $this->reindexList($content);
            $container[$keyword] = array_is_list($content)
                ? array_map(fn(mixed $item): mixed => is_array($item) && !array_is_list($this->reindexList($item)) ? $change($item) : $item, $content)
                : $change($content);
        }

        return $container;
    }
}
