<?php

declare(strict_types=1);

namespace Maatify\Seo\JsonLd\Exception;

use Maatify\Exceptions\Contracts\ErrorCodeInterface;
use Maatify\Exceptions\Enum\ErrorCodeEnum;
use Maatify\Exceptions\Exception\System\SystemMaatifyException;
use Maatify\Seo\Common\Service\JsonDepth;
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

    public static function schemaContainsItself(): self
    {
        return new self('A JSON-LD schema cannot contain itself, or have more than ' . JsonDepth::MAX_LEVELS . ' levels. To point back to a node, use {"@id": "..."}.');
    }

    protected function defaultErrorCode(): ErrorCodeInterface
    {
        return ErrorCodeEnum::MAATIFY_ERROR;
    }
}
