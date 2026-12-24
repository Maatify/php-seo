<?php

declare(strict_types=1);

namespace Maatify\Seo\SearchConsole\Exception;

use Maatify\Exceptions\Exception\MaatifyException;
use Maatify\Seo\Exception\SeoExceptionInterface;

abstract class SearchConsoleException extends MaatifyException implements SeoExceptionInterface
{
}
