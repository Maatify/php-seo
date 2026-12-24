<?php

declare(strict_types=1);

namespace Maatify\Seo\Contract;

interface HostSearchContextInterface
{
    public function getInternalSearchUrlTemplate(): ?string;
}
