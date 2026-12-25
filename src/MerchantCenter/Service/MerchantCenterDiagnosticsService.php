<?php

declare(strict_types=1);

namespace Maatify\Seo\MerchantCenter\Service;

use Maatify\Seo\MerchantCenter\Contract\MerchantCenterTransportInterface;
use Maatify\Seo\MerchantCenter\DTO\MerchantCenterAggregateRequestDTO;
use Maatify\Seo\MerchantCenter\DTO\MerchantCenterAggregateStatusListResultDTO;
use Maatify\Seo\MerchantCenter\DTO\MerchantCenterProductRequestDTO;
use Maatify\Seo\MerchantCenter\DTO\MerchantCenterProductStatusResultDTO;
use Maatify\Seo\MerchantCenter\DTO\MerchantCenterTransportResponseDTO;
use Maatify\Seo\MerchantCenter\Exception\MerchantCenterInvalidRequestException;
use Maatify\Seo\MerchantCenter\Exception\MerchantCenterTransportException;
use Maatify\Seo\MerchantCenter\Mapper\MerchantCenterResponseMapper;

final readonly class MerchantCenterDiagnosticsService
{
    public function __construct(
        private MerchantCenterTransportInterface $transport,
        private MerchantCenterResponseMapper $responseMapper,
    ) {}

    public function getProductDiagnostics(
        MerchantCenterProductRequestDTO $request,
    ): MerchantCenterProductStatusResultDTO {
        $this->validateProductRequest($request);

        $response = $this->transport->getProduct($request);
        $this->assertSuccessfulResponse($response);

        return $this->responseMapper->mapProductResponse($response->decodedBody);
    }

    public function listAggregateProductDiagnostics(
        MerchantCenterAggregateRequestDTO $request,
    ): MerchantCenterAggregateStatusListResultDTO {
        $this->validateAggregateRequest($request);

        $response = $this->transport->listAggregateProductStatuses($request);
        $this->assertSuccessfulResponse($response);

        return $this->responseMapper->mapAggregateStatusListResponse($response->decodedBody);
    }

    private function validateProductRequest(MerchantCenterProductRequestDTO $request): void
    {
        if (trim($request->name) === '') {
            throw MerchantCenterInvalidRequestException::forField(
                'name',
                'a product resource name is required',
            );
        }
    }

    private function validateAggregateRequest(MerchantCenterAggregateRequestDTO $request): void
    {
        if (trim($request->parent) === '') {
            throw MerchantCenterInvalidRequestException::forField(
                'parent',
                'an account resource name is required',
            );
        }

        if ($request->pageSize !== null && $request->pageSize < 1) {
            throw MerchantCenterInvalidRequestException::forField(
                'pageSize',
                'must be positive when provided',
            );
        }

        if ($request->pageToken !== null && trim($request->pageToken) === '') {
            throw MerchantCenterInvalidRequestException::forField(
                'pageToken',
                'must be non-empty when provided',
            );
        }

        if ($request->filter !== null && trim($request->filter) === '') {
            throw MerchantCenterInvalidRequestException::forField(
                'filter',
                'must be non-empty when provided',
            );
        }
    }

    private function assertSuccessfulResponse(MerchantCenterTransportResponseDTO $response): void
    {
        if ($response->httpStatus < 200 || $response->httpStatus >= 300) {
            throw MerchantCenterTransportException::forHttpStatus($response->httpStatus, $response->decodedBody);
        }
    }
}
