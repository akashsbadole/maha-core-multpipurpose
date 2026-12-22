<?php

namespace App\Support;

use App\Models\Tenant;
use Illuminate\Support\Facades\Storage;

/**
 * Resolves tenant-uploaded invoice images (logo, stamp, signature) to a source
 * usable on screen and in PDFs. PDFs get an embedded data URI so mPDF never has
 * to fetch the image over HTTP (which breaks on local/storage-linked setups).
 */
final class InvoiceAssets
{
    public static function imageSrc(?string $path, bool $pdf = false): ?string
    {
        if (blank($path)) {
            return null;
        }

        $disk = Storage::disk('public');
        if (! $disk->exists($path)) {
            return null;
        }

        if ($pdf) {
            $bytes = $disk->get($path);
            if (! is_string($bytes) || $bytes === '') {
                return null;
            }

            $mime = $disk->mimeType($path) ?: 'image/png';

            return 'data:'.$mime.';base64,'.base64_encode($bytes);
        }

        return $disk->url($path);
    }

    public static function forTenant(?Tenant $tenant, string $field, bool $pdf = false): ?string
    {
        return self::imageSrc($tenant?->{$field} ?? null, $pdf);
    }
}
