<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderReconfirmTest extends TestCase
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
     * Guest cannot request order re-confirmation
     */
    public function test_guest_cannot_request_reconfirmation(): void
    {
        $order = Order::factory()->create(['user_id' => $this->customer->id]);

        $response = $this->post(route('orders.reconfirm', $order));

        $response->assertRedirect(route('login'));
    }

    /**
     * Another customer's order is not exposed
     */
    public function test_customer_cannot_reconfirm_another_customers_order(): void
    {
        $order = Order::factory()->create();

        $response = $this->actingAs($this->customer)
            ->post(route('orders.reconfirm', $order));

        $response->assertNotFound();
    }

    /**
     * Customer sends a re-confirmation request with a message to the admin
     */
    public function test_customer_can_request_reconfirmation_with_message(): void
    {
        User::factory()->create(['role' => User::ROLE_ADMIN]);

        $order = Order::factory()->create([
            'user_id' => $this->customer->id,
            'status' => Order::STATUS_PENDING,
        ]);

        $response = $this->actingAs($this->customer)
            ->from(route('orders.history'))
            ->post(route('orders.reconfirm', $order), [
                'message' => 'Admin, saya sudah transfer BCA Rp 150.000 tadi jam 10.00',
            ]);

        $response->assertRedirect(route('orders.history'));
        $response->assertSessionHas('success');

        $order->refresh();
        $this->assertNotNull($order->reconfirmed_at);
        $this->assertSame('Admin, saya sudah transfer BCA Rp 150.000 tadi jam 10.00', $order->reconfirm_note);

        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => User::where('role', User::ROLE_ADMIN)->first()->id,
        ]);
    }

    /**
     * Customer can request re-confirmation without any message
     */
    public function test_customer_can_request_reconfirmation_without_message(): void
    {
        $order = Order::factory()->create([
            'user_id' => $this->customer->id,
            'status' => Order::STATUS_CONFIRMED,
        ]);

        $response = $this->actingAs($this->customer)
            ->from(route('orders.history'))
            ->post(route('orders.reconfirm', $order));

        $response->assertRedirect(route('orders.history'));

        $order->refresh();
        $this->assertNotNull($order->reconfirmed_at);
        $this->assertNull($order->reconfirm_note);
    }

    /**
     * Orders that are no longer awaiting confirmation reject the request
     */
    public function test_reconfirmation_is_rejected_when_order_no_longer_awaits_confirmation(): void
    {
        $order = Order::factory()->create([
            'user_id' => $this->customer->id,
            'status' => Order::STATUS_COMPLETED,
        ]);

        $response = $this->actingAs($this->customer)
            ->from(route('orders.history'))
            ->post(route('orders.reconfirm', $order));

        $response->assertRedirect(route('orders.history'));
        $response->assertSessionHas('error');

        $this->assertNull($order->fresh()->reconfirmed_at);
        $this->assertDatabaseCount('notifications', 0);
    }

    /**
     * A message longer than 500 characters fails validation
     */
    public function test_message_longer_than_500_characters_fails_validation(): void
    {
        $order = Order::factory()->create([
            'user_id' => $this->customer->id,
            'status' => Order::STATUS_PENDING,
        ]);

        $response = $this->actingAs($this->customer)
            ->from(route('orders.history'))
            ->post(route('orders.reconfirm', $order), [
                'message' => str_repeat('a', 501),
            ]);

        $response->assertRedirect(route('orders.history'));
        $response->assertSessionHasErrors('message');

        $this->assertNull($order->fresh()->reconfirmed_at);
    }
}
