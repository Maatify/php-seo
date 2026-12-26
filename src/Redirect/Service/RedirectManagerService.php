<?php

declare(strict_types=1);

namespace Maatify\Seo\Redirect\Service;

use Maatify\Seo\Contract\HostUrlGeneratorInterface;
use Maatify\Seo\Exception\SeoConfigurationException;
use Maatify\Seo\Exception\SeoInvalidArgumentException;
use Maatify\Seo\Exception\SeoNotFoundException;
use Maatify\Seo\Redirect\Command\CreateRedirectCommand;
use Maatify\Seo\Redirect\Command\ResolveRedirectCommand;
use Maatify\Seo\Redirect\DTO\RedirectDecisionDTO;
use Maatify\Seo\Redirect\DTO\RedirectDTO;

final readonly class RedirectManagerService
{
    public function __construct(
        private RedirectQueryService $redirectQueryService,
        private ?RedirectCommandService $redirectCommandService = null,
        private ?HostUrlGeneratorInterface $urlGenerator = null,
    ) {}

    public function resolve(ResolveRedirectCommand $command): RedirectDecisionDTO
    {
        try {
            $redirect = $this->redirectQueryService->getActiveByRequestedSlug(
                $command->entityType,
                $command->languageId,
                $this->normalizeRequestedSlug($command),
            );
        } catch (SeoNotFoundException) {
            return RedirectDecisionDTO::noRedirect();
        }

        if ($redirect->httpStatus === 410) {
            return RedirectDecisionDTO::gone($redirect);
        }

        $targetUrl = $this->generateTargetUrl($redirect);

        return in_array($redirect->httpStatus, [302, 307], true)
            ? RedirectDecisionDTO::temporary($redirect, $targetUrl)
            : RedirectDecisionDTO::permanent($redirect, $targetUrl);
    }

    public function recordPermanentRedirect(
        string $entityType,
        int $languageId,
        string $requestedSlug,
        string $targetEntityType,
        string $targetEntityId,
    ): int {
        if ($this->redirectCommandService === null) {
            throw SeoConfigurationException::missingDependency(RedirectCommandService::class);
        }

        return $this->redirectCommandService->create(new CreateRedirectCommand(
            $entityType,
            $languageId,
            $requestedSlug,
            $targetEntityType,
            $targetEntityId,
            301,
        ));
    }

    /** @param int $httpStatus 302, or 307 when the client must repeat the request with the same method. */
    public function recordTemporaryRedirect(
        string $entityType,
        int $languageId,
        string $requestedSlug,
        string $targetEntityType,
        string $targetEntityId,
        int $httpStatus = 302,
    ): int {
        if (!in_array($httpStatus, [302, 307], true)) {
            throw SeoInvalidArgumentException::invalidHttpStatus($httpStatus);
        }
        if ($this->redirectCommandService === null) {
            throw SeoConfigurationException::missingDependency(RedirectCommandService::class);
        }

        return $this->redirectCommandService->create(new CreateRedirectCommand(
            $entityType,
            $languageId,
            $requestedSlug,
            $targetEntityType,
            $targetEntityId,
            $httpStatus,
        ));
    }

    public function recordGoneRedirect(string $entityType, int $languageId, string $requestedSlug): int
    {
        if ($this->redirectCommandService === null) {
            throw SeoConfigurationException::missingDependency(RedirectCommandService::class);
        }

        return $this->redirectCommandService->create(new CreateRedirectCommand(
            $entityType,
            $languageId,
            $requestedSlug,
            null,
            null,
            410,
        ));
    }

    private function normalizeRequestedSlug(ResolveRedirectCommand $command): string
    {
        $requestedPath = $this->normalizeNullableString($command->requestedPath);
        if ($requestedPath !== null) {
            return $requestedPath;
        }

        return trim($command->requestedSlug);
    }

    private function generateTargetUrl(RedirectDTO $redirect): ?string
    {
        if ($this->urlGenerator === null || $redirect->targetEntityType === null || $redirect->targetEntityId === null) {
            return null;
        }

        return $this->urlGenerator->generateEntityUrl(
            $redirect->targetEntityType,
            $redirect->targetEntityId,
            $redirect->languageId,
            null,
        );
    }

    private function normalizeNullableString(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $trimmed = trim($value);
        return $trimmed === '' ? null : $trimmed;
    }
}
