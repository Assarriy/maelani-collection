<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use Database\Seeders\ZulaikaMukenaBatch02Seeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProductSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_zulaika_seeder_adds_product_images_and_variants_idempotently(): void
    {
        Storage::fake('public');
        Category::factory()->create(['slug' => 'mukena']);

        $imagePaths = [
            'images/product_images/mukena-zulaika/photo_2026-10-27_14-19-18.jpg',
            'images/product_images/mukena-zulaika/photo_2026-10-27_14-19-24.jpg',
            'images/product_images/mukena-zulaika/photo_2026-10-27_14-20-27.jpg',
            'images/product_images/mukena-zulaika/photo_2026-10-27_14-20-37.jpg',
            'images/product_images/mukena-zulaika/photo_2026-10-27_14-20-39.jpg',
        ];
        foreach ($imagePaths as $imagePath) {
            Storage::disk('public')->put($imagePath, 'test image');
        }

        $this->seed(ZulaikaMukenaBatch02Seeder::class);
        $this->seed(ZulaikaMukenaBatch02Seeder::class);

        $product = Product::query()->where('slug', 'zulaika-mukena-batch-02')->firstOrFail();
        $variants = $product->variants()
            ->orderBy('color')
            ->orderBy('size')
            ->get()
            ->mapWithKeys(fn ($variant): array => [
                $variant->color.'|'.$variant->size => [(int) $variant->price, $variant->stock],
            ])
            ->all();

        $this->assertModelExists($product);
        $this->assertSame(Product::TYPE_PRE_ORDER, $product->type);
        $this->assertSame('209000.00', $product->base_price);
        $this->assertSame(600, $product->weight_grams);
        $this->assertSame('50.00', $product->minimum_dp_percentage);
        $this->assertSame('2026-10-29 23:59:59', $product->pre_order_close_at->format('Y-m-d H:i:s'));
        $this->assertDatabaseCount('products', 1);
        $this->assertDatabaseCount('product_images', 5);
        $this->assertDatabaseCount('product_variants', 4);
        $this->assertSame($imagePaths, $product->images()->orderBy('sort_order')->pluck('image_path')->all());
        $this->assertSame([
            'Black|Jumbo' => [219000, 0],
            'Black|Reguler' => [209000, 0],
            'White|Jumbo' => [219000, 0],
            'White|Reguler' => [209000, 0],
        ], $variants);

        $response = $this->get(route('product.show', $product->slug));

        $response
            ->assertOk()
            ->assertSee($product->name);

        foreach ($imagePaths as $imagePath) {
            $response->assertSee(basename($imagePath), false);
        }
    }
}
