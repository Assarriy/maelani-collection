<?php

namespace Tests\Feature\Filament\Widgets;

use App\Filament\Widgets\StatsOverview;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class StatsOverviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_dashboard_shows_order_finance_catalog_and_user_summaries(): void
    {
        $this->travelTo('2026-10-26 10:00:00');
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $customer = User::factory()->create(['role' => User::ROLE_MITRA]);

        $orders = [
            [Order::STATUS_PENDING, Order::TYPE_READY_STOCK, 1_000, 0],
            [Order::STATUS_CONFIRMED, Order::TYPE_PRE_ORDER, 2_000, 500],
            [Order::STATUS_DP_PAID, Order::TYPE_PRE_ORDER, 3_000, 1_000],
            [Order::STATUS_PAID, Order::TYPE_READY_STOCK, 4_000, 1_000],
            [Order::STATUS_PROCESSING, Order::TYPE_READY_STOCK, 5_000, 0],
            [Order::STATUS_PROCESSING, Order::TYPE_PRE_ORDER, 6_000, 2_500],
            [Order::STATUS_SHIPPED, Order::TYPE_READY_STOCK, 7_000, 0],
            [Order::STATUS_COMPLETED, Order::TYPE_READY_STOCK, 8_000, 0],
            [Order::STATUS_CANCELLED, Order::TYPE_READY_STOCK, 9_000, 0],
        ];

        foreach ($orders as [$status, $type, $total, $dpAmount]) {
            Order::factory()->for($customer)->create([
                'status' => $status,
                'type' => $type,
                'total' => $total,
                'dp_amount' => $dpAmount,
                'remaining_amount' => max($total - $dpAmount, 0),
                'created_at' => '2026-10-10 12:00:00',
            ]);
        }

        Product::factory()->count(2)->create(['type' => Product::TYPE_READY_STOCK]);
        Product::factory()->count(3)->create(['type' => Product::TYPE_PRE_ORDER]);
        User::factory()->count(2)->create(['role' => User::ROLE_MITRA]);
        User::factory()->count(3)->create(['role' => User::ROLE_RESELLER]);
        User::factory()->count(4)->create(['role' => User::ROLE_SUB_AGEN]);
        User::factory()->count(5)->create(['role' => User::ROLE_AGEN]);
        User::factory()->create(['role' => User::ROLE_ADMIN]);

        Livewire::actingAs($admin)
            ->test(StatsOverview::class)
            ->assertSee('Pesanan Perlu Diproses')
            ->assertSee('4 Pesanan')
            ->assertSee('Pesanan Telah Diproses')
            ->assertSee('3 Pesanan')
            ->assertSee('Pesanan Selesai')
            ->assertSee('1 Pesanan')
            ->assertSee('Omset Sudah Dibayar')
            ->assertSee('Rp 28.000')
            ->assertSee('Omset Tertahan')
            ->assertSee('Rp 8.000')
            ->assertSee('Produk Ready Stock')
            ->assertSee('2 Produk')
            ->assertSee('Produk Pre-Order')
            ->assertSee('3 Produk')
            ->assertSee('Mitra')
            ->assertSee('3 Pengguna')
            ->assertSee('Reseller')
            ->assertSee('Sub Agen')
            ->assertSee('4 Pengguna')
            ->assertSee('Agen')
            ->assertSee('5 Pengguna')
            ->assertSee('Admin')
            ->assertSee('2 Akun')
            ->assertSee('Periode Transaksi')
            ->assertSee('Per Bulan')
            ->assertSee('Per Kuartal')
            ->assertSee('Per Tahun')
            ->assertSee('wire:model.live="selectedMonth"', false);
    }

    public function test_admin_dashboard_shows_sold_product_quantity_summary_by_product_type(): void
    {
        $this->travelTo('2026-10-26 10:00:00');
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $customer = User::factory()->create(['role' => User::ROLE_MITRA]);

        $readyStockProduct = Product::factory()->create(['type' => Product::TYPE_READY_STOCK]);
        $preOrderProduct = Product::factory()->create(['type' => Product::TYPE_PRE_ORDER]);

        $readyStockOrder = Order::factory()->for($customer)->create([
            'type' => Order::TYPE_READY_STOCK,
            'status' => Order::STATUS_PAID,
            'created_at' => '2026-10-10 12:00:00',
        ]);
        OrderItem::factory()->create([
            'order_id' => $readyStockOrder->id,
            'product_id' => $readyStockProduct->id,
            'quantity' => 3,
        ]);

        $preOrder = Order::factory()->for($customer)->create([
            'type' => Order::TYPE_PRE_ORDER,
            'status' => Order::STATUS_CONFIRMED,
            'created_at' => '2026-10-11 12:00:00',
        ]);
        OrderItem::factory()->create([
            'order_id' => $preOrder->id,
            'product_id' => $preOrderProduct->id,
            'quantity' => 5,
        ]);

        $cancelledOrder = Order::factory()->for($customer)->create([
            'type' => Order::TYPE_READY_STOCK,
            'status' => Order::STATUS_CANCELLED,
            'created_at' => '2026-10-12 12:00:00',
        ]);
        OrderItem::factory()->create([
            'order_id' => $cancelledOrder->id,
            'product_id' => $readyStockProduct->id,
            'quantity' => 7,
        ]);

        $previousMonthOrder = Order::factory()->for($customer)->create([
            'type' => Order::TYPE_READY_STOCK,
            'status' => Order::STATUS_COMPLETED,
            'created_at' => '2026-09-15 12:00:00',
        ]);
        OrderItem::factory()->create([
            'order_id' => $previousMonthOrder->id,
            'product_id' => $readyStockProduct->id,
            'quantity' => 2,
        ]);

        Livewire::actingAs($admin)
            ->test(StatsOverview::class)
            ->assertSee('Ringkasan Produk Terjual')
            ->assertSee('Produk Ready Stock Terjual')
            ->assertSee('3 Pcs')
            ->assertSee('Produk Pre-Order Terjual')
            ->assertSee('5 Pcs')
            ->assertSee('Total Produk Terjual')
            ->assertSee('8 Pcs')
            ->set('selectedMonth', '2026-09')
            ->assertSee('2 Pcs')
            ->assertSee('0 Pcs')
            ->set('selectedMonth', '2026-10')
            ->assertSee('8 Pcs');
    }

    public function test_month_filter_updates_order_summaries_without_filtering_current_catalog_and_users(): void
    {
        $this->travelTo('2026-10-26 10:00:00');
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $customer = User::factory()->create(['role' => User::ROLE_MITRA]);
        Order::factory()->for($customer)->create([
            'status' => Order::STATUS_COMPLETED,
            'total' => 250_000,
            'created_at' => '2026-09-15 12:00:00',
        ]);
        Order::factory()->for($customer)->create([
            'status' => Order::STATUS_PENDING,
            'total' => 100_000,
            'remaining_amount' => 100_000,
            'created_at' => '2026-10-15 12:00:00',
        ]);
        Product::factory()->create(['type' => Product::TYPE_READY_STOCK]);

        Livewire::actingAs($admin)
            ->test(StatsOverview::class)
            ->assertSee('1 Pesanan')
            ->assertSee('Rp 100.000')
            ->set('selectedMonth', '2026-09')
            ->assertSee('Rp 250.000')
            ->assertDontSee('Rp 100.000')
            ->assertSee('1 Produk');
    }

    public function test_admin_dashboard_displays_current_month_order_filter_by_default(): void
    {
        $this->travelTo('2026-10-26 10:00:00');
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        Livewire::actingAs($admin)
            ->test(StatsOverview::class)
            ->assertSet('selectedMonth', '2026-10')
            ->assertSee('value="2026-10"', false);
    }

    public function test_invalid_or_future_month_selection_falls_back_to_the_current_month(): void
    {
        $this->travelTo('2026-10-26 10:00:00');
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        Livewire::actingAs($admin)
            ->test(StatsOverview::class)
            ->set('selectedMonth', 'not-a-month')
            ->assertSet('selectedMonth', '2026-10')
            ->set('selectedMonth', '2026-11')
            ->assertSet('selectedMonth', '2026-10');
    }

    public function test_quarter_filter_includes_orders_from_the_selected_quarter_only(): void
    {
        $this->travelTo('2026-11-13 10:00:00');
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $customer = User::factory()->create(['role' => User::ROLE_MITRA]);

        foreach ([
            ['2026-07-01 00:00:00', 1_000],
            ['2026-09-30 23:59:59', 2_000],
            ['2026-10-01 00:00:00', 3_000],
            ['2025-12-31 23:59:59', 4_000],
        ] as [$createdAt, $total]) {
            Order::factory()->for($customer)->create([
                'status' => Order::STATUS_COMPLETED,
                'total' => $total,
                'created_at' => $createdAt,
            ]);
        }

        Livewire::actingAs($admin)
            ->test(StatsOverview::class)
            ->set('periodType', 'quarter')
            ->set('selectedYear', '2026')
            ->set('selectedQuarter', '3')
            ->assertSee('Per Kuartal')
            ->assertSee('value="3"', false)
            ->assertSee('Rp 3.000')
            ->assertDontSee('Rp 7.000');
    }

    public function test_year_filter_includes_orders_from_the_selected_year_only(): void
    {
        $this->travelTo('2026-11-13 10:00:00');
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $customer = User::factory()->create(['role' => User::ROLE_MITRA]);

        Order::factory()->for($customer)->create([
            'status' => Order::STATUS_COMPLETED,
            'total' => 250_000,
            'created_at' => '2025-12-31 23:59:59',
        ]);
        Order::factory()->for($customer)->create([
            'status' => Order::STATUS_COMPLETED,
            'total' => 100_000,
            'created_at' => '2026-01-01 00:00:00',
        ]);

        Livewire::actingAs($admin)
            ->test(StatsOverview::class)
            ->set('periodType', 'year')
            ->set('selectedYear', '2025')
            ->assertSet('selectedYear', '2025')
            ->assertSee('Rp 250.000')
            ->assertDontSee('Rp 100.000');
    }

    public function test_invalid_period_selection_falls_back_to_a_valid_current_period(): void
    {
        $this->travelTo('2026-08-13 10:00:00');
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        Livewire::actingAs($admin)
            ->test(StatsOverview::class)
            ->set('periodType', 'invalid')
            ->assertSet('periodType', 'month')
            ->set('periodType', 'quarter')
            ->set('selectedYear', '2026')
            ->set('selectedQuarter', '4')
            ->assertSet('selectedQuarter', '3')
            ->set('selectedQuarter', 'invalid')
            ->assertSet('selectedQuarter', '3')
            ->set('selectedYear', '2027')
            ->assertSet('selectedYear', '2026')
            ->set('periodType', 'year')
            ->set('selectedYear', 'not-a-year')
            ->assertSet('selectedYear', '2026');
    }
}
