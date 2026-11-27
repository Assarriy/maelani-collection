<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerOrderCancellationTest extends TestCase
{
    use RefreshDatabase;

    protected User $customer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->customer = User::factory()->create();
    }

    public function test_guest_cannot_cancel_an_order(): void
    {
        $order = Order::factory()->for($this->customer)->create([
            'status' => Order::STATUS_PENDING,
        ]);

        $this->post(route('orders.cancel', $order))
            ->assertRedirect(route('login'));

        $this->assertDatabaseHas('orders', [
            'id' => $order->getKey(),
            'status' => Order::STATUS_PENDING,
        ]);
    }

    public function test_customer_can_cancel_their_pending_order_and_stock_is_restored(): void
    {
        $variant = ProductVariant::factory()->create(['stock' => 3]);
        $order = Order::factory()->for($this->customer)->create([
            'status' => Order::STATUS_PENDING,
        ]);
        OrderItem::factory()->for($order)->create([
            'product_id' => $variant->product_id,
            'product_variant_id' => $variant->getKey(),
            'quantity' => 2,
        ]);

        $this->actingAs($this->customer)
            ->from(route('orders.history'))
            ->post(route('orders.cancel', $order))
            ->assertRedirect(route('orders.history'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('orders', [
            'id' => $order->getKey(),
            'status' => Order::STATUS_CANCELLED,
        ]);
        $this->assertSame(5, $variant->fresh()->stock);
    }

    public function test_customer_cannot_cancel_another_customers_order(): void
    {
        $variant = ProductVariant::factory()->create(['stock' => 3]);
        $order = Order::factory()->create([
            'status' => Order::STATUS_PENDING,
        ]);
        OrderItem::factory()->for($order)->create([
            'product_id' => $variant->product_id,
            'product_variant_id' => $variant->getKey(),
            'quantity' => 2,
        ]);

        $this->actingAs($this->customer)
            ->post(route('orders.cancel', $order))
            ->assertNotFound();

        $this->assertDatabaseHas('orders', [
            'id' => $order->getKey(),
            'status' => Order::STATUS_PENDING,
        ]);
        $this->assertSame(3, $variant->fresh()->stock);
    }

    public function test_customer_cannot_cancel_an_order_after_confirmation(): void
    {
        $variant = ProductVariant::factory()->create(['stock' => 3]);
        $statuses = [
            Order::STATUS_CONFIRMED,
            Order::STATUS_DP_PAID,
            Order::STATUS_PAID,
            Order::STATUS_PROCESSING,
            Order::STATUS_SHIPPED,
            Order::STATUS_COMPLETED,
            Order::STATUS_CANCELLED,
        ];

        foreach ($statuses as $status) {
            $order = Order::factory()->for($this->customer)->create([
                'status' => $status,
            ]);
            OrderItem::factory()->for($order)->create([
                'product_id' => $variant->product_id,
                'product_variant_id' => $variant->getKey(),
                'quantity' => 2,
            ]);

            $this->actingAs($this->customer)
                ->from(route('orders.history'))
                ->post(route('orders.cancel', $order))
                ->assertRedirect(route('orders.history'))
                ->assertSessionHas('error');

            $this->assertDatabaseHas('orders', [
                'id' => $order->getKey(),
                'status' => $status,
            ]);
            $this->assertSame(3, $variant->fresh()->stock);
        }
    }

    public function test_cancel_action_is_only_shown_for_pending_orders(): void
    {
        $pendingOrder = Order::factory()->for($this->customer)->create([
            'status' => Order::STATUS_PENDING,
        ]);
        $confirmedOrder = Order::factory()->for($this->customer)->create([
            'status' => Order::STATUS_CONFIRMED,
        ]);

        $response = $this->actingAs($this->customer)
            ->get(route('orders.history'));

        $response->assertOk();
        $response->assertSee(route('orders.cancel', $pendingOrder));
        $response->assertDontSee(route('orders.cancel', $confirmedOrder));
        $response->assertSee('Batalkan Pesanan');
        $response->assertSee('cancelOrderModal');
        $response->assertSee('Ya, Batalkan Pesanan');
        $response->assertDontSee('onsubmit="return confirm(');
    }

    public function test_cancelling_a_pre_order_does_not_inflate_ready_stock(): void
    {
        $product = Product::factory()->create(['type' => Product::TYPE_PRE_ORDER]);
        $variant = ProductVariant::factory()->for($product)->create(['stock' => 8]);
        $order = Order::factory()->for($this->customer)->create([
            'type' => Order::TYPE_PRE_ORDER,
            'status' => Order::STATUS_PENDING,
        ]);
        OrderItem::factory()->for($order)->create([
            'product_id' => $product->getKey(),
            'product_variant_id' => $variant->getKey(),
            'quantity' => 2,
        ]);

        $this->actingAs($this->customer)
            ->from(route('orders.history'))
            ->post(route('orders.cancel', $order))
            ->assertRedirect(route('orders.history'))
            ->assertSessionHas('success');

        $this->assertSame(8, $variant->fresh()->stock);
    }
}
