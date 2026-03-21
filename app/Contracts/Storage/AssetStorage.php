<?php

namespace App\Contracts\Storage;

use Illuminate\Http\UploadedFile;

interface AssetStorage
{
    public function storePublic(UploadedFile $file, string $path): string;

    public function url(string $path): string;
}
