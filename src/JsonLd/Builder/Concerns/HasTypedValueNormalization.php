<?php

declare(strict_types=1);

namespace Maatify\Seo\JsonLd\Builder\Concerns;

trait HasTypedValueNormalization
{
    /**
     * Applies the default type to one value, or to each item of a non-empty list.
     *
     * @param string|array<string, mixed>|list<mixed> $value
     * @return array<string, mixed>|list<mixed>
     */
    protected function normalizeTypedValues(string|array $value, string $type, string $stringKey = 'name'): array
    {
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

        /** @var string|array<string, mixed> $value */
        return $this->normalizeTypedValue($value, $type, $stringKey);
    }

    /**
     * @param string|array<string, mixed> $value
     * @return array<string, mixed>
     */
    protected function normalizeTypedValue(string|array $value, string $type, string $stringKey): array
    {
        if (is_string($value)) {
            return ['@type' => $type, $stringKey => $value];
        }

        if (!isset($value['@type'])) {
            $value['@type'] = $type;
        }

        return $value;
    }

    /**
     * @param array<string, mixed> $value
     * @return array<string, mixed>
     */
    protected function defaultTypedValue(array $value, string $type): array
    {
        if (!isset($value['@type'])) {
            $value['@type'] = $type;
        }

        return $value;
    }
}
