<?php

namespace Tests\Feature;

use App\Models\ProductImage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SyncProductImagesToR2Test extends TestCase
{
    use RefreshDatabase;

    public function test_dry_run_lists_product_images_without_uploading_them(): void
    {
        config([
            'filesystems.disks.public.driver' => 's3',
            'filesystems.disks.public.key' => 'test-key',
            'filesystems.disks.public.secret' => 'test-secret',
            'filesystems.disks.public.bucket' => 'test-bucket',
            'filesystems.disks.public.endpoint' => 'https://example.r2.cloudflarestorage.com',
            'filesystems.disks.public.url' => 'https://images.example.com',
        ]);

        $imageFiles = array_values(array_filter(
            File::allFiles(public_path('images/product_images')),
            fn ($file) => in_array(strtolower($file->getExtension()), ['avif', 'gif', 'jpeg', 'jpg', 'png', 'webp'], true),
        ));
        $firstFile = $imageFiles[0];
        $objectKey = 'images/product_images/'.str_replace(DIRECTORY_SEPARATOR, '/', $firstFile->getRelativePathname());

        $this->artisan('products:sync-images-to-r2', ['--dry-run' => true])
            ->assertSuccessful()
            ->expectsOutputToContain($objectKey)
            ->expectsOutputToContain('Found '.count($imageFiles).' product image files. No files were uploaded.');
    }

    public function test_product_image_uses_public_disk_url_when_uploaded_to_r2(): void
    {
        Storage::fake('public');
        config(['filesystems.disks.public.driver' => 's3']);

        $imagePath = 'images/product_images/mukena-ainun/photo_2026-10-27_10-15-29.jpg';
        Storage::disk('public')->put($imagePath, 'image contents');

        $this->assertSame(Storage::disk('public')->url($imagePath), ProductImage::resolveUrl($imagePath));
    }

    public function test_sync_command_fails_when_public_storage_is_not_configured_for_r2(): void
    {
        config([
            'filesystems.disks.public.driver' => 'local',
            'filesystems.disks.public.key' => null,
            'filesystems.disks.public.secret' => null,
            'filesystems.disks.public.bucket' => null,
            'filesystems.disks.public.endpoint' => null,
            'filesystems.disks.public.url' => null,
        ]);

        $this->artisan('products:sync-images-to-r2')
            ->assertFailed()
            ->expectsOutputToContain('Configure the public S3/R2 disk');
    }
}
