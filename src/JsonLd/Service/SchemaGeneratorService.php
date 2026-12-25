<?php

declare(strict_types=1);

namespace Maatify\Seo\JsonLd\Service;

use Maatify\Seo\Exception\SeoInvalidArgumentException;
use Maatify\Seo\JsonLd\DTO\JsonLdSchemaDTO;

final readonly class SchemaGeneratorService
{
    public function generate(\JsonSerializable $schema): JsonLdSchemaDTO
    {
        $serialized = $schema->jsonSerialize();
        if (!is_array($serialized) || $serialized === []) {
            throw SeoInvalidArgumentException::emptyField('schema');
        }

        /** @var array<string, mixed> $jsonLd */
        $jsonLd = $serialized;

        return new JsonLdSchemaDTO($jsonLd);
    }

    /**
     * A node keeps its own `@context`, for example custom prefixes, unless it is the plain Schema.org one of the graph.
     *
     * @param list<\JsonSerializable> $schemas
     */
    public function generateGraph(array $schemas): JsonLdSchemaDTO
    {
        if ($schemas === []) {
            throw SeoInvalidArgumentException::emptyField('schemas');
        }

        $graph = [];
        foreach ($schemas as $schema) {
            $serialized = $this->generate($schema)->jsonSerialize();
            if (self::isSchemaOrgContext($serialized['@context'] ?? null)) {
                unset($serialized['@context']);
            }
            $graph[] = $serialized;
        }

        return new JsonLdSchemaDTO([
            '@context' => 'https://schema.org',
            '@graph' => $graph,
        ]);
    }

    private static function isSchemaOrgContext(mixed $context): bool
    {
        return is_string($context) && preg_match('#\Ahttps?://schema\.org/?\z#i', $context) === 1;
    }
}
