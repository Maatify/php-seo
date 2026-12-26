<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use Maatify\Seo\Exception\SeoInvalidArgumentException;
use Maatify\Seo\Redirect\Command\CreateRedirectCommand;
use Maatify\Seo\Redirect\Command\ResolveRedirectCommand;
use Maatify\Seo\Redirect\Command\UpdateRedirectCommand;
use Maatify\Seo\Redirect\DTO\RedirectDTO;
use Maatify\Seo\Redirect\Management\Command\CreateAdminRedirectCommand;
use Maatify\Seo\Redirect\Management\Command\UpdateAdminRedirectCommand;
use Maatify\Seo\Redirect\Management\Service\AdminRedirectCommandService;
use Maatify\Seo\Redirect\Repository\RedirectRepositoryInterface;
use Maatify\Seo\Redirect\Service\RedirectCommandService;
use Maatify\Seo\Redirect\Service\RedirectManagerService;
use Maatify\Seo\Redirect\Service\RedirectQueryService;

function temporaryRedirectAssertSame(string $label, mixed $expected, mixed $actual): void
{
    if ($expected !== $actual) {
        throw new RuntimeException("Assertion failed: {$label}\nExpected:\n" . var_export($expected, true) . "\nActual:\n" . var_export($actual, true));
    }
}

/** @param callable(): mixed $call */
function temporaryRedirectAssertRejected(string $label, callable $call): void
{
    try {
        $call();
    } catch (SeoInvalidArgumentException) {
        return;
    }

    throw new RuntimeException("Assertion failed: {$label} must throw SeoInvalidArgumentException");
}

$commands = [
    'create' => static fn(int $status, ?string $target) => new CreateRedirectCommand('page', 1, '/old', $target, $target, $status),
    'update' => static fn(int $status, ?string $target) => new UpdateRedirectCommand(1, $target, $target, $status),
    'Admin create' => static fn(int $status, ?string $target) => new CreateAdminRedirectCommand('page', 1, '/old', $target, $target, $status),
    'Admin update' => static fn(int $status, ?string $target) => new UpdateAdminRedirectCommand(1, $target, $target, $status),
];
foreach ($commands as $name => $command) {
    foreach ([301, 302, 307] as $status) {
        temporaryRedirectAssertSame("{$name} accepts {$status}", $status, $command($status, 'new')->httpStatus);
        temporaryRedirectAssertRejected("{$name} {$status} without a target", static fn() => $command($status, null));
        temporaryRedirectAssertRejected("{$name} {$status} with a blank target", static fn() => $command($status, ' '));
    }
    temporaryRedirectAssertSame("{$name} accepts 410 without a target", 410, $command(410, null)->httpStatus);
    foreach ([200, 300, 303, 304, 308, 404] as $status) {
        temporaryRedirectAssertRejected("{$name} {$status}", static fn() => $command($status, 'new'));
    }
}

$repository = new class implements RedirectRepositoryInterface {
    public ?RedirectDTO $row = null;

    public function create(CreateRedirectCommand $command): int
    {
        $this->row = new RedirectDTO(1, $command->entityType, $command->languageId, $command->requestedSlug, $command->targetEntityType, $command->targetEntityId, $command->httpStatus, '2026-01-01', null);

        return 1;
    }
    public function update(UpdateRedirectCommand $command): bool
    {
        return false;
    }
    public function findById(int $id): ?RedirectDTO
    {
        return $this->row;
    }
    public function findActiveByRequestedSlug(string $entityType, int $languageId, string $requestedSlug): ?RedirectDTO
    {
        return $this->row;
    }
    public function findByEntity(string $entityType, ?int $languageId = null, bool $includeDeleted = false): array
    {
        return [];
    }
    public function softDelete(int $id): bool
    {
        return false;
    }
    public function hardDelete(int $id): bool
    {
        return false;
    }
};
$admin = new AdminRedirectCommandService(new RedirectCommandService($repository));
foreach ([301 => 301, 302 => 302, 307 => 307, 410 => 301] as $status => $stored) {
    $admin->createManualRedirect(new CreateAdminRedirectCommand('page', 1, '/old', 'page', '2', $status));
    temporaryRedirectAssertSame("createManualRedirect() with {$status}", $stored, $repository->row?->httpStatus);
}

$manager = new RedirectManagerService(new RedirectQueryService($repository), new RedirectCommandService($repository));
$records = [
    301 => static fn() => $manager->recordPermanentRedirect('page', 1, '/old', 'page', '2'),
    302 => static fn() => $manager->recordTemporaryRedirect('page', 1, '/old', 'page', '2'),
    307 => static fn() => $manager->recordTemporaryRedirect('page', 1, '/old', 'page', '2', 307),
];
foreach ($records as $status => $record) {
    $record();
    $decision = $manager->resolve(new ResolveRedirectCommand('page', 1, '/old', '/old'));
    temporaryRedirectAssertSame(
        "a stored {$status} gives the decision {$status}",
        [true, $status, 'page', '2'],
        [$decision->shouldRedirect, $decision->httpStatus, $decision->targetEntityType, $decision->targetEntityId],
    );
}
foreach ([301, 303, 308, 410] as $status) {
    temporaryRedirectAssertRejected("recordTemporaryRedirect() with {$status}", static fn() => $manager->recordTemporaryRedirect('page', 1, '/old', 'page', '2', $status));
}

echo "Temporary redirect tests passed.\n";
