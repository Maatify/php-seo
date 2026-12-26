<?php

declare(strict_types=1);

namespace Maatify\Seo\Redirect\Management\Service;

use Maatify\Seo\Redirect\Command\CreateRedirectCommand;
use Maatify\Seo\Redirect\Command\UpdateRedirectCommand;
use Maatify\Seo\Redirect\Management\Command\CreateAdminRedirectCommand;
use Maatify\Seo\Redirect\Management\Command\UpdateAdminRedirectCommand;
use Maatify\Seo\Redirect\Service\RedirectCommandService;

final readonly class AdminRedirectCommandService
{
    public function __construct(private RedirectCommandService $commandService) {}
    /** Creates a redirect to a target. It keeps the status of the command, but a command with 410 gives a 301 redirect. */
    public function createManualRedirect(CreateAdminRedirectCommand $command): int
    {
        $httpStatus = $command->httpStatus === 410 ? 301 : $command->httpStatus;

        return $this->commandService->create(new CreateRedirectCommand($command->entityType, $command->languageId, $command->requestedSlug, $command->targetEntityType, $command->targetEntityId, $httpStatus));
    }
    public function createGoneRedirect(CreateAdminRedirectCommand $command): int
    {
        return $this->commandService->create(new CreateRedirectCommand($command->entityType, $command->languageId, $command->requestedSlug, null, null, 410));
    }
    public function create(CreateAdminRedirectCommand $command): int
    {
        return $this->commandService->create(new CreateRedirectCommand($command->entityType, $command->languageId, $command->requestedSlug, $command->targetEntityType, $command->targetEntityId, $command->httpStatus));
    }
    public function update(UpdateAdminRedirectCommand $command): void
    {
        $this->commandService->update(new UpdateRedirectCommand($command->id, $command->targetEntityType, $command->targetEntityId, $command->httpStatus));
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
