<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerOrderStatusFilterTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_can_filter_order_history_and_billing_by_all_requested_status_groups(): void
    {
        $customer = User::factory()->create();
        $orders = [
            'waiting_pending' => Order::factory()->for($customer)->create([
                'order_number' => 'RGL-FILTER-001',
                'status' => Order::STATUS_PENDING,
            ]),
            'waiting_confirmed' => Order::factory()->for($customer)->create([
                'order_number' => 'RGL-FILTER-002',
                'status' => Order::STATUS_CONFIRMED,
            ]),
            'dp_paid' => Order::factory()->for($customer)->create([
                'order_number' => 'RGL-FILTER-003',
                'type' => Order::TYPE_PRE_ORDER,
                'status' => Order::STATUS_DP_PAID,
            ]),
            'dp_processing' => Order::factory()->for($customer)->create([
                'order_number' => 'RGL-FILTER-004',
                'type' => Order::TYPE_PRE_ORDER,
                'status' => Order::STATUS_PROCESSING,
            ]),
            'paid' => Order::factory()->for($customer)->create([
                'order_number' => 'RGL-FILTER-005',
                'status' => Order::STATUS_PAID,
            ]),
            'ready_processing' => Order::factory()->for($customer)->create([
                'order_number' => 'RGL-FILTER-006',
                'type' => Order::TYPE_READY_STOCK,
                'status' => Order::STATUS_PROCESSING,
            ]),
            'shipped' => Order::factory()->for($customer)->create([
                'order_number' => 'RGL-FILTER-007',
                'status' => Order::STATUS_SHIPPED,
            ]),
            'completed' => Order::factory()->for($customer)->create([
                'order_number' => 'RGL-FILTER-008',
                'status' => Order::STATUS_COMPLETED,
            ]),
            'cancelled' => Order::factory()->for($customer)->create([
                'order_number' => 'RGL-FILTER-009',
                'status' => Order::STATUS_CANCELLED,
            ]),
        ];
        $otherCustomerOrder = Order::factory()->create([
            'order_number' => 'RGL-FILTER-010',
            'status' => Order::STATUS_PENDING,
        ]);
        $filterGroups = [
            'waiting_payment' => ['waiting_pending', 'waiting_confirmed'],
            'dp' => ['dp_paid', 'dp_processing'],
            'paid' => ['paid', 'ready_processing'],
            'shipped' => ['shipped'],
            'completed' => ['completed'],
        ];

        foreach (['orders.history', 'orders.billing.index'] as $routeName) {
            foreach ($filterGroups as $filter => $includedOrders) {
                $response = $this->actingAs($customer)
                    ->get(route($routeName, ['status' => $filter]));

                $response->assertOk();
                $response->assertSee('aria-current="page"', false);
                $response->assertSee('Semua');
                $response->assertSee(Order::customerStatusFilterOptions()[$filter]);

                foreach ($includedOrders as $orderKey) {
                    $response->assertSee($orders[$orderKey]->order_number);
                }

                $excludedOrders = array_diff(array_keys($orders), $includedOrders);

                foreach ($excludedOrders as $orderKey) {
                    $response->assertDontSee($orders[$orderKey]->order_number);
                }

                $response->assertDontSee($otherCustomerOrder->order_number);
            }
        }
    }

    public function test_customer_cannot_filter_orders_with_an_unsupported_status(): void
    {
        $customer = User::factory()->create();

        $this->actingAs($customer)
            ->get(route('orders.history', ['status' => 'cancelled']))
            ->assertSessionHasErrors(['status']);

        $this->actingAs($customer)
            ->get(route('orders.billing.index', ['status' => 'cancelled']))
            ->assertSessionHasErrors(['status']);
    }
}
