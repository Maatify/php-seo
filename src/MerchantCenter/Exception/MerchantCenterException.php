<?php

declare(strict_types=1);

namespace Maatify\Seo\MerchantCenter\Exception;

use Maatify\Exceptions\Exception\MaatifyException;
use Maatify\Seo\Exception\SeoExceptionInterface;

abstract class MerchantCenterException extends MaatifyException implements SeoExceptionInterface
{
}
