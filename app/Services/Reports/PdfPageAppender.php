<?php

namespace App\Services\Reports;

use RuntimeException;
use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;

class PdfPageAppender
{
    public function appendPage(string $basePdfPath, string $pagePdfBinary): string
    {
        if (!is_file($basePdfPath)) {
            throw new RuntimeException(sprintf('PDF base nao encontrado: %s', $basePdfPath));
        }

        $pagePath = $this->makeTemporaryPdfPath('pipeline-page-');
        $outputPath = $this->makeTemporaryPdfPath('pipeline-output-');
        $binary = $this->resolveBinaryPath();

        try {
            if (file_put_contents($pagePath, $pagePdfBinary) === false) {
                throw new RuntimeException('Nao foi possivel gravar a pagina dinamica temporaria.');
            }

            @unlink($outputPath);

            $process = new Process([
                $binary,
                $basePdfPath,
                $pagePath,
                $outputPath,
            ]);
            $process->setTimeout($this->timeout());
            $process->run();

            if (!$process->isSuccessful()) {
                $errorOutput = trim($process->getErrorOutput());
                $output = trim($process->getOutput());

                throw new RuntimeException(sprintf(
                    'Falha ao compor o PDF final com %s. %s',
                    $binary,
                    $errorOutput !== '' ? $errorOutput : $output
                ));
            }

            $mergedPdf = file_get_contents($outputPath);

            if ($mergedPdf === false || $mergedPdf === '') {
                throw new RuntimeException('O PDF final foi gerado vazio.');
            }

            return $mergedPdf;
        } finally {
            @unlink($pagePath);
            @unlink($outputPath);
        }
    }

    protected function binary(): string
    {
        $binary = env('PDFUNITE_BINARY', 'pdfunite');

        return is_string($binary) && trim($binary) !== '' ? trim($binary) : 'pdfunite';
    }

    protected function timeout(): int
    {
        $timeout = env('PDFUNITE_TIMEOUT', 30);

        return is_numeric($timeout) && (int) $timeout > 0 ? (int) $timeout : 30;
    }

    private function resolveBinaryPath(): string
    {
        $binary = $this->binary();
        $finder = new ExecutableFinder();
        $resolved = $finder->find($binary);

        if ($resolved === null) {
            throw new RuntimeException(sprintf(
                'O binario %s nao foi encontrado no ambiente atual. Instale o pacote poppler-utils e recrie o container do Sail para disponibilizar o comando pdfunite.',
                $binary
            ));
        }

        return $resolved;
    }

    private function makeTemporaryPdfPath(string $prefix): string
    {
        $path = tempnam(sys_get_temp_dir(), $prefix);

        if ($path === false) {
            throw new RuntimeException('Nao foi possivel criar arquivo temporario para composicao de PDF.');
        }

        $pdfPath = $path . '.pdf';

        if (!@rename($path, $pdfPath)) {
            @unlink($path);

            throw new RuntimeException('Nao foi possivel preparar arquivo temporario para composicao de PDF.');
        }

        return $pdfPath;
    }
}
