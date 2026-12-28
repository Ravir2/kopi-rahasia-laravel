<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ProductImageService
{
    /**
     * @return array<string, string>
     */
    public function legacyOptions(): array
    {
        return config('kopi.legacy_product_images', []);
    }

    public function resolveForSave(?UploadedFile $uploadedFile, ?string $legacyImagePath, ?string $fallbackPath = null): string
    {
        if ($uploadedFile) {
            $extension = strtolower($uploadedFile->getClientOriginalExtension() ?: $uploadedFile->guessExtension() ?: 'png');
            $allowed = config('kopi.upload.allowed_image_mimes', ['jpg', 'jpeg', 'png', 'webp']);

            if (! in_array($extension, $allowed, true)) {
                throw ValidationException::withMessages([
                    'image' => 'Format gambar produk harus berupa JPG, JPEG, PNG, atau WEBP.',
                ]);
            }

            $filename = Str::uuid()->toString().'.'.$extension;
            $stored = $uploadedFile->storeAs('products', $filename, 'public');

            if (! $stored) {
                throw new \RuntimeException('Gagal menyimpan file gambar produk.');
            }

            return $stored;
        }

        if ($legacyImagePath && array_key_exists($legacyImagePath, $this->legacyOptions())) {
            return $legacyImagePath;
        }

        if ($fallbackPath) {
            return $fallbackPath;
        }

        throw ValidationException::withMessages([
            'legacy_image' => 'Silakan upload gambar baru atau pilih salah satu gambar bawaan.',
        ]);
    }

    /**
     * Deletes an uploaded image only if it is not a legacy asset and no other product references it.
     */
    public function deleteIfUnused(string $imagePath, ?int $ignoreProductId = null): void
    {
        if (blank($imagePath) || Str::startsWith($imagePath, ['assets/', 'http://', 'https://'])) {
            return;
        }

        $stillUsed = Product::withTrashed()
            ->where('image_path', $imagePath)
            ->when($ignoreProductId, fn ($q) => $q->where('id', '!=', $ignoreProductId))
            ->exists();

        if (! $stillUsed && Storage::disk('public')->exists($imagePath)) {
            Storage::disk('public')->delete($imagePath);
        }
    }
}
