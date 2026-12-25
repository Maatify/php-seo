<?php

declare(strict_types=1);

namespace Maatify\Seo\MerchantCenter\Exception;

use Maatify\Exceptions\Contracts\ErrorCategoryInterface;
use Maatify\Exceptions\Contracts\ErrorCodeInterface;
use Maatify\Exceptions\Enum\ErrorCategoryEnum;
use Maatify\Exceptions\Enum\ErrorCodeEnum;
use Maatify\Seo\Common\Service\GoogleApiErrorMeta;

final class MerchantCenterTransportException extends MerchantCenterException
{
    /** @param array<string, mixed> $meta */
    public function __construct(
        string $message,
        public readonly ?int $httpStatus = null,
        ?\Throwable $previous = null,
        array $meta = [],
    ) {
        parent::__construct($message, 0, $previous, meta: $meta);
    }

    /** @param array<string, mixed> $decodedBody the failed response, used for the error status and reason in getMeta() */
    public static function forHttpStatus(int $httpStatus, array $decodedBody = []): self
    {
        return new self(
            "Merchant Center provider request failed with HTTP status [{$httpStatus}].",
            $httpStatus,
            meta: GoogleApiErrorMeta::fromResponse($httpStatus, $decodedBody),
        );
    }

    protected function defaultErrorCode(): ErrorCodeInterface
    {
        return ErrorCodeEnum::MAATIFY_ERROR;
    }

    protected function defaultCategory(): ErrorCategoryInterface
    {
        return ErrorCategoryEnum::SYSTEM;
    }

    protected function defaultHttpStatus(): int
    {
        return 500;
    }

    /** The provider rejects 429 and 503 requests temporarily. The Host decides whether and when to retry. */
    protected function defaultIsRetryable(): bool
    {
        return $this->httpStatus === 429 || $this->httpStatus === 503;
    }
}
