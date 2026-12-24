<?php

declare(strict_types=1);

namespace Maatify\Seo\MerchantCenter\Contract;

use Maatify\Seo\MerchantCenter\DTO\MerchantCenterAggregateRequestDTO;
use Maatify\Seo\MerchantCenter\DTO\MerchantCenterProductRequestDTO;
use Maatify\Seo\MerchantCenter\DTO\MerchantCenterTransportResponseDTO;

interface MerchantCenterTransportInterface
{
    public function getProduct(
        MerchantCenterProductRequestDTO $request,
    ): MerchantCenterTransportResponseDTO;

    public function listAggregateProductStatuses(
        MerchantCenterAggregateRequestDTO $request,
    ): MerchantCenterTransportResponseDTO;
}
