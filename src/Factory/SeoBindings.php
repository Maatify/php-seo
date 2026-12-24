<?php

declare(strict_types=1);

namespace Maatify\Seo\Factory;

use Maatify\Seo\Contract\HostUrlGeneratorInterface;
use Maatify\Seo\Exception\SeoConflictException;
use Maatify\Seo\JsonLd\Service\SchemaGeneratorService;
use Maatify\Seo\Metadata\Service\MetaGeneratorService;
use Maatify\Seo\Page\Service\SeoPageRenderService;
use Maatify\Seo\Redirect\Management\Service\AdminRedirectCommandService;
use Maatify\Seo\Redirect\Management\Service\AdminRedirectQueryService;
use Maatify\Seo\Redirect\Repository\Pdo\PdoRedirectRepository;
use Maatify\Seo\Redirect\Repository\RedirectRepositoryInterface;
use Maatify\Seo\Redirect\Service\RedirectCommandService;
use Maatify\Seo\Redirect\Service\RedirectManagerService;
use Maatify\Seo\Redirect\Service\RedirectQueryService;
use Maatify\Seo\SeoOverride\Management\Service\AdminSeoOverrideCommandService;
use Maatify\Seo\SeoOverride\Management\Service\AdminSeoOverrideQueryService;
use Maatify\Seo\SeoOverride\Repository\Pdo\PdoSeoOverrideRepository;
use Maatify\Seo\SeoOverride\Repository\SeoOverrideRepositoryInterface;
use Maatify\Seo\SeoOverride\Service\SeoOverrideCommandService;
use Maatify\Seo\SeoOverride\Service\SeoOverrideQueryService;
use Maatify\Seo\Sitemap\Service\SitemapGeneratorService;
use PDO;

/**
 * Framework-neutral SEO dependency definitions.
 *
 * Each factory receives an array-like service map represented as
 * array<class-string, object>. Hosts may adapt these definitions to any
 * container by resolving dependencies with the same class/interface-string keys.
 *
 * Required host-provided entry:
 * - PDO::class => PDO
 *
 * Optional host-provided entry:
 * - HostUrlGeneratorInterface::class => HostUrlGeneratorInterface
 *
 * @phpstan-type ServiceMap array<class-string, object>
 * @phpstan-type BindingFactory callable(ServiceMap): object
 * @phpstan-type BindingMap array<class-string, BindingFactory>
 */
final class SeoBindings
{
    /** @return BindingMap */
    public static function shared(): array
    {
        return [
            PdoSeoOverrideRepository::class => static fn (array $services): PdoSeoOverrideRepository => new PdoSeoOverrideRepository(self::get($services, PDO::class)),
            SeoOverrideRepositoryInterface::class => static fn (array $services): SeoOverrideRepositoryInterface => self::get($services, PdoSeoOverrideRepository::class),
            SeoOverrideCommandService::class => static fn (array $services): SeoOverrideCommandService => new SeoOverrideCommandService(self::get($services, SeoOverrideRepositoryInterface::class)),
            SeoOverrideQueryService::class => static fn (array $services): SeoOverrideQueryService => new SeoOverrideQueryService(self::get($services, SeoOverrideRepositoryInterface::class)),

            PdoRedirectRepository::class => static fn (array $services): PdoRedirectRepository => new PdoRedirectRepository(self::get($services, PDO::class)),
            RedirectRepositoryInterface::class => static fn (array $services): RedirectRepositoryInterface => self::get($services, PdoRedirectRepository::class),
            RedirectCommandService::class => static fn (array $services): RedirectCommandService => new RedirectCommandService(self::get($services, RedirectRepositoryInterface::class)),
            RedirectQueryService::class => static fn (array $services): RedirectQueryService => new RedirectQueryService(self::get($services, RedirectRepositoryInterface::class)),

            MetaGeneratorService::class => static fn (array $services): MetaGeneratorService => new MetaGeneratorService(
                self::get($services, SeoOverrideQueryService::class),
                self::getOptional($services, HostUrlGeneratorInterface::class),
            ),
            SchemaGeneratorService::class => static fn (): SchemaGeneratorService => new SchemaGeneratorService(),
            RedirectManagerService::class => static fn (array $services): RedirectManagerService => new RedirectManagerService(
                self::get($services, RedirectQueryService::class),
                self::getOptional($services, RedirectCommandService::class),
                self::getOptional($services, HostUrlGeneratorInterface::class),
            ),
            SitemapGeneratorService::class => static fn (): SitemapGeneratorService => new SitemapGeneratorService(),
        ];
    }

    /** @return BindingMap */
    public static function admin(): array
    {
        return [
            AdminSeoOverrideCommandService::class => static fn (array $services): AdminSeoOverrideCommandService => new AdminSeoOverrideCommandService(self::get($services, SeoOverrideCommandService::class)),
            AdminSeoOverrideQueryService::class => static fn (array $services): AdminSeoOverrideQueryService => new AdminSeoOverrideQueryService(self::get($services, SeoOverrideQueryService::class)),
            AdminRedirectCommandService::class => static fn (array $services): AdminRedirectCommandService => new AdminRedirectCommandService(self::get($services, RedirectCommandService::class)),
            AdminRedirectQueryService::class => static fn (array $services): AdminRedirectQueryService => new AdminRedirectQueryService(self::get($services, RedirectQueryService::class)),
        ];
    }

    /** @return BindingMap */
    public static function web(): array
    {
        return [
            SeoPageRenderService::class => static fn (array $services): SeoPageRenderService => new SeoPageRenderService(
                self::get($services, MetaGeneratorService::class),
                self::get($services, SchemaGeneratorService::class),
                self::getOptional($services, RedirectManagerService::class),
                self::getOptional($services, SitemapGeneratorService::class),
            ),
        ];
    }

    /** @return BindingMap */
    public static function all(): array
    {
        return self::shared() + self::admin() + self::web();
    }

    /**
     * @template T of object
     * @param array<mixed> $services
     * @param class-string<T> $id
     * @return T
     */
    private static function get(array $services, string $id): object
    {
        if (! isset($services[$id])) {
            throw SeoConflictException::dueToReason('Missing SEO binding dependency [' . $id . '].');
        }

        $service = $services[$id];
        if (! $service instanceof $id) {
            throw SeoConflictException::dueToReason('SEO binding dependency [' . $id . '] has an invalid instance type.');
        }

        return $service;
    }

    /**
     * @template T of object
     * @param array<mixed> $services
     * @param class-string<T> $id
     * @return T|null
     */
    private static function getOptional(array $services, string $id): ?object
    {
        if (! isset($services[$id])) {
            return null;
        }

        return self::get($services, $id);
    }
}
