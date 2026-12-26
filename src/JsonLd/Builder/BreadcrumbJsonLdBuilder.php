<?php

declare(strict_types=1);

namespace Maatify\Seo\JsonLd\Builder;

use Maatify\Seo\Exception\SeoInvalidArgumentException;
use Maatify\Seo\JsonLd\Builder\Concerns\HasTypedValueNormalization;

final class BreadcrumbJsonLdBuilder extends AbstractJsonLdBuilder
{
    use HasTypedValueNormalization;

    public function __construct()
    {
        parent::__construct([
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => [],
        ]);
    }

    /**
     * @param string|null $url null omits `item`, which Google allows for the last breadcrumb only
     */
    public function addItem(string $name, ?string $url = null): static
    {
        $items = $this->existingValues('itemListElement');

        $previous = $items === [] ? null : $items[array_key_last($items)];
        if (is_array($previous) && !array_key_exists('item', $previous)) {
            throw SeoInvalidArgumentException::invalidValue('itemListElement', 'Only the last breadcrumb may omit its URL.');
        }

        $item = [
            '@type' => 'ListItem',
            'position' => count($items) + 1,
            'name' => $name,
        ];
        if ($url !== null) {
            $item['item'] = $url;
        }
        $items[] = $item;

        return $this->set('itemListElement', $items);
    }

    public function addBreadcrumb(string $name, ?string $url = null): static
    {
        return $this->addItem($name, $url);
    }

    /**
     * @param array<int, array{name: string, url?: string|null}> $items
     */
    public function addItems(array $items): static
    {
        foreach ($items as $item) {
            $this->addItem($item['name'], $item['url'] ?? null);
        }

        return $this;
    }

    public function clearItems(): static
    {
        return $this->set('itemListElement', []);
    }
}
