<?php

namespace Tests\Feature\Reports;

use App\Repositories\Reports\StoredPdfRepository;
use Carbon\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class StoredPdfRepositoryTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake((string) config('filesystems.default'));
    }

    public function test_store_persists_pdf_and_returns_metadata(): void
    {
        $repository = $this->app->make(StoredPdfRepository::class);

        $metadata = $repository->store(
            'job-123',
            '%PDF-simulado%',
            'relatorio final.pdf',
            now()->addHour(),
        );

        $this->assertSame('relatorio-final.pdf', $metadata['filename']);
        $this->assertSame('application/pdf', $metadata['mime']);
        $this->assertArrayHasKey('path', $metadata);
        $this->assertArrayHasKey('expires_at', $metadata);
        $this->assertNotEmpty($metadata['url']);

        Storage::disk((string) config('filesystems.default'))->assertExists($metadata['path']);
    }

    public function test_exists_returns_false_when_file_is_expired(): void
    {
        $repository = $this->app->make(StoredPdfRepository::class);

        $metadata = $repository->store(
            'job-123',
            '%PDF-simulado%',
            'relatorio.pdf',
            now()->subMinute(),
        );

        $this->assertTrue(Storage::disk((string) config('filesystems.default'))->exists($metadata['path']));
        $this->assertFalse($repository->exists($metadata));
    }

    public function test_is_expired_detects_expired_file_metadata(): void
    {
        $repository = $this->app->make(StoredPdfRepository::class);

        $this->assertTrue($repository->isExpired([
            'expires_at' => Carbon::now()->subMinute()->toIso8601String(),
        ]));

        $this->assertFalse($repository->isExpired([
            'expires_at' => Carbon::now()->addMinute()->toIso8601String(),
        ]));
    }
}
