<?php

declare(strict_types=1);

namespace Maatify\Seo\Validation\Service;

use Maatify\Seo\Common\Service\HttpUrlValidator;
use Maatify\Seo\Exception\SeoInvalidArgumentException;
use Maatify\Seo\Validation\DTO\SeoCompanionValidationResultDTO;
use Maatify\Seo\Validation\DTO\SeoValidationContextDTO;
use Maatify\Seo\Validation\DTO\SeoValidationIssueDTO;
use Maatify\Seo\Validation\DTO\SeoValidationResultDTO;

final class SeoMetaValidator
{
    /** The default depth of json_encode(). */
    private const JSON_MAX_DEPTH = 512;

    /**
     * @param array<string, mixed>|object $meta
     * @param array<string, mixed> $options
     */
    public static function validate(array|object $meta, array $options = []): SeoValidationResultDTO
    {
        $titleMinLength = self::intOption($options, 'titleMinLength', 10);
        $titleMaxLength = self::intOption($options, 'titleMaxLength', 60);
        $descriptionMinLength = self::intOption($options, 'descriptionMinLength', 50);
        $descriptionMaxLength = self::intOption($options, 'descriptionMaxLength', 160);
        $requireCanonical = self::boolOption($options, 'requireCanonical', false);

        if ($titleMinLength < 0 || $titleMaxLength < 1 || $titleMinLength > $titleMaxLength) {
            throw SeoInvalidArgumentException::invalidValue('title length limits', 'Expected non-negative minimum less than or equal to maximum.');
        }

        if ($descriptionMinLength < 0 || $descriptionMaxLength < 1 || $descriptionMinLength > $descriptionMaxLength) {
            throw SeoInvalidArgumentException::invalidValue('description length limits', 'Expected non-negative minimum less than or equal to maximum.');
        }

        $issues = [];
        $title = self::stringValue(self::value($meta, ['title', 'metaTitle']));
        if ($title === null || $title === '') {
            $issues[] = self::issue('missing_title', 'error', 'Meta title is required.', 'title');
        } else {
            self::validateLength($issues, $title, 'title', $titleMinLength, $titleMaxLength, 'title');
        }

        $description = self::stringValue(self::value($meta, ['description', 'metaDescription']));
        if ($description === null || $description === '') {
            $issues[] = self::issue('missing_description', 'warning', 'Meta description is recommended.', 'description');
        } else {
            self::validateLength($issues, $description, 'description', $descriptionMinLength, $descriptionMaxLength, 'description');
        }

        $canonical = self::stringValue(self::value($meta, ['canonical', 'canonicalUrl', 'canonical_url']));
        if ($canonical === null || $canonical === '') {
            if ($requireCanonical) {
                $issues[] = self::issue('missing_canonical', 'warning', 'Canonical URL is recommended.', 'canonical');
            }
        } elseif (!HttpUrlValidator::isValid($canonical)) {
            $issues[] = self::issue('invalid_canonical', 'error', 'Canonical URL must be a valid absolute URL.', 'canonical');
        }

        self::validateRobots($issues, self::value($meta, ['robots']));
        self::validateOpenGraph($issues, $meta);
        self::validateTwitter($issues, $meta);
        self::validateJsonLd($issues, self::value($meta, ['jsonLd', 'json_ld', 'schema', 'schemas']));

        return new SeoValidationResultDTO($issues);
    }

    /**
     * @param array<string, mixed>|object $meta
     * @param array<string, mixed> $options
     */
    public static function validateWithCompanion(
        array|object $meta,
        array $options = [],
        ?SeoValidationContextDTO $context = null,
    ): SeoCompanionValidationResultDTO {
        $legacy = self::validate($meta, $options);

        return OpenGraphValidationSupport::build($meta, $legacy, $context);
    }

    /** @param array<string, mixed> $options */
    private static function intOption(array $options, string $key, int $default): int
    {
        if (!array_key_exists($key, $options)) {
            return $default;
        }

        if (!is_int($options[$key])) {
            throw SeoInvalidArgumentException::invalidValue($key, 'Expected integer.');
        }

        return $options[$key];
    }

