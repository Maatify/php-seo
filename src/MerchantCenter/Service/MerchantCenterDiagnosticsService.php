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
        $request = $this->trimmedProductRequest($request);
        $this->validateProductRequest($request);

        $response = $this->transport->getProduct($request);
        $this->assertSuccessfulResponse($response);

        return $this->responseMapper->mapProductResponse($response->decodedBody);
    }

    public function listAggregateProductDiagnostics(
        MerchantCenterAggregateRequestDTO $request,
    ): MerchantCenterAggregateStatusListResultDTO {
        $request = $this->trimmedAggregateRequest($request);
        $this->validateAggregateRequest($request);

        $response = $this->transport->listAggregateProductStatuses($request);
        $this->assertSuccessfulResponse($response);

        return $this->responseMapper->mapAggregateStatusListResponse($response->decodedBody);
    }

    /** The transport gets the values that were validated. An unchanged request is passed as is. */
    private function trimmedProductRequest(MerchantCenterProductRequestDTO $request): MerchantCenterProductRequestDTO
    {
        $name = trim($request->name);

        return $name === $request->name ? $request : new MerchantCenterProductRequestDTO($name);
    }

    /** The transport gets the values that were validated. An unchanged request is passed as is. */
    private function trimmedAggregateRequest(MerchantCenterAggregateRequestDTO $request): MerchantCenterAggregateRequestDTO
    {
        $trimmed = new MerchantCenterAggregateRequestDTO(
            parent: trim($request->parent),
            pageSize: $request->pageSize,
            pageToken: $request->pageToken === null ? null : trim($request->pageToken),
            filter: $request->filter === null ? null : trim($request->filter),
        );

        return get_object_vars($trimmed) === get_object_vars($request) ? $request : $trimmed;
    }

    private function validateProductRequest(MerchantCenterProductRequestDTO $request): void
    {
        if ($request->name === '') {
            throw MerchantCenterInvalidRequestException::forField(
                'name',
                'a product resource name is required',
            );
        }

        if (preg_match('~\Aaccounts/[^/]+/products/[^/]+\z~', $request->name) !== 1) {
            throw MerchantCenterInvalidRequestException::forField(
                'name',
                'the format accounts/{account}/products/{product} is required; a product ID with a slash must be base64url encoded',
            );
        }
    }

    private function validateAggregateRequest(MerchantCenterAggregateRequestDTO $request): void
    {
        if ($request->parent === '') {
            throw MerchantCenterInvalidRequestException::forField(
                'parent',
                'an account resource name is required',
            );
        }

        if (preg_match('~\Aaccounts/[^/]+\z~', $request->parent) !== 1) {
            throw MerchantCenterInvalidRequestException::forField('parent', 'the format accounts/{account} is required');
        }

        if ($request->pageSize !== null && $request->pageSize < 1) {
            throw MerchantCenterInvalidRequestException::forField(
                'pageSize',
                'must be positive when provided',
            );
        }

        // Google defines the page size as an int32, and lowers a value above 250 to 250.
        if ($request->pageSize !== null && $request->pageSize > 2_147_483_647) {
            throw MerchantCenterInvalidRequestException::forField('pageSize', 'must not be greater than 2147483647');
        }

        if ($request->pageToken === '') {
            throw MerchantCenterInvalidRequestException::forField(
                'pageToken',
                'must be non-empty when provided',
            );
        }

        if ($request->filter === '') {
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
