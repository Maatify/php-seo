<?php

declare(strict_types=1);

namespace Maatify\Seo\Redirect\Repository;

use Maatify\Seo\Redirect\Command\CreateRedirectCommand;
use Maatify\Seo\Redirect\Command\UpdateRedirectCommand;
use Maatify\Seo\Redirect\DTO\RedirectDTO;

interface RedirectRepositoryInterface
{
    public function create(CreateRedirectCommand $command): int;

    /**
     * Returns true when an active row matched, even if its values were already the same,
     * and false only when no active row has the given ID.
     */
    public function update(UpdateRedirectCommand $command): bool;
    public function findById(int $id): ?RedirectDTO;
    public function findActiveByRequestedSlug(string $entityType, int $languageId, string $requestedSlug): ?RedirectDTO;
    /** @return list<RedirectDTO> */
    public function findByEntity(string $entityType, ?int $languageId = null, bool $includeDeleted = false): array;
    public function softDelete(int $id): bool;
    public function hardDelete(int $id): bool;
}
