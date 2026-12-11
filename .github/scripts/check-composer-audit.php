<?php

declare(strict_types=1);

function readAuditInput(string $path): array
{
    if (! is_file($path) || ! is_readable($path)) {
        throw new RuntimeException("Cannot read {$path}.");
    }

    $payload = json_decode(file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);
    if (! is_array($payload)) {
        throw new RuntimeException("Expected a JSON object in {$path}.");
    }

    return $payload;
}

try {
    if ($argc !== 3) {
        throw new RuntimeException('Expected paths to the Composer audit report and composer.lock.');
    }

    $report = readAuditInput($argv[1]);
    $lock = readAuditInput($argv[2]);
    if (! is_array($report['advisories'] ?? null) || ! is_array($report['abandoned'] ?? null)) {
        throw new RuntimeException('The Composer audit report must include advisories and abandoned packages.');
    }

    if ($report['advisories'] !== [] || ($report['ignored-advisories'] ?? []) !== []) {
        throw new RuntimeException('Composer reported vulnerability advisories, including any ignored by Composer configuration.');
    }
    if (($report['unreachable-repositories'] ?? []) !== []) {
        throw new RuntimeException('Composer could not audit every configured repository.');
    }

    // Check the lock too because Composer can omit abandoned packages from the report when configured to ignore them.
    $abandoned = array_keys($report['abandoned']);
    foreach (['packages', 'packages-dev'] as $section) {
        if (! is_array($lock[$section] ?? null)) {
            throw new RuntimeException("The Composer lock file is missing {$section}.");
        }
        foreach ($lock[$section] as $package) {
            if (! empty($package['abandoned'])) {
                $abandoned[] = $package['name'];
            }
        }
    }

    // Owner, review date and removal plan are in docs/security/dependency-audit.md.
    $exception = 'doctrine/annotations';
    $unapproved = array_unique(array_diff($abandoned, [$exception]));
    if ($unapproved !== []) {
        throw new RuntimeException('Unapproved abandoned packages: '.implode(', ', $unapproved));
    }
    if (in_array($exception, $abandoned, true)) {
        echo "Temporary abandonment exception in use: {$exception}\n";
    }
} catch (JsonException|RuntimeException $exception) {
    fwrite(STDERR, 'Composer audit gate: '.$exception->getMessage().PHP_EOL);
    exit(1);
}
