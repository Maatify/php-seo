<?php

declare(strict_types=1);

namespace Maatify\Seo\JsonLd\Builder;

abstract class AbstractJsonLdBuilder implements JsonLdBuilderInterface, \JsonSerializable
{
    use JsonLdBuilderTrait;

    /** @param array<string, mixed> $schema */
    public function __construct(array $schema = [])
    {
        $this->schema = $schema;
    }

    /**
     * Returns the same array as toArray(), so that a builder can be passed wherever a serializable schema is accepted.
     *
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
