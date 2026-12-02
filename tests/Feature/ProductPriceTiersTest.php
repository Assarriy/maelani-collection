<?php

namespace Tests\Feature;

use App\Models\CartItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ProductPriceTiersTest extends TestCase
{
    use RefreshDatabase;

    public static function priceTierCases(): array
    {
        return [
            'customer at one piece' => [User::ROLE_PELANGGAN, 1, 100000, 'best_price'],
            'mitra at one piece' => [User::ROLE_MITRA, 1, 90000, 'mitra'],
            'customer at five pieces' => [User::ROLE_PELANGGAN, 5, 80000, 'wholesale'],
            'mitra at five pieces' => [User::ROLE_MITRA, 5, 80000, 'wholesale'],
            'customer at twenty pieces' => [User::ROLE_PELANGGAN, 20, 70000, 'party'],
        ];
    }

    #[DataProvider('priceTierCases')]
    public function test_product_quote_uses_the_configured_role_and_quantity_tier(
        string $role,
        int $quantity,
        int $expectedPrice,
        string $expectedTier,
    ): void {
        $product = Product::factory()->create([
            'base_price' => 100000,
        ]);
        $variant = ProductVariant::factory()->create([
            'product_id' => $product->id,
            'price' => 100000,
            'mitra_price' => 90000,
            'wholesale_price' => 80000,
            'party_price' => 70000,
        ]);
        $customer = User::factory()->create(['role' => $role]);

        $quote = $product->getPriceQuote($customer, $variant, $quantity);

        $this->assertSame((float) $expectedPrice, $quote['unit_price']);
        $this->assertSame($expectedTier, $quote['price_tier']);
    }

    public function test_standard_and_jumbo_variations_keep_independent_price_tiers(): void
    {
        $product = Product::factory()->create(['base_price' => 95000]);
        $standard = ProductVariant::factory()->create([
            'product_id' => $product->id,
            'size' => 'Standard',
            'price' => 95000,
            'mitra_price' => 77000,
            'wholesale_price' => 72000,
            'party_price' => 70000,
        ]);
        $jumbo = ProductVariant::factory()->create([
            'product_id' => $product->id,
            'size' => 'Jumbo',
            'price' => 100000,
            'mitra_price' => 81000,
            'wholesale_price' => 76000,
            'party_price' => 75000,
        ]);
        $mitra = User::factory()->create(['role' => User::ROLE_MITRA]);
        $customer = User::factory()->create(['role' => User::ROLE_PELANGGAN]);

        $this->assertSame(95000.0, $product->getPriceForUser($customer, $standard));
        $this->assertSame(77000.0, $product->getPriceForUser($mitra, $standard));
        $this->assertSame(72000.0, $product->getPriceForUser($customer, $standard, 5));
        $this->assertSame(70000.0, $product->getPriceForUser($customer, $standard, 20));
        $this->assertSame(100000.0, $product->getPriceForUser($customer, $jumbo));
        $this->assertSame(81000.0, $product->getPriceForUser($mitra, $jumbo));
        $this->assertSame(76000.0, $product->getPriceForUser($customer, $jumbo, 5));
        $this->assertSame(75000.0, $product->getPriceForUser($customer, $jumbo, 20));
    }

    public function test_checkout_applies_wholesale_price_across_selected_variants_of_one_product(): void
    {
        $customer = User::factory()->create([
            'role' => User::ROLE_PELANGGAN,
            'phone' => '081234567890',
        ]);
        $product = Product::factory()->create([
            'base_price' => 100000,
        ]);
        $firstVariant = ProductVariant::factory()->create([
            'product_id' => $product->id,
            'price' => 95000,
            'wholesale_price' => 72000,
            'stock' => 10,
        ]);
        $secondVariant = ProductVariant::factory()->create([
            'product_id' => $product->id,
            'price' => 100000,
            'wholesale_price' => 76000,
            'stock' => 10,
        ]);
        $firstCartItem = CartItem::factory()->create([
            'user_id' => $customer->id,
            'product_id' => $product->id,
            'product_variant_id' => $firstVariant->id,
            'quantity' => 5,
        ]);
        $secondCartItem = CartItem::factory()->create([
            'user_id' => $customer->id,
            'product_id' => $product->id,
            'product_variant_id' => $secondVariant->id,
            'quantity' => 5,
        ]);

        $response = $this->actingAs($customer)->post(route('cart.checkout'), [
            'items' => [$firstCartItem->id, $secondCartItem->id],
            'customer_name' => $customer->name,
            'customer_phone' => $customer->phone,
            'customer_address' => 'Jl. Melati No. 1, Bandung',
            'courier' => 'jnt',
        ]);

        $response->assertRedirect();
        $this->assertStringStartsWith('https://wa.me/', (string) $response->headers->get('Location'));
        $this->assertDatabaseHas('orders', [
            'user_id' => $customer->id,
            'subtotal' => 740000,
            'total' => 740000,
        ]);
        $this->assertDatabaseHas('order_items', [
            'product_id' => $product->id,
            'product_variant_id' => $firstVariant->id,
            'unit_price' => 72000,
            'price_tier' => 'wholesale',
            'subtotal' => 360000,
        ]);
        $this->assertDatabaseHas('order_items', [
            'product_id' => $product->id,
            'product_variant_id' => $secondVariant->id,
            'unit_price' => 76000,
            'price_tier' => 'wholesale',
            'subtotal' => 380000,
        ]);
    }

    public function test_checkout_excludes_unselected_quantities_from_the_product_tier(): void
    {
        $mitra = User::factory()->create([
            'role' => User::ROLE_MITRA,
            'phone' => '081234567890',
        ]);
        $product = Product::factory()->create([
            'base_price' => 100000,
        ]);
        $selectedVariant = ProductVariant::factory()->create([
            'product_id' => $product->id,
            'price' => 100000,
            'mitra_price' => 90000,
            'wholesale_price' => 80000,
        ]);
        $unselectedVariant = ProductVariant::factory()->create([
            'product_id' => $product->id,
            'price' => 105000,
            'mitra_price' => 94000,
            'wholesale_price' => 85000,
        ]);
        $selectedItem = CartItem::factory()->create([
            'user_id' => $mitra->id,
            'product_id' => $product->id,
            'product_variant_id' => $selectedVariant->id,
            'quantity' => 2,
        ]);
        CartItem::factory()->create([
            'user_id' => $mitra->id,
            'product_id' => $product->id,
            'product_variant_id' => $unselectedVariant->id,
            'quantity' => 5,
        ]);

        $response = $this->actingAs($mitra)->post(route('cart.checkout'), [
            'items' => [$selectedItem->id],
            'customer_name' => $mitra->name,
            'customer_phone' => $mitra->phone,
            'customer_address' => 'Jl. Melati No. 1, Bandung',
            'courier' => 'jnt',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('orders', [
            'user_id' => $mitra->id,
            'subtotal' => 200000,
            'total' => 180000,
            'discount_amount' => 20000,
        ]);
        $this->assertDatabaseHas('order_items', [
            'product_id' => $product->id,
            'unit_price' => 90000,
            'price_tier' => 'mitra',
            'subtotal' => 180000,
        ]);
    }
}
