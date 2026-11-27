<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\ProductVariant;
use Database\Seeders\SyncProductFolderImagesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SyncProductFolderImagesSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_attaches_r2_galleries_without_changing_product_or_stock_data(): void
    {
        config([
            'filesystems.disks.public.driver' => 's3',
            'filesystems.disks.public.url' => 'https://images.example.com',
        ]);
        Storage::fake('public');

        $productNames = [
            'nayya-mukena-by-ragella' => 'Nayya Mukena By Ragella',
            'marwah-mukena-by-ragela-hijab' => 'MARWAH MUKENA by RAGELA HIJAB',
            'saviera-mukena-by-ragella' => 'Saviera Mukena By Ragella',
            'erina-dress' => 'Erina Dress',
            'crystal-bross-by-zanuni' => 'CRYSTAL BROSS BY ZANUNI',
            'wanda-oneset-by-zanuni' => 'WANDA ONESET BY ZANUNI',
            'ayrin-dress-by-ragela' => 'Ayrin Dress by Ragela',
            'fadila-abaya-by-ragela' => 'Fadila Abaya by Ragela',
        ];
        $products = [];

        foreach ($productNames as $slug => $name) {
            $product = Product::factory()->create([
                'name' => $name,
                'slug' => $slug,
                'base_price' => 199000,
            ]);
            $variant = ProductVariant::factory()->for($product)->create(['stock' => 17]);
            $products[$slug] = [$product, $variant];

            foreach (SyncProductFolderImagesSeeder::imagesForSlug($slug) as $image) {
                Storage::disk('public')->put($image['image_path'], 'test image');
            }
        }

        $this->seed(SyncProductFolderImagesSeeder::class);
        $this->seed(SyncProductFolderImagesSeeder::class);

        $this->assertDatabaseCount('products', 8);
        $this->assertDatabaseCount('product_images', 56);
        $this->assertDatabaseCount('product_variants', 8);

        $imageCountsBySlug = [
            'nayya-mukena-by-ragella' => 7,
            'marwah-mukena-by-ragela-hijab' => 7,
            'saviera-mukena-by-ragella' => 6,
            'erina-dress' => 7,
            'crystal-bross-by-zanuni' => 9,
            'wanda-oneset-by-zanuni' => 8,
            'ayrin-dress-by-ragela' => 7,
            'fadila-abaya-by-ragela' => 5,
        ];
        foreach ($products as $slug => [$product, $variant]) {
            $images = SyncProductFolderImagesSeeder::imagesForSlug($slug);
            $primaryImage = $images[0]['image_path'];
            $freshProduct = $product->fresh();

            $this->assertSame($imageCountsBySlug[$slug], $freshProduct->images()->count());
            $this->assertSame(Storage::disk('public')->url($primaryImage), $freshProduct->primary_image_url);
            $this->assertSame(199000.0, (float) $freshProduct->base_price);
            $this->assertSame(17, $variant->fresh()->stock);

            $response = $this->get(route('product.show', $slug));

            $response->assertOk();
            $response->assertSee(Storage::disk('public')->url($primaryImage), false);

            foreach ($images as $image) {
                $response->assertSee(basename($image['image_path']), false);
            }
        }

        $catalogResponse = $this->get(route('catalog.index'));

        $catalogResponse->assertOk();

        foreach ($products as $slug => [$product]) {
            $catalogResponse->assertSee($product->fresh()->primary_image_url, false);
        }

        $this->assertSame([], SyncProductFolderImagesSeeder::imagesForSlug('unknown-product'));
    }
}