    /** @param array<string, mixed> $options */
    private static function boolOption(array $options, string $key, bool $default): bool
    {
        if (!array_key_exists($key, $options)) {
            return $default;
        }

        if (!is_bool($options[$key])) {
            throw SeoInvalidArgumentException::invalidValue($key, 'Expected boolean.');
        }

        return $options[$key];
    }

    /**
     * @param array<array-key, mixed>|object $source
     * @param list<array-key> $names
     */
    private static function value(array|object $source, array $names): mixed
    {
        foreach ($names as $name) {
            if (is_array($source) && array_key_exists($name, $source)) {
                return $source[$name];
            }
            if (is_object($source) && isset($source->{$name})) {
                return $source->{$name};
            }
        }
        return null;
    }

    private static function stringValue(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }
        if (is_string($value) || is_numeric($value)) {
            return trim((string) $value);
        }
        return null;
    }

    /** @param list<SeoValidationIssueDTO> $issues */
    private static function validateLength(array &$issues, string $value, string $codePrefix, int $min, int $max, string $field): void
    {
        $length = CharacterCounter::count($value);
        if ($length < $min) {
            $issues[] = self::issue($codePrefix . '_too_short', 'warning', ucfirst($field) . ' is shorter than the recommended length.', $field);
        }
        if ($length > $max) {
            $issues[] = self::issue($codePrefix . '_too_long', 'warning', ucfirst($field) . ' is longer than the recommended length.', $field);
        }
    }

    /** @param list<SeoValidationIssueDTO> $issues */
    private static function validateRobots(array &$issues, mixed $robots): void
    {
        $directives = [];
        if (is_string($robots)) {
            $parts = preg_split('/[\s,]+/', strtolower($robots));
            $directives = is_array($parts) ? $parts : [];
        } elseif (is_array($robots)) {
            foreach ($robots as $directive) {
                if (is_string($directive) || is_numeric($directive)) {
                    $directives[] = strtolower(trim((string) $directive));
                }
            }
        }

        $directives = array_values(array_filter($directives, static fn(string $directive): bool => $directive !== ''));
        if (in_array('index', $directives, true) && in_array('noindex', $directives, true)) {
            $issues[] = self::issue('robots_index_conflict', 'warning', 'Robots directives include conflicting index values.', 'robots');
        }
        if (in_array('follow', $directives, true) && in_array('nofollow', $directives, true)) {
            $issues[] = self::issue('robots_follow_conflict', 'warning', 'Robots directives include conflicting follow values.', 'robots');
        }
    }

    /**
     * @param list<SeoValidationIssueDTO> $issues
     * @param array<string, mixed>|object $meta
     */
    private static function validateOpenGraph(array &$issues, array|object $meta): void
    {
        $og = self::value($meta, ['openGraph', 'og']);
        if (!OpenGraphValidationSupport::isActive($meta)) {
            return;
        }
        if (is_array($og) || is_object($og)) {
            /** @var array<string, mixed>|object $ogSource */
            $ogSource = $og;
            self::requireOpenGraphField($issues, $ogSource, 'og:title', ['og:title', 'title', 'openGraphTitle', 'open_graph_title']);
            self::requireOpenGraphField($issues, $ogSource, 'og:description', ['og:description', 'description', 'openGraphDescription', 'open_graph_description']);
            self::requireOpenGraphImage($issues, $ogSource, ['og:image', 'og:image:url', 'image', 'openGraphImage', 'open_graph_image']);
            return;
        }

        self::requireOpenGraphField($issues, $meta, 'og:title', ['openGraphTitle', 'open_graph_title']);
        self::requireOpenGraphField($issues, $meta, 'og:description', ['openGraphDescription', 'open_graph_description']);
        self::requireOpenGraphImage($issues, $meta, ['openGraphImage', 'open_graph_image']);
    }

    /**
     * @param list<SeoValidationIssueDTO> $issues
     * @param array<string, mixed>|object $meta
     */
    private static function validateTwitter(array &$issues, array|object $meta): void
    {
        $twitter = self::value($meta, ['twitter']);
        $hasTwitter = is_array($twitter) || is_object($twitter) || self::value($meta, ['twitterCard', 'twitter_card']) !== null || self::value($meta, ['twitterTitle', 'twitter_title']) !== null || self::value($meta, ['twitterDescription', 'twitter_description']) !== null;
        if (!$hasTwitter) {
            return;
        }
        if (is_array($twitter) || is_object($twitter)) {
            /** @var array<string, mixed>|object $twitterSource */
            $twitterSource = $twitter;
            self::requireTwitterField($issues, $twitterSource, 'card', ['card', 'twitterCard', 'twitter_card']);
            self::requireTwitterField($issues, $twitterSource, 'title', ['title', 'twitterTitle', 'twitter_title']);
            self::requireTwitterField($issues, $twitterSource, 'description', ['description', 'twitterDescription', 'twitter_description']);
            return;
        }

        self::requireTwitterField($issues, $meta, 'card', ['twitterCard', 'twitter_card']);
        self::requireTwitterField($issues, $meta, 'title', ['twitterTitle', 'twitter_title']);
        self::requireTwitterField($issues, $meta, 'description', ['twitterDescription', 'twitter_description']);
    }


    /**
     * @param list<SeoValidationIssueDTO> $issues
     * @param array<string, mixed>|object $source
     * @param list<string> $fieldNames
     */
    private static function requireOpenGraphField(array &$issues, array|object $source, string $field, array $fieldNames): void
    {
        $value = self::stringValue(self::value($source, $fieldNames));
        if ($value === null || $value === '') {
            $issues[] = self::issue('missing_' . str_replace(':', '_', $field), 'warning', $field . ' is recommended when OpenGraph data is provided.', $field);
        }
    }

    /**
     * @param list<SeoValidationIssueDTO> $issues
     * @param array<string, mixed>|object $source
     * @param list<string> $fieldNames
     */
    private static function requireOpenGraphImage(array &$issues, array|object $source, array $fieldNames): void
    {
        foreach ($fieldNames as $fieldName) {
            if (self::hasOpenGraphImage(self::value($source, [$fieldName]))) {
                return;
            }
        }

        $issues[] = self::issue('missing_og_image', 'warning', 'og:image is recommended when OpenGraph data is provided.', 'og:image');
    }

    /** An image is a URL, an object or array that holds its URL, or a list of them. */
    private static function hasOpenGraphImage(mixed $image): bool
    {
        if (is_array($image) && OpenGraphValidationSupport::isImageList($image)) {
            foreach ($image as $item) {
                if (self::hasOpenGraphImage($item)) {
                    return true;
                }
            }

            return false;
        }

        if (is_array($image) || is_object($image)) {
            $image = self::value($image, ['url', 'og:image', 'og:image:url']);
        }

        return !in_array(self::stringValue($image), [null, ''], true);
    }

    /**
     * @param list<SeoValidationIssueDTO> $issues
     * @param array<string, mixed>|object $source
     * @param list<string> $fieldNames
     */
    private static function requireTwitterField(array &$issues, array|object $source, string $field, array $fieldNames): void
    {
        $value = self::stringValue(self::value($source, $fieldNames));
        if ($value === null || $value === '') {
            $issues[] = self::issue('missing_twitter_' . $field, 'warning', 'Twitter ' . $field . ' is recommended when Twitter data is provided.', 'twitter.' . $field);
        }
    }

    /** @param list<SeoValidationIssueDTO> $issues */
    private static function validateJsonLd(array &$issues, mixed $jsonLd): void
    {
        if ($jsonLd === null) {
            return;
        }
        if (!is_array($jsonLd) || $jsonLd === []) {
            $issues[] = self::issue('invalid_json_ld', 'warning', 'JSON-LD schema data should be a non-empty array.', 'jsonLd');
            return;
        }

        if (!array_is_list($jsonLd)) {
            $jsonLd = self::readJsonLdSchema($jsonLd);
            if ($jsonLd === null) {
                $issues[] = self::unwritableJsonLdIssue('jsonLd');
                return;
            }

            if (self::isJsonLdGraphDocument($jsonLd)) {
                self::validateJsonLdGraph($issues, $jsonLd, 'jsonLd');
                return;
            }

            self::validateJsonLdNode($issues, $jsonLd, 'jsonLd');
            return;
        }

        foreach ($jsonLd as $key => $schema) {
            if (!is_array($schema) || $schema === []) {
                $issues[] = self::issue('invalid_json_ld_schema', 'warning', 'JSON-LD schema entries should be non-empty arrays.', 'jsonLd.' . $key);
                continue;
            }

            if (array_is_list($schema)) {
                $issues[] = self::issue('json_ld_invalid_node', 'error', 'Top-level JSON-LD list entries should be non-empty associative nodes.', 'jsonLd.' . $key);
                continue;
            }

            $schema = self::readJsonLdSchema($schema);
            if ($schema === null) {
                $issues[] = self::unwritableJsonLdIssue('jsonLd.' . $key);
                continue;
            }

            if (self::isJsonLdGraphDocument($schema)) {
                self::validateJsonLdGraph($issues, $schema, 'jsonLd.' . $key);
                continue;
            }

            self::validateJsonLdNode($issues, $schema, 'jsonLd.' . $key);
        }
    }

    /**
     * @param list<SeoValidationIssueDTO> $issues
     * @param array<array-key, mixed> $document
     */
    private static function validateJsonLdGraph(array &$issues, array $document, string $field): void
    {
        $graph = $document['@graph'] ?? null;
        // JSON-LD 1.1 allows one node object as well as an array of them.
        if (is_array($graph) && self::isJsonLdReference($graph)) {
            return;
        }

        if (is_array($graph) && array_key_exists('@type', $graph)) {
            self::validateJsonLdNode($issues, $graph, $field . '.@graph');
            return;
        }

        if (!is_array($graph) || $graph === [] || !array_is_list($graph)) {
            $issues[] = self::issue('json_ld_invalid_node', 'error', 'JSON-LD @graph should be a typed node or a non-empty numeric list of associative nodes.', $field . '.@graph');
            return;
        }

        foreach ($graph as $key => $node) {
            $nodeField = $field . '.@graph.' . $key;
            if (!is_array($node) || $node === [] || array_is_list($node)) {
                $issues[] = self::issue('json_ld_invalid_node', 'error', 'JSON-LD graph entries should be non-empty associative nodes.', $nodeField);
                continue;
            }

            if (self::isJsonLdReference($node)) {
                continue;
            }

            self::validateJsonLdNode($issues, $node, $nodeField);
        }
    }

    /**
     * @param list<SeoValidationIssueDTO> $issues
     * @param array<array-key, mixed> $node
     */
    private static function validateJsonLdNode(array &$issues, array $node, string $field): void
    {
        $hasValidType = array_key_exists('@type', $node) && self::isValidJsonLdType($node['@type']);
        if (!array_key_exists('@type', $node)) {
            $issues[] = self::issue('json_ld_missing_type', 'error', 'JSON-LD nodes should include a non-empty @type.', $field . '.@type');
        } elseif (!self::isValidJsonLdType($node['@type'])) {
            $issues[] = self::issue('json_ld_invalid_type', 'error', 'JSON-LD @type should be a non-empty string or a non-empty numeric list of non-empty strings.', $field . '.@type');
        }

        if (array_key_exists('@value', $node) && !JsonLdSemanticValidator::isValueObject($node)) {
            $issues[] = self::issue('json_ld_invalid_property', 'error', 'Beside @value, a JSON-LD object should hold only @type, @language, @direction, @index, and @context.', $field . '.@value');
        }

        if ($hasValidType) {
            JsonLdSemanticValidator::validate($node, $field, $issues);
        }

        foreach ($node as $key => $value) {
            // A typed node may hold an empty graph.
            if ($key === '@context' || $key === '@type' || ($key === '@graph' && $value === [])) {
                continue;
            }

            if ($key === '@graph') {
                self::validateJsonLdGraph($issues, $node, $field);
                continue;
            }

            // The value of @reverse is a map of properties, not a node.
            if ($key === '@reverse' && is_array($value) && !array_is_list($value)) {
                foreach ($value as $property => $subject) {
                    self::validateJsonLdNestedValue($issues, $subject, $field . '.@reverse.' . $property);
                }

                continue;
            }

            // An empty PHP array may stand for an empty map.
            if ($key === '@reverse' && $value !== [] && (!is_object($value) || self::isNumberedObject($value))) {
                $issues[] = self::issue('json_ld_invalid_property', 'error', 'JSON-LD @reverse should be a map from property names to nodes.', $field . '.@reverse');
                continue;
            }

            self::validateJsonLdNestedValue($issues, $value, $field . '.' . $key);
        }
    }

    /**
     * @param list<SeoValidationIssueDTO> $issues
     */
    private static function validateJsonLdNestedValue(array &$issues, mixed $value, string $field): void
    {
        if (self::isNumberedObject($value)) {
            $issues[] = self::issue('json_ld_missing_type', 'error', 'JSON-LD nodes should include a non-empty @type.', $field . '.@type');
            return;
        }

        if (!is_array($value) || $value === []) {
            return;
        }

        if (array_is_list($value)) {
            foreach ($value as $key => $item) {
                self::validateJsonLdNestedValue($issues, $item, $field . '.' . $key);
            }

            return;
        }

        if (self::isJsonLdGraphDocument($value)) {
            self::validateJsonLdGraph($issues, $value, $field);
            return;
        }

        $container = JsonLdSemanticValidator::containerKeyword($value);
        if ($container !== null) {
            self::validateJsonLdNestedValue($issues, $value[$container], $field . '.' . $container);
            return;
        }

        if (self::isJsonLdReference($value)) {
            return;
        }

        if (JsonLdSemanticValidator::isValueObject($value)) {
            $type = $value['@type'] ?? null;
            if (array_key_exists('@type', $value) && (!is_string($type) || trim($type) === '')) {
                $issues[] = self::issue('json_ld_invalid_type', 'error', 'The @type of a JSON-LD @value object should be one non-empty string.', $field . '.@type');
                return;
            }

            if (array_key_exists('@type', $value) && (array_key_exists('@language', $value) || array_key_exists('@direction', $value))) {
                $issues[] = self::issue('json_ld_invalid_type', 'error', 'A JSON-LD @value object should not have an @type together with @language or @direction.', $field . '.@type');
            }

            if ($type !== '@json' && self::isJsonArrayOrObject($value['@value'])) {
                $issues[] = self::issue('json_ld_invalid_property', 'error', 'A JSON-LD @value should be a string, number, boolean, or null, unless its @type is @json.', $field . '.@value');
            }

            return;
        }

        self::validateJsonLdNode($issues, $value, $field);
    }

    /**
     * @param array<array-key, mixed> $schema
     * @return array<array-key, mixed>|null Null when json_encode() cannot write the schema.
     */
    private static function readJsonLdSchema(array $schema): ?array
    {
        if (self::isTooDeep($schema)) {
            return null;
        }

        $read = [];
        $schema = self::jsonLdArray($schema, $read);

        // The objects are arrays now, so a second count includes their levels.
        return $schema === null || ($read !== [] && self::isTooDeep($schema)) ? null : $schema;
    }

    /**
     * Whether the array has more levels than json_encode() writes by default. An array that contains itself through a
     * PHP reference has no end, so it is always too deep. PHP offers no reliable way to find such a reference.
     *
     * @param array<array-key, mixed> $value
     */
    private static function isTooDeep(array $value): bool
    {
        // One iterator for each open level. A recursive call for each level could reach the nesting limit of Xdebug.
        $levels = [new \ArrayIterator($value)];
        while ($levels !== []) {
            $level = $levels[array_key_last($levels)];
            if (!$level->valid()) {
                array_pop($levels);
                continue;
            }

            $item = $level->current();
            $level->next();
            if (is_array($item)) {
                if (count($levels) === self::JSON_MAX_DEPTH) {
                    return true;
                }

                $levels[] = new \ArrayIterator($item);
            }
        }

        return false;
    }

    /**
     * Replaces the PHP objects in a schema with the arrays that give the same JSON.
     *
     * @param array<array-key, mixed> $value
     * @param array<int, array{object, array<array-key, mixed>|null}> $read The objects read so far by id, with their content, so each object is read once. Null content means that the read has not finished.
     * @return array<array-key, mixed>|null Null when an object or array contains itself.
     */
    private static function jsonLdArray(array $value, array &$read = []): ?array
    {
        // A new array, because a write to $value could reach a variable of the caller through a PHP reference.
        $result = [];
        foreach ($value as $key => $item) {
            $result[$key] = $item;
            if (is_array($item)) {
                $content = self::jsonLdArray($item, $read);
            } elseif (is_object($item) && self::isJsonArrayOrObject($item)) {
                $id = spl_object_id($item);
                if (!array_key_exists($id, $read)) {
                    // An array with these keys would become a JSON list, so an empty or numbered object stays as given.
                    $properties = self::jsonProperties($item);
                    if (array_is_list($properties)) {
                        continue;
                    }

                    // Keeping the object stops PHP from giving its id to another object.
                    $read[$id] = [$item, null];
                    $read[$id] = [$item, self::isTooDeep($properties) ? null : self::jsonLdArray($properties, $read)];
                }

                $content = $read[$id][1];
            } else {
                continue;
            }

            if ($content === null) {
                return null;
            }

            $result[$key] = $content;
        }

        return $result;
    }

    private static function unwritableJsonLdIssue(string $field): SeoValidationIssueDTO
    {
        return self::issue('json_ld_invalid_node', 'error', 'A JSON-LD schema should not have a PHP object or array that contains itself, or more than ' . self::JSON_MAX_DEPTH . ' levels, because json_encode() cannot write it.', $field);
    }

    /**
     * The public properties, or the entries of an ArrayObject. This runs no code of the object.
     *
     * @return array<array-key, mixed>
     */
    private static function jsonProperties(object $value): array
    {
        if ($value instanceof \Closure) {
            return [];
        }

        // The cast marks the names of private and protected properties with a null byte.
        return array_filter((array) $value, static fn(int|string $name): bool => !str_starts_with((string) $name, "\0"), ARRAY_FILTER_USE_KEY);
    }

    /** A PHP object such as `new ArrayObject(['a'])` becomes the JSON object `{"0": "a"}`, not a list. */
    private static function isNumberedObject(mixed $value): bool
    {
        if (!is_object($value) || !self::isJsonArrayOrObject($value)) {
            return false;
        }

        $properties = self::jsonProperties($value);

        return $properties !== [] && array_is_list($properties);
    }

    /** A backed enum, or an object that chooses its own JSON form, may become a scalar. */
    private static function isJsonArrayOrObject(mixed $value): bool
    {
        return is_array($value) || (is_object($value) && !$value instanceof \JsonSerializable && !$value instanceof \BackedEnum);
    }

    /**
     * With an `@type`, the object that holds `@graph` is also a node with its own properties.
     * With `@value`, it is not a valid object, so it gets the checks of a node.
     *
     * @param array<array-key, mixed> $value
     */
    private static function isJsonLdGraphDocument(array $value): bool
    {
        return array_key_exists('@graph', $value) && !array_key_exists('@type', $value) && !array_key_exists('@value', $value);
    }

    /**
     * A node reference holds only @id, so it needs no @type.
     *
     * @param array<array-key, mixed> $value
     */
    private static function isJsonLdReference(array $value): bool
    {
        return array_keys($value) === ['@id'] && is_string($value['@id']) && trim($value['@id']) !== '';
    }

    private static function isValidJsonLdType(mixed $type): bool
    {
        if (is_string($type)) {
            return trim($type) !== '';
        }

        if (!is_array($type) || $type === [] || !array_is_list($type)) {
            return false;
        }

        foreach ($type as $typeValue) {
            if (!is_string($typeValue) || trim($typeValue) === '') {
                return false;
            }
        }

        return true;
    }

    private static function issue(string $code, string $severity, string $message, ?string $field): SeoValidationIssueDTO
    {
        return new SeoValidationIssueDTO($code, $severity, $message, $field);
    }
}
