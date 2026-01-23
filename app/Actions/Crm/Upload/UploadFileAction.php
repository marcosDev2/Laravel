<?php

namespace App\Actions\Crm\Upload;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class UploadFileAction
{
    public function execute(UploadedFile $file, ?string $folder = null): array
    {
        $folder = $folder ?? 'uploads';
        $path = $file->store($folder, 's3');

        return [
            'path' => $path,
            'url' => Storage::disk('s3')->url($path),
            'size' => $file->getSize(),
            'mime_type' => $file->getMimeType(),
            'original_name' => $file->getClientOriginalName(),
        ];
    }
}