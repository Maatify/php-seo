<?php

declare(strict_types=1);

namespace Maatify\Seo\JsonLd\Builder;

use Maatify\Seo\Common\Service\JsonDepth;
use Maatify\Seo\JsonLd\Exception\JsonLdBuildException;

trait JsonLdBuilderTrait
{
    /** @var array<string, mixed> */
    protected array $schema = [];

    /** @var array<int, true> The nested builders that are being resolved, by object id. */
    private array $openJsonLdBuilders = [];

    public function set(string $key, mixed $value): static
    {
        $this->schema[$key] = is_array($value) ? $this->reindexList($value) : $value;

        return $this;
    }

    public function remove(string $key): static
    {
        unset($this->schema[$key]);

        return $this;
    }

    public function has(string $key): bool
    {
        return array_key_exists($key, $this->schema);
    }

    public function get(string $key): mixed
    {
        return $this->schema[$key] ?? null;
    }

    /**
     * @return array<string, mixed>
     * @throws JsonLdBuildException When a builder or array contains itself, or an array has more levels than json_encode() writes by default.
     */
    public function toArray(): array
    {
        $schema = $this->schema;
        if (JsonDepth::isTooDeep($schema)) {
            throw JsonLdBuildException::schemaContainsItself();
        }

        foreach ($schema as $key => $value) {
            $schema[$key] = $this->resolveNode($value);
        }

        return $schema;
    }

    /**
     * Removes the gaps from the keys of a list, for example after array_filter(). A gap would turn it into a JSON object.
     *
     * A string key means that the array is one node.
     *
     * @template T
     * @param array<array-key, T> $value
     * @return array<array-key, T>
     */
    protected function reindexList(array $value): array
    {
        return array_filter(array_keys($value), is_string(...)) === [] ? array_values($value) : $value;
    }

    protected function resolveNode(mixed $node): mixed
    {
        if ($node instanceof JsonLdBuilderInterface) {
            $id = spl_object_id($node);
            if (isset($this->openJsonLdBuilders[$id])) {
                throw JsonLdBuildException::schemaContainsItself();
            }

            $this->openJsonLdBuilders[$id] = true;
            try {
                $resolved = $node->toArray();
                unset($resolved['@context']);
                // The builders of this package have already checked their arrays.
                if (!$node instanceof self && JsonDepth::isTooDeep($resolved)) {
                    throw JsonLdBuildException::schemaContainsItself();
                }

                foreach ($resolved as $key => $value) {
                    $resolved[$key] = $this->resolveNode($value);
                }
            } finally {
                unset($this->openJsonLdBuilders[$id]);
            }

            return $resolved;
        }

        if (is_array($node)) {
            $resolved = $node;

            foreach ($resolved as $key => $value) {
                $resolved[$key] = $this->resolveNode($value);
            }

            return $resolved;
        }

        return $node;
    }

    public function toJson(int $flags = 0): string
    {
        try {
            return json_encode($this->toArray(), $flags | JSON_THROW_ON_ERROR);
        } catch (\JsonException $exception) {
            throw JsonLdBuildException::encodingFailed($exception);
        }
    }
}
