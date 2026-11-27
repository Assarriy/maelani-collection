<?php

namespace Tests\Feature;

use App\Models\CartItem;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderStockTest extends TestCase
{
    use RefreshDatabase;

    protected User $customer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->customer = User::factory()->create([
            'role' => User::ROLE_MITRA,
            'phone' => '081249781394',
        ]);
    }

    /**
     * Checkout payload for the test customer
     *
     * @return array<string, string>
     */
    protected function checkoutPayload(): array
    {
        return [
            'customer_name' => 'Budi Santoso',
            'customer_phone' => '081234567890',
            'customer_address' => 'Jl. Melati No. 1, Bandung',
            'courier' => 'jnt',
        ];
    }

    /**
     * Variant stock decreases as soon as a checkout order is created and
     * stays decreased until the order is completed
     */
    public function test_checkout_decreases_variant_stock(): void
    {
        $variant = ProductVariant::factory()->create(['stock' => 10]);

        CartItem::factory()->create([
            'user_id' => $this->customer->id,
            'product_id' => $variant->product_id,
            'product_variant_id' => $variant->id,
            'quantity' => 3,
        ]);

        $this->actingAs($this->customer)
            ->post(route('cart.checkout'), $this->checkoutPayload());

        $this->assertDatabaseCount('orders', 1);
        $this->assertSame(7, $variant->fresh()->stock);

        $order = Order::firstOrFail();
        $this->assertSame((float) $order->total, (float) $order->remaining_amount);

        $order->update(['status' => Order::STATUS_COMPLETED]);

        $this->assertSame(0.0, (float) $order->fresh()->remaining_amount);
        $this->assertSame(7, $variant->fresh()->stock);
    }

    /**
     * Ready stock orders exceeding the available variant stock are rejected
     */
    public function test_checkout_rejects_ready_stock_order_exceeding_variant_stock(): void
    {
        $variant = ProductVariant::factory()->create(['stock' => 2]);

        CartItem::factory()->create([
            'user_id' => $this->customer->id,
            'product_id' => $variant->product_id,
            'product_variant_id' => $variant->id,
            'quantity' => 3,
        ]);

        $response = $this->actingAs($this->customer)
            ->from(route('cart.index'))
            ->post(route('cart.checkout'), $this->checkoutPayload());

        $response->assertRedirect(route('cart.index'));
        $response->assertSessionHas('error');

        $this->assertDatabaseCount('orders', 0);
        $this->assertSame(2, $variant->fresh()->stock);
    }

    /**
     * Pre-order checkout is never blocked by zero stock (produced after DP)
     */
    public function test_checkout_does_not_block_pre_order_with_zero_stock(): void
    {
        $product = Product::factory()->create(['type' => Product::TYPE_PRE_ORDER]);
        $variant = ProductVariant::factory()->create([
            'product_id' => $product->id,
            'stock' => 0,
        ]);

        CartItem::factory()->create([
            'user_id' => $this->customer->id,
            'product_id' => $product->id,
            'product_variant_id' => $variant->id,
            'quantity' => 2,
        ]);

        $this->actingAs($this->customer)
            ->post(route('cart.checkout'), $this->checkoutPayload());

        $this->assertDatabaseCount('orders', 1);
        $this->assertSame(0, $variant->fresh()->stock);
    }

    public function test_checkout_does_not_deduct_pre_order_variant_stock(): void
    {
        $product = Product::factory()->create(['type' => Product::TYPE_PRE_ORDER]);
        $variant = ProductVariant::factory()->create([
            'product_id' => $product->id,
            'stock' => 10,
        ]);

        CartItem::factory()->create([
            'user_id' => $this->customer->id,
            'product_id' => $product->id,
            'product_variant_id' => $variant->id,
            'quantity' => 3,
        ]);

        $this->actingAs($this->customer)
            ->post(route('cart.checkout'), $this->checkoutPayload());

        $this->assertDatabaseCount('orders', 1);
        $this->assertSame(10, $variant->fresh()->stock);
    }

    /**
     * Cancelling an order returns its items to the variant stock
     */
    public function test_cancelling_order_restores_stock(): void
    {
        $variant = ProductVariant::factory()->create(['stock' => 5]);
        $order = Order::factory()->create(['status' => Order::STATUS_CONFIRMED]);

        OrderItem::factory()->create([
            'order_id' => $order->id,
            'product_id' => $variant->product_id,
            'product_variant_id' => $variant->id,
            'quantity' => 2,
        ]);

        $order->update(['status' => Order::STATUS_CANCELLED]);

        $this->assertSame(7, $variant->fresh()->stock);
    }

    /**
     * Reopening a cancelled order deducts its items from stock again
     */
    public function test_uncancelling_order_deducts_stock_again(): void
    {
        $variant = ProductVariant::factory()->create(['stock' => 5]);
        $order = Order::factory()->create(['status' => Order::STATUS_CANCELLED]);

        OrderItem::factory()->create([
            'order_id' => $order->id,
            'product_id' => $variant->product_id,
            'product_variant_id' => $variant->id,
            'quantity' => 2,
        ]);

        $order->update(['status' => Order::STATUS_CONFIRMED]);

        $this->assertSame(3, $variant->fresh()->stock);
    }

    /**
     * Stock is never deducted below zero
     */
    public function test_stock_never_goes_negative(): void
    {
        $variant = ProductVariant::factory()->create(['stock' => 1]);
        $order = Order::factory()->create(['status' => Order::STATUS_CANCELLED]);

        OrderItem::factory()->create([
            'order_id' => $order->id,
            'product_id' => $variant->product_id,
            'product_variant_id' => $variant->id,
            'quantity' => 5,
        ]);

        $order->update(['status' => Order::STATUS_CONFIRMED]);

        $this->assertSame(0, $variant->fresh()->stock);
    }
}
