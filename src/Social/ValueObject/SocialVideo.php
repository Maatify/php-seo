<?php

declare(strict_types=1);

namespace Maatify\Seo\Social\ValueObject;

/** An `og:video` file and its optional properties. */
final readonly class SocialVideo
{
    public function __construct(
        public string $url,
        public ?string $secureUrl = null,
        public ?string $type = null,
        public ?int $width = null,
        public ?int $height = null,
        public ?string $alt = null,
    ) {}
}
