<?php

namespace App\Services\Product;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage;


class ProductImageService
{
    private const PUBLIC_PREFIX = 'uploads';

    private string $disk = 'product_uploads';

    public function store(UploadedFile $file): string
    {
        $extension = strtolower($file->guessExtension() ?: $file->getClientOriginalExtension() ?: 'jpg');
        $filename = Str::uuid()->toString() . '.' . $extension;

        $storedPath = $file->storeAs('', $filename, $this->disk);

        return self::PUBLIC_PREFIX . '/' . $storedPath;
    }
    public function delete(?string $path): void
    {
        $diskPath = $this->toDiskPath($path);

        if ($diskPath === null) {
            return;
        }

        Storage::disk($this->disk)->delete($diskPath);
    }
    private function toDiskPath(?string $path): ?string
    {
        if (!is_string($path) || $path === '') {
            return null;
        }

        $normalizedPath = str_replace('\\', '/', trim($path, '/'));
        $prefix = self::PUBLIC_PREFIX . '/';

        if (!str_starts_with($normalizedPath, $prefix)) {
            return null;
        }

        return Str::after($normalizedPath, $prefix) ?: null;
    }
}
