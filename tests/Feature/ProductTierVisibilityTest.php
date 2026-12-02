<?php

namespace Tests\Feature;

use App\Models\CartItem;
use App\Models\Event;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductTierVisibilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_mitra_sees_its_product_price_on_storefront_and_detail_pages(): void
    {
        $product = Product::factory()->create(['base_price' => 875000]);
        ProductVariant::factory()->create([
            'product_id' => $product->id,
            'price' => 875000,
            'mitra_price' => 787500,
            'wholesale_price' => 750000,
            'party_price' => 700000,
        ]);
        $mitra = User::factory()->create(['role' => User::ROLE_MITRA]);

        foreach ([
            route('home'),
            route('catalog.index'),
            route('product.show', $product->slug),
            route('event.show', $this->createEventWithProduct($product)),
        ] as $url) {
            $response = $this->actingAs($mitra)->get($url);

            $response->assertOk();
            $response->assertSee('787.500');
        }

        $this->actingAs($mitra)
            ->get(route('product.show', $product->slug))
            ->assertSee('Grosir berlaku mulai 5 pcs')
            ->assertSee('Partai mulai 20 pcs');
    }

    public function test_cart_shows_the_quantity_price_for_selected_product_lines(): void
    {
        $customer = User::factory()->create(['role' => User::ROLE_PELANGGAN]);
        $product = Product::factory()->create([
            'base_price' => 875000,
        ]);
        $variant = ProductVariant::factory()->create([
            'product_id' => $product->id,
            'price' => 875000,
            'wholesale_price' => 800000,
        ]);
        CartItem::factory()->create([
            'user_id' => $customer->id,
            'product_id' => $product->id,
            'product_variant_id' => $variant->id,
            'quantity' => 5,
        ]);

        $response = $this->actingAs($customer)->get(route('cart.index'));

        $response->assertOk();
        $response->assertSee('Harga Grosir');
        $response->assertSee('800.000');
        $response->assertSee('Harga sudah menyesuaikan jumlah per produk');
    }

    public function test_checkout_displays_product_tier_price_for_quantity(): void
    {
        $customer = User::factory()->create([
            'role' => User::ROLE_PELANGGAN,
            'phone' => '081234567890',
        ]);
        $product = Product::factory()->create([
            'base_price' => 875000,
        ]);
        $variant = ProductVariant::factory()->create([
            'product_id' => $product->id,
            'price' => 875000,
            'wholesale_price' => 800000,
        ]);
        CartItem::factory()->create([
            'user_id' => $customer->id,
            'product_id' => $product->id,
            'product_variant_id' => $variant->id,
            'quantity' => 5,
        ]);

        $response = $this->actingAs($customer)->get(route('cart.checkout.form'));

        $response->assertOk();
        $response->assertSee('Harga Grosir');
        $response->assertSee('Rp 800.000');
        $response->assertSee('Grosir/Partai dihitung per produk');
        $response->assertDontSee('Diskon 5 pcs');
    }

    private function createEventWithProduct(Product $product): string
    {
        $event = Event::factory()->create();
        $event->products()->attach($product->id, ['promo_price' => 800000]);

        return $event->slug;
    }
}
