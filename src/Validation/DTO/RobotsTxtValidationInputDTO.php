<?php

declare(strict_types=1);

namespace Maatify\Seo\Validation\DTO;

final readonly class RobotsTxtValidationInputDTO
{
    public function __construct(
        public string $content,
    ) {
    }
}
