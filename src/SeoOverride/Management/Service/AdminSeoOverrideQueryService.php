<?php

declare(strict_types=1);

namespace Maatify\Seo\SeoOverride\Management\Service;

use Maatify\Seo\SeoOverride\DTO\SeoOverrideDTO;
use Maatify\Seo\SeoOverride\Management\DTO\AdminSeoOverrideDTO;
use Maatify\Seo\SeoOverride\Service\SeoOverrideQueryService;

final readonly class AdminSeoOverrideQueryService
{
    public function __construct(private SeoOverrideQueryService $queryService)
    {
    }

    public function getById(int $id): AdminSeoOverrideDTO
    {
        return AdminSeoOverrideDTO::fromShared($this->queryService->getById($id));
    }

    public function getActiveForEntity(string $entityType, string $entityId, int $languageId): AdminSeoOverrideDTO
    {
        return AdminSeoOverrideDTO::fromShared($this->queryService->getActiveForEntity($entityType, $entityId, $languageId));
    }

    /** @return list<AdminSeoOverrideDTO> */
    public function listByEntity(string $entityType, string $entityId, ?int $languageId = null, bool $includeDeleted = false): array
    {
        return array_map(static fn (SeoOverrideDTO $dto): AdminSeoOverrideDTO => AdminSeoOverrideDTO::fromShared($dto), $this->queryService->listByEntity($entityType, $entityId, $languageId, $includeDeleted));
    }
}
