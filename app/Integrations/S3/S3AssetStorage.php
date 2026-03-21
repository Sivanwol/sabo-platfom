<?php

namespace App\Integrations\S3;

use App\Contracts\Storage\AssetStorage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class S3AssetStorage implements AssetStorage
{
    public function storePublic(UploadedFile $file, string $path): string
    {
        return (string) Storage::disk('s3')->putFile($path, $file, 'public');
    }

    public function url(string $path): string
    {
        $cdnUrl = config('filesystems.cdn_url');

        if (is_string($cdnUrl) && $cdnUrl !== '') {
            return rtrim($cdnUrl, '/').'/'.ltrim($path, '/');
        }

        return Storage::disk('s3')->url($path);
    }
}
