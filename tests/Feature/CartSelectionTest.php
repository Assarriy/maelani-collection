<?php

namespace Tests\Feature;

use App\Models\CartItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CartSelectionTest extends TestCase
{
    use RefreshDatabase;

    protected User $customer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->customer = User::factory()->create([
            'role' => User::ROLE_MITRA,
            'phone' => '081234567890',
        ]);
    }

    /**
     * Halaman pengiriman hanya memuat item keranjang yang dipilih.
     */
    public function test_checkout_page_only_contains_selected_items(): void
    {
        $selected = CartItem::factory()->create([
            'user_id' => $this->customer->id,
            'quantity' => 2,
        ]);
        $skipped = CartItem::factory()->create([
            'user_id' => $this->customer->id,
            'quantity' => 3,
        ]);

        $response = $this->actingAs($this->customer)->get(route('cart.checkout.form', [
            'items' => [$selected->id],
        ]));

        $response->assertSuccessful();
        $response->assertSee('name="items[]" value="'.$selected->id.'"', false);
        $response->assertDontSee('name="items[]" value="'.$skipped->id.'"', false);
    }

    /**
     * Tanpa parameter items, halaman pengiriman memakai seluruh isi keranjang.
     */
    public function test_checkout_page_defaults_to_all_items(): void
    {
        $first = CartItem::factory()->create(['user_id' => $this->customer->id]);
        $second = CartItem::factory()->create(['user_id' => $this->customer->id]);

        $response = $this->actingAs($this->customer)->get(route('cart.checkout.form'));

        $response->assertSuccessful();
        $response->assertSee('name="items[]" value="'.$first->id.'"', false);
        $response->assertSee('name="items[]" value="'.$second->id.'"', false);
    }

    /**
     * Checkout hanya membuat pesanan untuk item yang dipilih dan menyisakan
     * item lain di keranjang.
     */
    public function test_checkout_orders_only_selected_items_and_keeps_the_rest(): void
    {
        $selected = CartItem::factory()->create([
            'user_id' => $this->customer->id,
            'quantity' => 2,
        ]);
        $skipped = CartItem::factory()->create([
            'user_id' => $this->customer->id,
            'quantity' => 3,
        ]);

        $this->actingAs($this->customer)->post(route('cart.checkout'), [
            'items' => [$selected->id],
            'customer_name' => 'Budi Santoso',
            'customer_phone' => '081234567890',
            'customer_address' => 'Jl. Melati No. 1, Bandung',
            'courier' => 'jnt',
        ]);

        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseHas('order_items', ['product_id' => $selected->product_id]);
        $this->assertDatabaseMissing('order_items', ['product_id' => $skipped->product_id]);
        $this->assertDatabaseMissing('cart_items', ['id' => $selected->id]);
        $this->assertDatabaseHas('cart_items', ['id' => $skipped->id]);
    }

    public function test_single_piece_checkout_does_not_discount_based_on_agent_role(): void
    {
        $agent = User::factory()->create([
            'role' => User::ROLE_PELANGGAN,
            'phone' => '081234567890',
        ]);
        $product = Product::factory()->create([
            'base_price' => 875000,
            'is_active' => true,
        ]);
        $item = CartItem::factory()->create([
            'user_id' => $agent->id,
            'product_id' => $product->id,
            'quantity' => 1,
        ]);

        $this->actingAs($agent)->post(route('cart.checkout'), [
            'items' => [$item->id],
            'customer_name' => $agent->name,
            'customer_phone' => $agent->phone,
            'customer_address' => 'Jl. Melati No. 1, Bandung',
            'courier' => 'jnt',
        ]);

        $this->assertDatabaseHas('orders', [
            'user_id' => $agent->id,
            'subtotal' => 875000,
            'discount_percentage' => 0,
            'discount_amount' => 0,
            'total' => 875000,
        ]);
        $this->assertDatabaseHas('order_items', [
            'product_id' => $product->id,
            'unit_price' => 875000,
            'subtotal' => 875000,
        ]);
    }
}
