<?php

declare(strict_types=1);

namespace Maatify\Seo\Social\ValueObject;

/** An `og:audio` file and its optional properties. */
final readonly class SocialAudio
{
    public function __construct(
        public string $url,
        public ?string $secureUrl = null,
        public ?string $type = null,
    ) {}
}
