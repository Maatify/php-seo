<?php

declare(strict_types=1);

namespace Maatify\Seo\JsonLd\Exception;

use Maatify\Exceptions\Contracts\ErrorCodeInterface;
use Maatify\Exceptions\Enum\ErrorCodeEnum;
use Maatify\Exceptions\Exception\System\SystemMaatifyException;
use Maatify\Seo\Exception\SeoExceptionInterface;

final class JsonLdBuildException extends SystemMaatifyException implements SeoExceptionInterface
{
    public static function encodingFailed(\JsonException $exception): self
    {
        return new self(
            'JSON-LD schema encoding failed: ' . $exception->getMessage(),
            $exception->getCode(),
            $exception,
        );
    }

    protected function defaultErrorCode(): ErrorCodeInterface
    {
        return ErrorCodeEnum::MAATIFY_ERROR;
    }
}
