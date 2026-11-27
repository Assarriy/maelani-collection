<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use Database\Seeders\SelectedProductsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SelectedProductsSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_keeps_only_selected_products_with_their_galleries_and_variants(): void
    {
        $otherProduct = Product::factory()->create(['slug' => 'produk-lain']);
        ProductImage::factory()->for($otherProduct)->create();
        ProductVariant::factory()->for($otherProduct)->create();

        $this->seed(SelectedProductsSeeder::class);
        $this->seed(SelectedProductsSeeder::class);

        $this->assertSame([
            'ainun-mukena-by-maelani-collection',
            'dania-mukena-by-maelani-collection',
            'havia-mukena-by-maelani-collection',
            'mukena-habibah-by-maelani-collection',
            'zaiya-mukena-by-maelani-collection',
        ], Product::query()->orderBy('slug')->pluck('slug')->all());
        $this->assertDatabaseMissing('products', ['id' => $otherProduct->id]);
        $this->assertDatabaseCount('product_images', 27);
        $this->assertDatabaseCount('product_variants', 25);

        $zaiya = Product::query()->where('slug', 'zaiya-mukena-by-maelani-collection')->firstOrFail();

        $this->assertSame('Zaiya Mukena By Maelani Collection', $zaiya->name);
        $this->assertSame('279000.00', $zaiya->base_price);
        $this->assertSame(700, $zaiya->weight_grams);
        $this->assertSame(Product::TYPE_READY_STOCK, $zaiya->type);
        $this->assertTrue($zaiya->is_active);
        $this->assertSame('images/product_images/mukena-zaiya/photo_2026-10-27_10-19-08.jpg', $zaiya->primaryImage?->image_path);
    }

    public function test_seeder_does_not_reset_existing_variant_stock(): void
    {
        $this->seed(SelectedProductsSeeder::class);

        $variant = ProductVariant::query()->where('color', 'Navy Black')->firstOrFail();
        $variant->update(['stock' => 42]);

        $this->seed(SelectedProductsSeeder::class);

        $this->assertSame(42, $variant->fresh()->stock);
    }
}
