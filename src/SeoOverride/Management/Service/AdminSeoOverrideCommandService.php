<?php

declare(strict_types=1);

namespace Maatify\Seo\SeoOverride\Management\Service;

use Maatify\Seo\SeoOverride\Command\CreateSeoOverrideCommand;
use Maatify\Seo\SeoOverride\Command\UpdateSeoOverrideCommand;
use Maatify\Seo\SeoOverride\Management\Command\CreateSeoOverrideCommand as AdminCreateSeoOverrideCommand;
use Maatify\Seo\SeoOverride\Management\Command\UpdateSeoOverrideCommand as AdminUpdateSeoOverrideCommand;
use Maatify\Seo\SeoOverride\Service\SeoOverrideCommandService;

final readonly class AdminSeoOverrideCommandService
{
    public function __construct(private SeoOverrideCommandService $commandService)
    {
    }

    public function create(AdminCreateSeoOverrideCommand $command): int
    {
        return $this->commandService->create(new CreateSeoOverrideCommand($command->entityType, $command->entityId, $command->languageId, $command->metaTitle, $command->metaDescription));
    }

    public function update(AdminUpdateSeoOverrideCommand $command): void
    {
        $this->commandService->update(new UpdateSeoOverrideCommand($command->id, $command->metaTitle, $command->metaDescription));
    }

    public function softDelete(int $id): void
    {
        $this->commandService->softDelete($id);
    }

    public function hardDelete(int $id): void
    {
        $this->commandService->hardDelete($id);
    }
}
