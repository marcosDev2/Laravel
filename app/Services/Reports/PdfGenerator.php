<?php

namespace App\Services\Reports;

use Spatie\Browsershot\Browsershot;

class PdfGenerator
{
    private const DEFAULT_TIMEOUT_SECONDS = 120;

    public function generate(string $html): string
    {
        return $this->browsershot($html)
            ->noSandbox()
            ->format('A4')
            ->margins(10, 10, 10, 10)
            ->timeout($this->timeout())
            ->pdf();
    }

    protected function browsershot(string $html): Browsershot
    {
        $browsershot = Browsershot::html($html);

        $chromePath = $this->chromePath();

        if ($chromePath !== null) {
            $browsershot->setChromePath($chromePath);
        }

        return $browsershot;
    }

    protected function chromePath(): ?string
    {
        $chromePath = env(
            'BROWSERSHOT_CHROME_PATH',
            storage_path('app/puppeteer/chrome/linux-146.0.7680.153/chrome-linux64/chrome')
        );

        return is_string($chromePath) && $chromePath !== '' ? $chromePath : null;
    }

    protected function timeout(): int
    {
        $timeout = env('BROWSERSHOT_TIMEOUT', self::DEFAULT_TIMEOUT_SECONDS);

        if (is_numeric($timeout) && (int) $timeout > 0) {
            return (int) $timeout;
        }

        return self::DEFAULT_TIMEOUT_SECONDS;
    }
}
