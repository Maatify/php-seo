<?php

declare(strict_types=1);

namespace Maatify\Seo\MerchantCenter\DTO;

final readonly class MerchantCenterAggregateRequestDTO
{
    public function __construct(
        public string $parent,
        public ?int $pageSize = null,
        public ?string $pageToken = null,
        public ?string $filter = null,
    ) {
    }
}
