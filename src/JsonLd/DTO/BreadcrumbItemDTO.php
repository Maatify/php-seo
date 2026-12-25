<?php

declare(strict_types=1);

namespace Maatify\Seo\JsonLd\DTO;

use Maatify\Seo\Exception\SeoInvalidArgumentException;

final readonly class BreadcrumbItemDTO implements \JsonSerializable
{
    /**
     * @param string|null $url null omits `item`, which Google allows for the last breadcrumb only
     */
    public function __construct(
        public string $name,
        public ?string $url,
        public int $position,
    ) {
        if (trim($this->name) === '') {
            throw SeoInvalidArgumentException::emptyField('name');
        }
        if ($this->url !== null && trim($this->url) === '') {
            throw SeoInvalidArgumentException::emptyField('url');
        }
        if ($this->position < 1) {
            throw SeoInvalidArgumentException::invalidId('position');
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        $item = [
            '@type' => 'ListItem',
            'position' => $this->position,
            'name' => trim($this->name),
        ];
        if ($this->url !== null) {
            $item['item'] = trim($this->url);
        }

        return $item;
    }
}
