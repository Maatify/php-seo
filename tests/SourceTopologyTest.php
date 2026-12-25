<?php

declare(strict_types=1);

// Locks src/ to the source topology declared in SEO_PACKAGE_REFERENCE.md.

function topologyAssertSame(string $label, mixed $expected, mixed $actual): void
{
    if ($expected !== $actual) {
        throw new RuntimeException(sprintf('Assertion failed: %s. Expected %s, got %s.', $label, var_export($expected, true), var_export($actual, true)));
    }
}

$root = dirname(__DIR__);
$reference = (string) file_get_contents($root . '/SEO_PACKAGE_REFERENCE.md');
if (preg_match('/^Source Topology: Multi Capability\n\nCapabilities:\n((?:- \w+\n)+)/m', $reference, $declaration) !== 1) {
    throw new RuntimeException('Package Reference must declare the source topology.');
}
$capabilities = explode("\n- ", substr(trim($declaration[1]), 2));

$declaredUses = [];
foreach ($capabilities as $capability) {
    if (preg_match('/^\| ' . $capability . ' \| [^|]+ \| ([^|]+) \|$/m', $reference, $row) !== 1) {
        throw new RuntimeException('Package Reference must describe capability ' . $capability . '.');
    }
    $uses = trim($row[1]) === '—' ? [] : explode(', ', trim($row[1]));
    sort($uses);
    $declaredUses[$capability] = $uses;
}

$packageWide = ['Common', 'Contract', 'Exception', 'Factory'];
$directories = array_map(basename(...), glob($root . '/src/*', GLOB_ONLYDIR) ?: []);
$expectedDirectories = [...$capabilities, ...$packageWide];
sort($directories);
sort($expectedDirectories);
topologyAssertSame('src/ holds only the declared capabilities and package-wide responsibilities', $expectedDirectories, $directories);
topologyAssertSame('no PHP file sits directly under src/', [], glob($root . '/src/*.php'));

// Canonical responsibility vocabulary; Management/ groups responsibilities of its owning capability.
$responsibilities = [
    'Adapter', 'Builder', 'Command', 'Config', 'Contract', 'Criteria', 'DTO', 'Enum', 'Exception', 'Facade',
    'Factory', 'Mapper', 'Repository', 'Service', 'ValueObject',
];
foreach ([...$capabilities, 'Common'] as $capability) {
    foreach ([$capability, $capability . '/Management'] as $owner) {
        topologyAssertSame('no PHP file sits directly under ' . $owner, [], glob($root . '/src/' . $owner . '/*.php'));
        $allowed = $owner === $capability ? [...$responsibilities, 'Management'] : $responsibilities;
        $children = array_map(basename(...), glob($root . '/src/' . $owner . '/*', GLOB_ONLYDIR) ?: []);
        topologyAssertSame('only canonical responsibilities under ' . $owner, [], array_values(array_diff($children, $allowed)));
    }
}

$remaining = $declaredUses;
while ($remaining !== []) {
    $independent = array_filter($remaining, static fn(array $uses): bool => array_intersect($uses, array_keys($remaining)) === []);
    if ($independent === []) {
        throw new RuntimeException('Declared dependencies contain a cycle among: ' . implode(', ', array_keys($remaining)) . '.');
    }
    $remaining = array_diff_key($remaining, $independent);
}

$actualUses = array_fill_keys($capabilities, []);
$files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root . '/src', FilesystemIterator::SKIP_DOTS));
foreach ($files as $file) {
    if (!$file instanceof SplFileInfo || $file->getExtension() !== 'php') {
        continue;
    }
    $relative = substr($file->getPathname(), strlen($root . '/src/'));
    $source = (string) file_get_contents($file->getPathname());
    topologyAssertSame(
        'namespace matches path: ' . $relative,
        1,
        preg_match('/^namespace ' . preg_quote('Maatify\\Seo\\' . str_replace('/', '\\', dirname($relative)), '/') . ';$/m', $source),
    );
    topologyAssertSame('no grouped package import, which would hide a dependency: ' . $relative, 0, preg_match('/^use\s+Maatify\\\\Seo\\\\\s*\{/m', $source));
    $capability = explode('/', $relative)[0];
    preg_match_all('/Maatify\\\\Seo\\\\(\w+)/', $source, $matches);
    if (in_array($capability, ['Common', 'Contract', 'Exception'], true)) {
        topologyAssertSame('package-wide type depends on no capability: ' . $relative, [], array_values(array_intersect($matches[1], $capabilities)));
    }
    if (!isset($actualUses[$capability])) {
        continue;
    }
    foreach ($matches[1] as $used) {
        if ($used !== $capability && !in_array($used, ['Common', 'Contract', 'Exception'], true)) {
            $actualUses[$capability][$used] = $used;
        }
    }
}
foreach ($actualUses as $capability => $uses) {
    $uses = array_values($uses);
    sort($uses);
    topologyAssertSame('declared dependencies of ' . $capability, $declaredUses[$capability], $uses);
}

echo "Source topology tests passed.\n";
