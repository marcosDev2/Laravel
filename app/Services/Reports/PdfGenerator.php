<?php

namespace App\Services\Reports;

use Spatie\Browsershot\Browsershot;

class PdfGenerator
{
    public function generateFromHtml(string $html, array $options = []): string
    {
        $chromePath = $options['chrome_path']
            ?? env('BROWSERSHOT_CHROME_PATH', storage_path('app/puppeteer/chrome/linux-146.0.7680.153/chrome-linux64/chrome'));

        return Browsershot::html($html)
            ->setChromePath($chromePath)
            ->noSandbox()
            ->paperSize(8.27, 11.69)
            ->margins(10, 10, 10, 10)
            ->format('A4')
            ->pdf();
    }
}
