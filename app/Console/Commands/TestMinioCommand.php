<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class TestMinioCommand extends Command
{
    protected $signature = 'minio:test';
    protected $description = 'Test MinIO connection and basic operations';

    public function handle(): int
    {
        $this->info('Testing MinIO connection...');

        try {
            // Test writing a file
            $testContent = 'MinIO test file - ' . now()->toISOString();
            $path = 'test/test.txt';

            Storage::disk('s3')->put($path, $testContent);
            $this->info("✓ File uploaded successfully: {$path}");

            // Test reading the file
            $exists = Storage::disk('s3')->exists($path);
            if ($exists) {
                $this->info('✓ File exists check passed');
            } else {
                $this->error('✗ File exists check failed');
                return self::FAILURE;
            }

            // Test getting file content
            $content = Storage::disk('s3')->get($path);
            if ($content === $testContent) {
                $this->info('✓ File content matches');
            } else {
                $this->error('✗ File content does not match');
                return self::FAILURE;
            }

            // Test getting URL
            $url = Storage::disk('s3')->url($path);
            $this->info("✓ File URL: {$url}");

            // Clean up
            Storage::disk('s3')->delete($path);
            $this->info('✓ Test file cleaned up');

            $this->info('🎉 MinIO connection test completed successfully!');
            return self::SUCCESS;

        } catch (\Exception $e) {
            $this->error("✗ MinIO test failed: {$e->getMessage()}");
            return self::FAILURE;
        }
    }
}