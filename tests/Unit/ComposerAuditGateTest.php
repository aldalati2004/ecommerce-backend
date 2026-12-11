<?php

namespace Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Process\Process;

class ComposerAuditGateTest extends TestCase
{
    #[DataProvider('auditReports')]
    public function test_audit_gate(array|string $report, array $lock, int $exitCode, string $message): void
    {
        $reportPath = tempnam(sys_get_temp_dir(), 'composer-report-');
        $lockPath = tempnam(sys_get_temp_dir(), 'composer-lock-');

        try {
            file_put_contents($reportPath, is_array($report) ? json_encode($report, JSON_THROW_ON_ERROR) : $report);
            file_put_contents($lockPath, json_encode($lock, JSON_THROW_ON_ERROR));

            $process = new Process([PHP_BINARY, dirname(__DIR__, 2).'/.github/scripts/check-composer-audit.php', $reportPath, $lockPath]);
            $this->assertSame($exitCode, $process->run(), $process->getErrorOutput());
            $this->assertStringContainsString($message, $process->getOutput().$process->getErrorOutput());
        } finally {
            unlink($reportPath);
            unlink($lockPath);
        }
    }

    public static function auditReports(): array
    {
        $clean = ['advisories' => [], 'abandoned' => []];
        $lock = ['packages' => [], 'packages-dev' => []];
        $doctrine = array_replace($lock, ['packages' => [['name' => 'doctrine/annotations', 'abandoned' => true]]]);
        $approved = array_replace($clean, ['abandoned' => ['doctrine/annotations' => null]]);
        $advisories = ['doctrine/annotations' => [['advisoryId' => 'test-advisory']]];

        return [
            'no findings' => [$clean, $lock, 0, ''],
            'approved abandonment only' => [$approved, $doctrine, 0, 'Temporary abandonment exception in use'],
            'an advisory on the approved package' => [
                array_replace($approved, ['advisories' => $advisories]), $doctrine, 1, 'vulnerability advisories',
            ],
            'an ignored advisory' => [
                array_replace($approved, ['ignored-advisories' => $advisories]), $doctrine, 1, 'vulnerability advisories',
            ],
            'another abandoned package' => [
                array_replace($approved, ['abandoned' => $approved['abandoned'] + ['example/extra' => 'example/replacement']]),
                $doctrine, 1, 'Unapproved abandoned packages: example/extra',
            ],
            'abandonment omitted from the report' => [
                $approved, array_replace($doctrine, ['packages-dev' => [['name' => 'example/extra', 'abandoned' => true]]]),
                1, 'Unapproved abandoned packages: example/extra',
            ],
            'unreachable advisory repository' => [
                array_replace($clean, ['unreachable-repositories' => ['example.test']]), $lock, 1, 'could not audit every configured repository',
            ],
            'incomplete audit report' => [['advisories' => []], $lock, 1, 'must include advisories and abandoned packages'],
            'invalid audit report' => ['invalid JSON', $lock, 1, 'Syntax error'],
        ];
    }
}
