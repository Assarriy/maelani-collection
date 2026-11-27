<?php

namespace Tests\Feature;

use App\Models\CartItem;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductDetailVariantSelectionTest extends TestCase
{
    use RefreshDatabase;

    public function test_product_detail_page_renders_two_section_variant_structure(): void
    {
        $category = Category::create([
            'name' => 'Gamis & Dress',
            'slug' => 'gamis-dress',
        ]);

        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Erina Dress Premium',
            'slug' => 'erina-dress-premium',
            'base_price' => 139000,
            'type' => Product::TYPE_READY_STOCK,
            'is_active' => true,
        ]);

        // Color Army: XS & L
        ProductVariant::create([
            'product_id' => $product->id,
            'color' => 'Army',
            'size' => 'XS',
            'price' => 139000,
            'stock' => 10,
            'is_active' => true,
        ]);
        ProductVariant::create([
            'product_id' => $product->id,
            'color' => 'Army',
            'size' => 'L',
            'price' => 149000,
            'stock' => 5,
            'is_active' => true,
        ]);

        // Color Mocha: XS & M
        ProductVariant::create([
            'product_id' => $product->id,
            'color' => 'Mocha',
            'size' => 'XS',
            'price' => 139000,
            'stock' => 8,
            'is_active' => true,
        ]);
        ProductVariant::create([
            'product_id' => $product->id,
            'color' => 'Mocha',
            'size' => 'M',
            'price' => 139000,
            'stock' => 0,
            'is_active' => true,
        ]);

        $response = $this->get(route('product.show', $product->slug));

        $response->assertOk();

        // Verifikasi keberadaan kontainer Warna dan Ukuran
        $response->assertSee('id="colorListContainer"', false);
        $response->assertSee('id="sizeListContainer"', false);
        $response->assertSee('id="selectedVariantId"', false);
        $response->assertSee('id="selectedColorLabel"', false);
        $response->assertSee('id="selectedSizeLabel"', false);
        $response->assertSee('id="stockStatusBadge"', false);

        // Verifikasi nama warna tampil sebagai tombol pilihan
        $response->assertSee('Army');
        $response->assertSee('Mocha');

        // Verifikasi JSON data variasi disematkan untuk interaksi JavaScript
        $response->assertSee('productVariants =', false);
    }

    public function test_user_can_add_specific_selected_variant_to_cart(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_MITRA]);

        $category = Category::create([
            'name' => 'Gamis & Dress',
            'slug' => 'gamis-dress',
        ]);

        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Erina Dress',
            'slug' => 'erina-dress',
            'base_price' => 139000,
            'type' => Product::TYPE_READY_STOCK,
            'is_active' => true,
        ]);

        $variantL = ProductVariant::create([
            'product_id' => $product->id,
            'color' => 'Army',
            'size' => 'L',
            'price' => 149000,
            'stock' => 5,
            'is_active' => true,
        ]);

        $response = $this->actingAs($user)->postJson(route('cart.add', $product->id), [
            'product_variant_id' => $variantL->id,
            'quantity' => 2,
            'notes' => 'Tolong dicek jahitannya rapi ya',
        ]);

        $response->assertOk();
        $response->assertJson([
            'cart_count' => 1,
        ]);

        $this->assertDatabaseHas('cart_items', [
            'user_id' => $user->id,
            'product_id' => $product->id,
            'product_variant_id' => $variantL->id,
            'quantity' => 2,
            'notes' => 'Tolong dicek jahitannya rapi ya',
        ]);
    }

    public function test_buyer_can_buy_selected_variant_directly_without_changing_existing_cart_item(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_MITRA]);
        $category = Category::create([
            'name' => 'Gamis & Dress',
            'slug' => 'gamis-dress',
        ]);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Erina Dress',
            'slug' => 'erina-dress',
            'base_price' => 139000,
            'type' => Product::TYPE_READY_STOCK,
            'is_active' => true,
        ]);
        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'color' => 'Army',
            'size' => 'L',
            'price' => 149000,
            'stock' => 5,
            'is_active' => true,
        ]);
        $existingCartItem = CartItem::factory()->create([
            'user_id' => $user->id,
            'product_id' => $product->id,
            'product_variant_id' => $variant->id,
            'quantity' => 1,
        ]);

        $response = $this->actingAs($user)->post(route('cart.buy-now', $product->id), [
            'product_variant_id' => $variant->id,
            'quantity' => 2,
            'notes' => 'Kirim dengan hati-hati',
        ]);

        $newCartItem = CartItem::query()
            ->where('user_id', $user->id)
            ->whereKeyNot($existingCartItem->id)
            ->firstOrFail();

        $response->assertRedirect(route('cart.checkout.form', [
            'items' => [$newCartItem->id],
        ]));
        $this->assertDatabaseHas('cart_items', [
            'id' => $existingCartItem->id,
            'quantity' => 1,
        ]);
        $this->assertDatabaseHas('cart_items', [
            'id' => $newCartItem->id,
            'product_id' => $product->id,
            'product_variant_id' => $variant->id,
            'quantity' => 2,
            'notes' => 'Kirim dengan hati-hati',
        ]);

        $checkoutResponse = $this->get(route('cart.checkout.form', [
            'items' => [$newCartItem->id],
        ]));

        $checkoutResponse->assertOk();
        $checkoutResponse->assertSee('name="items[]" value="'.$newCartItem->id.'"', false);
        $checkoutResponse->assertDontSee('name="items[]" value="'.$existingCartItem->id.'"', false);
    }

    public function test_product_detail_page_shows_buy_now_action_for_authenticated_buyer(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_MITRA]);
        $category = Category::create([
            'name' => 'Gamis & Dress',
            'slug' => 'gamis-dress',
        ]);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Erina Dress',
            'slug' => 'erina-dress',
            'base_price' => 139000,
            'type' => Product::TYPE_READY_STOCK,
            'is_active' => true,
        ]);

        $response = $this->actingAs($user)->get(route('product.show', $product->slug));

        $response->assertOk();
        $response->assertSee('Beli Langsung');
        $response->assertSee('formaction="'.route('cart.buy-now', $product->id).'"', false);
    }

    public function test_buyer_must_select_a_variant_before_buying_directly(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_MITRA]);
        $category = Category::create([
            'name' => 'Gamis & Dress',
            'slug' => 'gamis-dress',
        ]);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Erina Dress',
            'slug' => 'erina-dress',
            'base_price' => 139000,
            'type' => Product::TYPE_READY_STOCK,
            'is_active' => true,
        ]);
        ProductVariant::create([
            'product_id' => $product->id,
            'color' => 'Army',
            'size' => 'L',
            'price' => 149000,
            'stock' => 5,
            'is_active' => true,
        ]);

        $response = $this->actingAs($user)->from(route('product.show', $product->slug))
            ->post(route('cart.buy-now', $product->id), [
                'quantity' => 1,
            ]);

        $response->assertRedirect(route('product.show', $product->slug));
        $response->assertSessionHasErrors('product_variant_id');
        $this->assertDatabaseCount('cart_items', 0);
    }
}
