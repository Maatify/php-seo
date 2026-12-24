<?php

declare(strict_types=1);

namespace Maatify\Seo\SearchConsole\Contract;

use Maatify\Seo\SearchConsole\DTO\SearchConsoleInspectionRequestDTO;
use Maatify\Seo\SearchConsole\DTO\SearchConsoleTransportResponseDTO;

interface SearchConsoleTransportInterface
{
    public function inspect(SearchConsoleInspectionRequestDTO $request): SearchConsoleTransportResponseDTO;
}
