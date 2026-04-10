<?php

namespace Tests\Unit\Service\Reports;

use App\Services\Reports\PdfGenerator;
use PHPUnit\Framework\TestCase;
use ReflectionProperty;
use Spatie\Browsershot\Browsershot;

class PdfGeneratorTest extends TestCase
{
    protected function tearDown(): void
    {
        putenv('BROWSERSHOT_TIMEOUT');
        putenv('BROWSERSHOT_PROTOCOL_TIMEOUT');
        putenv('BROWSERSHOT_PROCESS_TIMEOUT');

        parent::tearDown();
    }

    public function test_configured_browsershot_uses_process_timeout_grace_by_default(): void
    {
        putenv('BROWSERSHOT_TIMEOUT=120');
        putenv('BROWSERSHOT_PROTOCOL_TIMEOUT');
        putenv('BROWSERSHOT_PROCESS_TIMEOUT');

        $generator = new InspectablePdfGenerator('/custom/chrome');

        $configuration = $generator->inspectConfiguration();
        $command = $configuration['command'];

        $this->assertSame(120000, $command['options']['timeout']);
        $this->assertSame(120000, $command['options']['protocolTimeout']);
        $this->assertSame(150, $configuration['process_timeout']);
        $this->assertSame('/custom/chrome', $command['options']['executablePath']);
        $this->assertSame(['--no-sandbox'], $command['options']['args']);
    }

    public function test_configured_browsershot_allows_custom_protocol_and_process_timeout(): void
    {
        putenv('BROWSERSHOT_TIMEOUT=120');
        putenv('BROWSERSHOT_PROTOCOL_TIMEOUT=300');
        putenv('BROWSERSHOT_PROCESS_TIMEOUT=360');

        $generator = new InspectablePdfGenerator();

        $configuration = $generator->inspectConfiguration();
        $command = $configuration['command'];

        $this->assertSame(120000, $command['options']['timeout']);
        $this->assertSame(300000, $command['options']['protocolTimeout']);
        $this->assertSame(360, $configuration['process_timeout']);
        $this->assertArrayNotHasKey('executablePath', $command['options']);
    }
}

final class InspectablePdfGenerator extends PdfGenerator
{
    public function __construct(
        private readonly ?string $customChromePath = null,
    ) {
    }

    public function inspectConfiguration(): array
    {
        $browsershot = $this->configuredBrowsershot('<html><body>Relatorio</body></html>');

        return [
            'command' => $browsershot->createPdfCommand(),
            'process_timeout' => $this->processTimeoutValue($browsershot),
        ];
    }

    protected function chromePath(): ?string
    {
        return $this->customChromePath;
    }

    private function processTimeoutValue(Browsershot $browsershot): int
    {
        $property = new ReflectionProperty(Browsershot::class, 'timeout');

        return (int) $property->getValue($browsershot);
    }
}
