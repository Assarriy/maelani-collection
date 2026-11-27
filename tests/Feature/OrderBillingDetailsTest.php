<?php

namespace Tests\Feature;

use App\Filament\Resources\Orders\Pages\EditOrder;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class OrderBillingDetailsTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_billing_menu_lists_only_their_orders_and_summarizes_order_items(): void
    {
        $customer = User::factory()->create();
        $order = Order::factory()->for($customer)->create([
            'order_number' => 'RGL-20261024-0005',
            'type' => Order::TYPE_PRE_ORDER,
            'status' => Order::STATUS_PROCESSING,
            'total' => 1_000_000,
            'dp_amount' => 200_000,
            'settlement_amount' => 300_000,
            'remaining_amount' => 500_000,
        ]);
        OrderItem::factory()->for($order)->create([
            'product_name' => 'Khimar Aulia',
            'variant_info' => 'Milo - XL',
            'quantity' => 2,
        ]);
        $otherOrder = Order::factory()->create([
            'order_number' => 'RGL-20261024-0006',
        ]);

        $response = $this->actingAs($customer)
            ->get(route('orders.billing.index'));

        $response->assertOk();
        $response->assertSee('RGL-20261024-0005');
        $response->assertSee('Pre-Order');
        $response->assertSee('Khimar Aulia');
        $response->assertSee('Milo - XL');
        $response->assertSee('2 pcs');
        $response->assertSee('Diproduksi / Diproses');
        $response->assertSee('Rp 1.000.000');
        $response->assertSee('DP Masuk');
        $response->assertSee('Rp 200.000');
        $response->assertSee('Pelunasan');
        $response->assertSee('Rp 300.000');
        $response->assertSee('Rp 500.000');
        $response->assertDontSee($otherOrder->order_number);
        $response->assertSee(route('orders.billing.index'));
        $response->assertSee('Riwayat Pesanan');
    }

    public function test_customer_can_view_billing_details_by_order_number(): void
    {
        $customer = User::factory()->create();
        $order = Order::factory()->for($customer)->create([
            'order_number' => 'RGL-20261024-0004',
            'type' => Order::TYPE_PRE_ORDER,
            'status' => Order::STATUS_DP_PAID,
            'total' => 1_000_000,
            'dp_amount' => 250_000,
            'settlement_amount' => 250_000,
            'remaining_amount' => 500_000,
            'billing_notes' => '<b>DP diterima</b>',
        ]);
        OrderItem::factory()->for($order)->create([
            'product_name' => 'Khimar Aulia',
            'unit_price' => 500_000,
            'quantity' => 2,
            'subtotal' => 1_000_000,
        ]);

        $response = $this->actingAs($customer)
            ->get(route('orders.billing', $order->order_number));

        $response->assertOk();
        $response->assertSee('RGL-20261024-0004');
        $response->assertSee('Khimar Aulia');
        $response->assertSee('Sudah DP');
        $response->assertSee('Status Pesanan');
        $response->assertSee('Rp 250.000');
        $response->assertSee('Pelunasan');
        $response->assertSee('Rp 500.000');
        $response->assertSee('&lt;b&gt;DP diterima&lt;/b&gt;', false);
        $response->assertDontSee('<b>DP diterima</b>', false);
    }

    public function test_billing_pages_let_customers_download_their_invoice(): void
    {
        $customer = User::factory()->create();
        $order = Order::factory()->for($customer)->create([
            'order_number' => 'RGL-20261024-0007',
        ]);
        $otherOrder = Order::factory()->create([
            'order_number' => 'RGL-20261024-0008',
        ]);

        $detail = $this->actingAs($customer)
            ->get(route('orders.billing', $order->order_number));

        $detail->assertOk();
        $detail->assertSee('Unduh Invoice');
        $detail->assertSee(route('orders.invoice.pdf', $order->id), false);

        $index = $this->actingAs($customer)->get(route('orders.billing.index'));

        $index->assertOk();
        $index->assertSee('Unduh Invoice');
        $index->assertSee(route('orders.invoice.pdf', $order->id), false);
        $index->assertDontSee(route('orders.invoice.pdf', $otherOrder->id), false);
    }

    public function test_guests_are_redirected_and_customers_cannot_view_another_customers_bill(): void
    {
        $order = Order::factory()->create();

        $this->get(route('orders.billing', $order->order_number))
            ->assertRedirect(route('login'));

        $this->actingAs(User::factory()->create())
            ->get(route('orders.billing', $order->order_number))
            ->assertNotFound();
    }

    public function test_paid_pre_order_bill_shows_no_outstanding_balance_and_processing_status(): void
    {
        $customer = User::factory()->create();
        $order = Order::factory()->for($customer)->create([
            'type' => Order::TYPE_PRE_ORDER,
            'status' => Order::STATUS_PAID,
            'total' => 1_000_000,
            'dp_amount' => 250_000,
            'remaining_amount' => 750_000,
        ]);

        $response = $this->actingAs($customer)
            ->get(route('orders.billing', $order->order_number));

        $response->assertOk();
        $response->assertSee('Status Pesanan');
        $response->assertSee('Lunas');
        $response->assertSee('Rp 0');
    }

    public function test_shipped_order_shows_lunas_and_dikirim(): void
    {
        $customer = User::factory()->create();
        $order = Order::factory()->for($customer)->create([
            'type' => Order::TYPE_PRE_ORDER,
            'status' => Order::STATUS_SHIPPED,
            'total' => 1_000_000,
            'dp_amount' => 250_000,
            'remaining_amount' => 750_000,
        ]);

        $response = $this->actingAs($customer)
            ->get(route('orders.billing', $order->order_number));

        $response->assertOk();
        $response->assertSee('Lunas');
        $response->assertSee('Sedang Dikirim');
        $response->assertSee('Rp 0');
    }

    public function test_admin_order_editor_exposes_billing_status_amounts_and_customer_note(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $order = Order::factory()->create([
            'type' => Order::TYPE_PRE_ORDER,
            'status' => Order::STATUS_DP_PAID,
        ]);

        $response = $this->actingAs($admin)
            ->get(route('filament.admin.resources.orders.edit', ['record' => $order->getKey()]));

        $response->assertOk();
        $response->assertSee('Jumlah DP Diterima');
        $response->assertSee('Jumlah Pelunasan');
        $response->assertSee('Sisa Tagihan');
        $response->assertSee('Catatan Tagihan');
    }

    public function test_admin_can_update_billing_amounts_status_and_customer_note(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $order = Order::factory()->create([
            'type' => Order::TYPE_PRE_ORDER,
            'total' => 1_000_000,
            'dp_amount' => 0,
            'remaining_amount' => 1_000_000,
        ]);

        Livewire::actingAs($admin)
            ->test(EditOrder::class, ['record' => $order->getKey()])
            ->fillForm([
                'status' => Order::STATUS_DP_PAID,
                'dp_amount' => 250_000,
                'settlement_amount' => 300_000,
                'billing_notes' => 'DP sudah diterima.',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('orders', [
            'id' => $order->getKey(),
            'status' => Order::STATUS_DP_PAID,
            'dp_amount' => 250_000,
            'settlement_amount' => 300_000,
            'remaining_amount' => 450_000,
            'billing_notes' => 'DP sudah diterima.',
        ]);
    }

    public function test_admin_can_record_full_payment_as_settlement_without_a_down_payment(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $order = Order::factory()->create([
            'type' => Order::TYPE_PRE_ORDER,
            'total' => 1_000_000,
            'dp_amount' => 0,
            'settlement_amount' => 0,
            'remaining_amount' => 1_000_000,
        ]);

        Livewire::actingAs($admin)
            ->test(EditOrder::class, ['record' => $order->getKey()])
            ->fillForm([
                'status' => Order::STATUS_PAID,
                'dp_amount' => 0,
                'settlement_amount' => 1_000_000,
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('orders', [
            'id' => $order->getKey(),
            'dp_amount' => 0,
            'settlement_amount' => 1_000_000,
            'remaining_amount' => 0,
        ]);
    }

    public function test_admin_cannot_record_payments_above_the_order_total(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $order = Order::factory()->create([
            'type' => Order::TYPE_PRE_ORDER,
            'total' => 1_000_000,
            'dp_amount' => 250_000,
            'settlement_amount' => 0,
            'remaining_amount' => 750_000,
        ]);

        Livewire::actingAs($admin)
            ->test(EditOrder::class, ['record' => $order->getKey()])
            ->fillForm([
                'dp_amount' => 250_000,
                'settlement_amount' => 800_000,
            ])
            ->call('save')
            ->assertHasFormErrors(['settlement_amount']);

        $this->assertDatabaseHas('orders', [
            'id' => $order->getKey(),
            'dp_amount' => 250_000,
            'settlement_amount' => 0,
            'remaining_amount' => 750_000,
        ]);
    }

    public function test_marking_an_order_paid_clears_its_remaining_amount(): void
    {
        $order = Order::factory()->create([
            'type' => Order::TYPE_PRE_ORDER,
            'status' => Order::STATUS_PROCESSING,
            'total' => 1_000_000,
            'dp_amount' => 250_000,
            'remaining_amount' => 750_000,
        ]);

        $order->update(['status' => Order::STATUS_PAID]);

        $this->assertDatabaseHas('orders', [
            'id' => $order->getKey(),
            'remaining_amount' => 0,
        ]);
    }
}
