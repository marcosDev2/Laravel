<?php

namespace App\Services\Reports;

use Spatie\Browsershot\Browsershot;

class PdfGenerator
{
    private const DEFAULT_TIMEOUT_SECONDS = 180;

    private const DEFAULT_PROCESS_TIMEOUT_GRACE_SECONDS = 30;

    public function generate(string $html): string
    {
        return $this->configuredBrowsershot($html)
            ->pdf();
    }

    protected function configuredBrowsershot(string $html): Browsershot
    {
        $navigationTimeout = $this->timeout();
        $protocolTimeout = $this->protocolTimeout($navigationTimeout);
        $processTimeout = $this->processTimeout($navigationTimeout, $protocolTimeout);

        return $this->browsershot($html)
            ->noSandbox()
            ->format('A4')
            ->margins(10, 10, 10, 10)
            ->timeout($processTimeout)
            ->setOption('timeout', $navigationTimeout * 1000)
            ->protocolTimeout($protocolTimeout);
    }

    protected function browsershot(string $html): Browsershot
    {
        $browsershot = Browsershot::html($html);
        $nodeEnvironment = $this->nodeEnvironment();

        if ($nodeEnvironment !== []) {
            $browsershot->setNodeEnv($nodeEnvironment);
        }

        $chromePath = $this->chromePath();

        if ($chromePath !== null) {
            $browsershot->setChromePath($chromePath);
        }

        return $browsershot;
    }

    protected function chromePath(): ?string
    {
        $chromePath = env('BROWSERSHOT_CHROME_PATH');

        return is_string($chromePath) && $chromePath !== '' ? $chromePath : null;
    }

    protected function nodeEnvironment(): array
    {
        $cacheDir = env('PUPPETEER_CACHE_DIR');

        if (! is_string($cacheDir) || $cacheDir === '') {
            return [];
        }

        return [
            'PUPPETEER_CACHE_DIR' => $cacheDir,
        ];
    }

    protected function timeout(): int
    {
        return $this->resolveTimeoutFromEnv('BROWSERSHOT_TIMEOUT', self::DEFAULT_TIMEOUT_SECONDS);
    }

    protected function protocolTimeout(?int $navigationTimeout = null): int
    {
        return $this->resolveTimeoutFromEnv('BROWSERSHOT_PROTOCOL_TIMEOUT', $navigationTimeout ?? $this->timeout());
    }

    protected function processTimeout(?int $navigationTimeout = null, ?int $protocolTimeout = null): int
    {
        $baseTimeout = max(
            $navigationTimeout ?? $this->timeout(),
            $protocolTimeout ?? $this->protocolTimeout($navigationTimeout),
        );

        return $this->resolveTimeoutFromEnv(
            'BROWSERSHOT_PROCESS_TIMEOUT',
            $baseTimeout + self::DEFAULT_PROCESS_TIMEOUT_GRACE_SECONDS,
        );
    }

    protected function resolveTimeoutFromEnv(string $key, int $default): int
    {
        $timeout = env($key, $default);

        if (is_numeric($timeout) && (int) $timeout > 0) {
            return (int) $timeout;
        }

        return $default;
    }
}
