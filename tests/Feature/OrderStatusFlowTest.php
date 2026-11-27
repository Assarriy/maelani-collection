<?php

namespace Tests\Feature;

use App\Filament\Resources\Orders\Pages\ListOrders;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class OrderStatusFlowTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'phone' => '081249781394',
        ]);
    }

    /**
     * Ready stock flow: Menunggu Konfirmasi -> Menunggu Pembayaran -> Lunas
     * -> Diproses -> Dikirim -> Selesai
     */
    public function test_ready_stock_status_transitions_follow_the_workflow(): void
    {
        $order = Order::factory()->create([
            'type' => Order::TYPE_READY_STOCK,
            'status' => Order::STATUS_PENDING,
        ]);

        $this->assertSame(
            [Order::STATUS_CONFIRMED => 'Konfirmasi Pesanan'],
            $order->availableStatusTransitions()
        );

        $order->update(['status' => Order::STATUS_CONFIRMED]);
        $this->assertSame(
            [Order::STATUS_PAID => 'Tandai Sudah Dibayar'],
            $order->fresh()->availableStatusTransitions()
        );

        $order->update(['status' => Order::STATUS_PAID]);
        $this->assertSame(
            [Order::STATUS_PROCESSING => 'Mulai Diproses'],
            $order->fresh()->availableStatusTransitions()
        );

        $order->update(['status' => Order::STATUS_PROCESSING]);
        $this->assertSame(
            [Order::STATUS_SHIPPED => 'Kirim Pesanan'],
            $order->fresh()->availableStatusTransitions()
        );

        $order->update(['status' => Order::STATUS_SHIPPED]);
        $this->assertSame(
            [Order::STATUS_COMPLETED => 'Tandai Selesai'],
            $order->fresh()->availableStatusTransitions()
        );

        $this->assertSame(
            [],
            Order::factory()->create(['status' => Order::STATUS_COMPLETED])->availableStatusTransitions()
        );
    }

    /**
     * Pre-Order flow: Menunggu Konfirmasi -> Sudah DP -> Diproses
     * -> Pelunasan (Lunas) -> Dikirim -> Selesai
     */
    public function test_pre_order_flow_processes_order_before_full_payment(): void
    {
        $order = Order::factory()->create([
            'type' => Order::TYPE_PRE_ORDER,
            'status' => Order::STATUS_PENDING,
        ]);

        $this->assertSame(
            [Order::STATUS_CONFIRMED => 'Konfirmasi Pesanan'],
            $order->availableStatusTransitions()
        );

        $order->update(['status' => Order::STATUS_CONFIRMED]);
        $this->assertSame(
            [Order::STATUS_DP_PAID => 'Tandai Sudah DP'],
            $order->fresh()->availableStatusTransitions()
        );

        $order->update(['status' => Order::STATUS_DP_PAID]);
        $this->assertSame(
            [Order::STATUS_PROCESSING => 'Mulai Diproses'],
            $order->fresh()->availableStatusTransitions()
        );

        $order->update(['status' => Order::STATUS_PROCESSING]);
        $this->assertSame(
            [Order::STATUS_PAID => 'Tandai Pelunasan'],
            $order->fresh()->availableStatusTransitions()
        );

        $order->update(['status' => Order::STATUS_PAID]);
        $this->assertSame(
            [Order::STATUS_SHIPPED => 'Kirim Pesanan'],
            $order->fresh()->availableStatusTransitions()
        );

        $order->update(['status' => Order::STATUS_SHIPPED]);
        $this->assertSame(
            [Order::STATUS_COMPLETED => 'Tandai Selesai'],
            $order->fresh()->availableStatusTransitions()
        );
    }

    /**
     * Cancel button visibility depends on the current status
     */
    public function test_only_orders_that_have_not_shipped_can_be_cancelled(): void
    {
        $cancelableStatuses = [
            Order::STATUS_PENDING,
            Order::STATUS_CONFIRMED,
            Order::STATUS_DP_PAID,
            Order::STATUS_PAID,
            Order::STATUS_PROCESSING,
        ];

        foreach ($cancelableStatuses as $status) {
            $order = Order::factory()->create(['status' => $status]);
            $this->assertTrue($order->canBeCancelled(), "Status [{$status}] should be cancelable.");
        }

        foreach ([Order::STATUS_SHIPPED, Order::STATUS_COMPLETED, Order::STATUS_CANCELLED] as $status) {
            $order = Order::factory()->create(['status' => $status]);
            $this->assertFalse($order->canBeCancelled(), "Status [{$status}] should not be cancelable.");
        }
    }

    /**
     * Admin orders list shows the quick step button for the current status
     */
    public function test_admin_orders_page_shows_step_button_for_pending_order(): void
    {
        Order::factory()->create(['status' => Order::STATUS_PENDING]);

        $response = $this->actingAs($this->admin)->get(route('filament.admin.resources.orders.index'));

        $response->assertSuccessful();
        $response->assertSee('Konfirmasi Pesanan');
        $response->assertDontSee('Mulai Diproses');
    }

    public function test_admin_can_bulk_confirm_selected_pending_orders_without_changing_other_statuses(): void
    {
        $readyStockOrder = Order::factory()->create([
            'type' => Order::TYPE_READY_STOCK,
            'status' => Order::STATUS_PENDING,
            'reconfirmed_at' => now(),
            'reconfirm_note' => 'Pembayaran sudah dikirim',
        ]);
        $preOrder = Order::factory()->create([
            'type' => Order::TYPE_PRE_ORDER,
            'status' => Order::STATUS_PENDING,
        ]);
        $confirmedOrder = Order::factory()->create([
            'status' => Order::STATUS_CONFIRMED,
        ]);
        $cancelledOrder = Order::factory()->create([
            'status' => Order::STATUS_CANCELLED,
        ]);

        Livewire::actingAs($this->admin)
            ->test(ListOrders::class)
            ->mountTableBulkAction('confirm_pending_orders', [
                $readyStockOrder,
                $preOrder,
                $confirmedOrder,
                $cancelledOrder,
            ])
            ->assertTableBulkActionMounted('confirm_pending_orders')
            ->callMountedTableBulkAction()
            ->assertNotified();

        $this->assertSame(Order::STATUS_CONFIRMED, $readyStockOrder->fresh()->status);
        $this->assertNull($readyStockOrder->fresh()->reconfirmed_at);
        $this->assertNull($readyStockOrder->fresh()->reconfirm_note);
        $this->assertSame(Order::STATUS_CONFIRMED, $preOrder->fresh()->status);
        $this->assertSame(Order::STATUS_CONFIRMED, $confirmedOrder->fresh()->status);
        $this->assertSame(Order::STATUS_CANCELLED, $cancelledOrder->fresh()->status);
    }

    /**
     * Admin orders list shows only the DP button for a pre-order awaiting
     * payment; full payment happens after production
     */
    public function test_admin_orders_page_shows_dp_button_for_pre_order_awaiting_payment(): void
    {
        Order::factory()->create([
            'type' => Order::TYPE_PRE_ORDER,
            'status' => Order::STATUS_CONFIRMED,
        ]);

        $response = $this->actingAs($this->admin)->get(route('filament.admin.resources.orders.index'));

        $response->assertSuccessful();
        $response->assertSee('Tandai Sudah DP');
        $response->assertDontSee('Tandai Lunas');
        $response->assertDontSee('Tandai Sudah Dibayar');
    }

    /**
     * Admin orders list shows the full-payment button while a pre-order is
     * being produced
     */
    public function test_admin_orders_page_shows_pelunasan_button_for_pre_order_being_processed(): void
    {
        Order::factory()->create([
            'type' => Order::TYPE_PRE_ORDER,
            'status' => Order::STATUS_PROCESSING,
        ]);

        $response = $this->actingAs($this->admin)->get(route('filament.admin.resources.orders.index'));

        $response->assertSuccessful();
        $response->assertSee('Tandai Pelunasan');
        $response->assertDontSee('Kirim Pesanan');
    }

    /**
     * Admin orders list hides the next-step button once the order is shipped
     */
    public function test_admin_orders_page_hides_shipping_step_after_order_is_shipped(): void
    {
        Order::factory()->create(['status' => Order::STATUS_SHIPPED]);

        $response = $this->actingAs($this->admin)->get(route('filament.admin.resources.orders.index'));

        $response->assertSuccessful();
        $response->assertSee('Tandai Selesai');
        $response->assertDontSee('Kirim Pesanan');
        $response->assertDontSee('Konfirmasi Pesanan');
    }

    /**
     * Admin sees the customer re-confirmation indicator on the status column
     */
    public function test_admin_orders_page_shows_reconfirmation_indicator(): void
    {
        Order::factory()->create([
            'status' => Order::STATUS_PENDING,
            'reconfirmed_at' => now(),
            'reconfirm_note' => 'Saya sudah transfer tadi pagi',
        ]);

        $response = $this->actingAs($this->admin)->get(route('filament.admin.resources.orders.index'));

        $response->assertSuccessful();
        $response->assertSee('Konfirmasi ulang:');
        $response->assertSee('Saya sudah transfer tadi pagi');
    }

    /**
     * The indicator is cleared as soon as an admin updates the status
     */
    public function test_updating_status_clears_reconfirmation_indicator(): void
    {
        $order = Order::factory()->create([
            'status' => Order::STATUS_PENDING,
            'reconfirmed_at' => now(),
            'reconfirm_note' => 'Tolong dicek ya admin',
        ]);

        $order->update(['status' => Order::STATUS_CONFIRMED]);

        $order->refresh();
        $this->assertNull($order->reconfirmed_at);
        $this->assertNull($order->reconfirm_note);
    }

    /**
     * A re-confirmation request itself does not clear the indicator
     */
    public function test_saving_reconfirmation_without_status_change_keeps_indicator(): void
    {
        $order = Order::factory()->create(['status' => Order::STATUS_PENDING]);

        $order->update([
            'reconfirmed_at' => now(),
            'reconfirm_note' => 'Bukti transfer menyusul',
        ]);

        $this->assertNotNull($order->fresh()->reconfirmed_at);
    }
}
