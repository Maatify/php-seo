<?php

declare(strict_types=1);

namespace Maatify\Seo\Common\Service;

use Maatify\Seo\Exception\SeoConfigurationException;
use PDO;

/** @internal */
final class PdoErrorMode
{
    /**
     * In the other modes a failed statement only returns false, so a repository would report success or an empty result.
     */
    public static function requireExceptions(PDO $pdo): void
    {
        if ($pdo->getAttribute(PDO::ATTR_ERRMODE) !== PDO::ERRMODE_EXCEPTION) {
            throw SeoConfigurationException::pdoExceptionsRequired();
        }
    }
}
