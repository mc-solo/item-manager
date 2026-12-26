<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

class SecretScannerTest extends TestCase
{
    public function test_scanner_accepts_placeholders_and_test_fixture_passwords(): void
    {
        $file = $this->temporaryFile(implode("\n", [
            'APP_KEY=',
            'DB_PASSWORD=',
            'MAIL_PASSWORD=null',
            "'password' => 'password',",
            "'token' => '{{token}}',",
        ]));

        [$exitCode, $output] = $this->runScanner($file);

        $this->assertSame(0, $exitCode, $output);
        $this->assertStringContainsString('Secret scan passed', $output);
    }

    public function test_scanner_rejects_a_laravel_style_app_key_without_printing_it(): void
    {
        $fakeValue = 'base64:'.str_repeat('A', 43).'=';
        $file = $this->temporaryFile('APP_KEY='.$fakeValue."\n");

        [$exitCode, $output] = $this->runScanner($file);

        $this->assertSame(1, $exitCode, $output);
        $this->assertStringContainsString('rule=laravel-app-key', $output);
        $this->assertStringNotContainsString($fakeValue, $output);
    }

    public function test_scanner_rejects_a_tracked_env_file(): void
    {
        $directory = sys_get_temp_dir().'/item-manager-secret-scan-'.uniqid('', true);
        mkdir($directory);
        $file = $directory.'/.env.production';
        file_put_contents($file, "APP_ENV=production\n");

        try {
            [$exitCode, $output] = $this->runScanner($file);

            $this->assertSame(1, $exitCode, $output);
            $this->assertStringContainsString('rule=tracked-env-file', $output);
        } finally {
            if (file_exists($file)) {
                unlink($file);
            }
            if (is_dir($directory)) {
                rmdir($directory);
            }
        }
    }

    private function temporaryFile(string $contents): string
    {
        $file = tempnam(sys_get_temp_dir(), 'item-manager-secret-scan-');
        file_put_contents($file, $contents);

        return $file;
    }

    /**
     * @return array{int, string}
     */
    private function runScanner(string $file): array
    {
        $script = dirname(__DIR__, 2).'/scripts/check-secrets.php';
        $command = escapeshellarg(PHP_BINARY).' '.escapeshellarg($script).' '.escapeshellarg($file).' 2>&1';
        $output = [];
        $exitCode = 0;
        exec($command, $output, $exitCode);
        if (file_exists($file)) {
            unlink($file);
        }

        return [$exitCode, implode("\n", $output)];
    }
}
