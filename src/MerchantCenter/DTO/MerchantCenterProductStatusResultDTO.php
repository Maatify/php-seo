<?php

declare(strict_types=1);

namespace Maatify\Seo\MerchantCenter\DTO;

final readonly class MerchantCenterProductStatusResultDTO
{
    /**
     * @param list<MerchantCenterDestinationStatusDTO> $destinationStatuses
     * @param list<MerchantCenterItemIssueDTO> $itemLevelIssues
     * @param ?string $base64EncodedName the product name in the encoded form that product requests also accept
     */
    public function __construct(
        public string $productName,
        public array $destinationStatuses,
        public array $itemLevelIssues,
        public ?string $creationDate,
        public ?string $lastUpdateDate,
        public ?string $googleExpirationDate,
        public ?string $base64EncodedName = null,
    ) {}
}
