<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Event;
use App\Models\ProductImage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ImageUrlTest extends TestCase
{
    use RefreshDatabase;

    public function test_category_image_url_uses_public_disk(): void
    {
        $category = Category::factory()->create([
            'image' => 'categories/kategori.jpg',
        ]);

        $this->assertSame(Storage::disk('public')->url('categories/kategori.jpg'), $category->image_url);
    }

    public function test_event_banner_image_url_uses_public_disk_and_null_when_empty(): void
    {
        $event = Event::factory()->create(['banner_image' => 'events/promo.jpg']);
        $eventWithoutBanner = Event::factory()->create(['banner_image' => null]);

        $this->assertSame(Storage::disk('public')->url('events/promo.jpg'), $event->banner_image_url);
        $this->assertNull($eventWithoutBanner->banner_image_url);
    }

    public function test_legacy_product_image_falls_back_to_local_file_then_logo_on_s3_disk(): void
    {
        Storage::fake('public');
        config(['filesystems.disks.public.driver' => 's3']);

        $localImagePath = 'images/product_images/mukena-ainun/photo_2026-10-27_10-15-29.jpg';

        $this->assertSame(asset($localImagePath), ProductImage::resolveUrl($localImagePath));
        $this->assertSame(
            asset('images/logo.png'),
            ProductImage::resolveUrl('images/product_images/missing/foto.jpg'),
        );
    }
}
