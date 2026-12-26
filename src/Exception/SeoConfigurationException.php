<?php

declare(strict_types=1);

namespace Maatify\Seo\Exception;

use Maatify\Exceptions\Contracts\ErrorCodeInterface;
use Maatify\Exceptions\Enum\ErrorCodeEnum;
use Maatify\Exceptions\Exception\System\SystemMaatifyException;

/** The Host wired the package incorrectly. The message names classes, so it is not safe to show to users. */
final class SeoConfigurationException extends SystemMaatifyException implements SeoExceptionInterface
{
    public static function missingDependency(string $id): self
    {
        return new self("Missing SEO binding dependency [{$id}].", SeoErrorCode::INVALID_CONFIGURATION);
    }

    public static function invalidDependency(string $id): self
    {
        return new self("SEO binding dependency [{$id}] has an invalid instance type.", SeoErrorCode::INVALID_CONFIGURATION);
    }

    public static function pdoExceptionsRequired(): self
    {
        return new self('The PDO connection must use PDO::ERRMODE_EXCEPTION.', SeoErrorCode::INVALID_CONFIGURATION);
    }

    protected function defaultErrorCode(): ErrorCodeInterface
    {
        return ErrorCodeEnum::MAATIFY_ERROR;
    }
}
