<?php

namespace Tests\Feature;

use App\Filament\Pages\MonthlyOrderRecap;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class MonthlyOrderRecapTest extends TestCase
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
     * Create a counted order with the given items for the given customer
     *
     * @param  array<int, array{product_name: string, quantity: int}>  $items
     */
    protected function createOrderFor(User $customer, float $total, array $items, array $orderAttributes = []): Order
    {
        $order = Order::factory()->create(array_merge([
            'user_id' => $customer->id,
            'status' => Order::STATUS_PAID,
            'total' => $total,
        ], $orderAttributes));

        foreach ($items as $item) {
            OrderItem::factory()->create([
                'order_id' => $order->id,
                'product_name' => $item['product_name'],
                'quantity' => $item['quantity'],
            ]);
        }

        return $order;
    }

    /**
     * Admin can access the monthly recap page
     */
    public function test_admin_can_access_monthly_recap_page(): void
    {
        $response = $this->actingAs($this->admin)
            ->get(route('filament.admin.pages.monthly-order-recap'));

        $response->assertSuccessful();
        $response->assertSee('Rekap Bulanan Pelanggan');
    }

    /**
     * The recap uses the same native month selector as the dashboard
     */
    public function test_month_filter_uses_dashboard_month_input(): void
    {
        $response = $this->actingAs($this->admin)
            ->get(route('filament.admin.pages.monthly-order-recap'));

        $response->assertSuccessful();
        $response->assertSee('type="month"', false);
        $response->assertSee('wire:model.live="month"', false);
        $response->assertSee('max="'.now()->format('Y-m').'"', false);
    }

    /**
     * Guest is redirected to the admin login
     */
    public function test_guest_is_redirected_to_admin_login(): void
    {
        $response = $this->get(route('filament.admin.pages.monthly-order-recap'));

        $response->assertRedirect();
    }

    /**
     * Non-admin accounts cannot access the admin recap page
     */
    public function test_non_admin_cannot_access_monthly_recap_page(): void
    {
        $customer = User::factory()->create(['role' => User::ROLE_MITRA]);

        $response = $this->actingAs($customer)
            ->get(route('filament.admin.pages.monthly-order-recap'));

        $response->assertForbidden();
    }

    /**
     * The recap shows total pcs, ordered products, and spending per account
     */
    public function test_recap_shows_pcs_products_and_spending_per_account(): void
    {
        $customer = User::factory()->create([
            'name' => 'Budi Santoso',
            'role' => User::ROLE_MITRA,
        ]);

        $this->createOrderFor($customer, 500000, [
            ['product_name' => 'Gamis Premium', 'quantity' => 2],
            ['product_name' => 'Hijab Voal', 'quantity' => 3],
        ]);

        $response = $this->actingAs($this->admin)
            ->get(route('filament.admin.pages.monthly-order-recap'));

        $response->assertSuccessful();
        $response->assertSee('Budi Santoso');
        $response->assertSee('Gamis Premium');
        $response->assertSee('Hijab Voal');
        $response->assertSee('Rp 500.000');
        $response->assertSee('5 pcs');
    }

    /**
     * Orders placed in other months are not part of the recap
     */
    public function test_orders_from_other_months_are_not_included(): void
    {
        $customer = User::factory()->create(['name' => 'Pelanggan Bulan Lalu']);

        $this->createOrderFor($customer, 900000, [
            ['product_name' => 'Produk Bulan Lalu', 'quantity' => 4],
        ], [
            'created_at' => now()->subMonth(),
        ]);

        $response = $this->actingAs($this->admin)
            ->get(route('filament.admin.pages.monthly-order-recap'));

        $response->assertSuccessful();
        $response->assertDontSee('Pelanggan Bulan Lalu');
        $response->assertDontSee('Produk Bulan Lalu');
    }

    /**
     * Pending and cancelled orders are not counted as spending
     */
    public function test_pending_and_cancelled_orders_are_not_counted(): void
    {
        $pendingCustomer = User::factory()->create(['name' => 'Pelanggan Pending']);
        $cancelledCustomer = User::factory()->create(['name' => 'Pelanggan Batal']);

        $this->createOrderFor($pendingCustomer, 100000, [
            ['product_name' => 'Produk Pending', 'quantity' => 1],
        ], ['status' => Order::STATUS_PENDING]);

        $this->createOrderFor($cancelledCustomer, 100000, [
            ['product_name' => 'Produk Batal', 'quantity' => 1],
        ], ['status' => Order::STATUS_CANCELLED]);

        $response = $this->actingAs($this->admin)
            ->get(route('filament.admin.pages.monthly-order-recap'));

        $response->assertSuccessful();
        $response->assertDontSee('Pelanggan Pending');
        $response->assertDontSee('Pelanggan Batal');
        $response->assertSee('Belum ada pesanan tercatat');
    }

    /**
     * Switching the month shows the orders placed in that month
     */
    public function test_switching_month_shows_that_month_orders(): void
    {
        $customer = User::factory()->create(['name' => 'Pelanggan Bulan Lalu']);

        $lastMonthOrder = $this->createOrderFor($customer, 750000, [
            ['product_name' => 'Produk Bulan Lalu', 'quantity' => 6],
        ], ['created_at' => now()->subMonth()]);

        Livewire::actingAs($this->admin)
            ->test(MonthlyOrderRecap::class)
            ->set('month', $lastMonthOrder->created_at->format('Y-m'))
            ->assertSuccessful()
            ->assertSee('Pelanggan Bulan Lalu')
            ->assertSee('Produk Bulan Lalu')
            ->assertSee('Rp 750.000');
    }

    /**
     * Customer search matches partial names without regard to letter case
     */
    public function test_customer_search_filters_recap_by_case_insensitive_name(): void
    {
        $matchingCustomer = User::factory()->create(['name' => 'Budi Santoso']);
        $otherCustomer = User::factory()->create(['name' => 'Siti Aminah']);

        $this->createOrderFor($matchingCustomer, 500000, [
            ['product_name' => 'Produk Budi', 'quantity' => 2],
        ]);
        $this->createOrderFor($otherCustomer, 300000, [
            ['product_name' => 'Produk Siti', 'quantity' => 1],
        ]);

        Livewire::actingAs($this->admin)
            ->test(MonthlyOrderRecap::class)
            ->set('search', 'bUdI')
            ->assertSee('Budi Santoso')
            ->assertSee('Produk Budi')
            ->assertDontSee('Siti Aminah')
            ->assertDontSee('Produk Siti')
            ->assertSee('Rp 800.000');
    }

    /**
     * Customer search shows a dedicated empty state when no name matches
     */
    public function test_customer_search_shows_empty_state_when_no_name_matches(): void
    {
        $customer = User::factory()->create(['name' => 'Budi Santoso']);

        $this->createOrderFor($customer, 500000, [
            ['product_name' => 'Gamis Premium', 'quantity' => 2],
        ]);

        Livewire::actingAs($this->admin)
            ->test(MonthlyOrderRecap::class)
            ->set('search', 'Nama Tidak Ada')
            ->assertSee('Pelanggan Tidak Ditemukan')
            ->assertSee('Rp 500.000')
            ->assertDontSee('Budi Santoso')
            ->assertDontSee('Gamis Premium');
    }

    /**
     * Selecting a future month resets the recap to the current month
     */
    public function test_future_month_selection_falls_back_to_current_month(): void
    {
        Livewire::actingAs($this->admin)
            ->test(MonthlyOrderRecap::class)
            ->set('month', now()->addYear()->format('Y-m'))
            ->assertSet('month', now()->format('Y-m'));
    }

    /**
     * Accounts are listed from the highest spending to the lowest
     */
    public function test_accounts_are_sorted_by_spending_descending(): void
    {
        $small = User::factory()->create(['name' => 'Si Kecil']);
        $big = User::factory()->create(['name' => 'Si Besar']);

        $this->createOrderFor($small, 100000, [
            ['product_name' => 'Produk Kecil', 'quantity' => 1],
        ]);
        $this->createOrderFor($big, 900000, [
            ['product_name' => 'Produk Besar', 'quantity' => 9],
        ]);

        $content = $this->actingAs($this->admin)
            ->get(route('filament.admin.pages.monthly-order-recap'))
            ->assertSuccessful()
            ->getContent();

        $bigPosition = mb_strpos($content, 'Si Besar');
        $smallPosition = mb_strpos($content, 'Si Kecil');

        $this->assertNotFalse($bigPosition);
        $this->assertNotFalse($smallPosition);
        $this->assertLessThan($smallPosition, $bigPosition);
    }

    /**
     * Admin can download the monthly recap PDF for the selected month
     */
    public function test_admin_can_download_monthly_recap_pdf(): void
    {
        $customer = User::factory()->create(['name' => 'Budi Santoso']);

        $this->createOrderFor($customer, 500000, [
            ['product_name' => 'Gamis Premium', 'quantity' => 2],
        ]);

        $month = now()->format('Y-m');

        $response = $this->actingAs($this->admin)
            ->get(route('recap.monthly.pdf', ['month' => $month]));

        $response->assertSuccessful();
        $this->assertEquals('application/pdf', $response->headers->get('content-type'));
        $response->assertDownload('Rekap-Pesanan-Bulanan-'.$month.'.pdf');
    }

    /**
     * Non-admin accounts cannot download the recap PDF
     */
    public function test_pdf_download_is_admin_only(): void
    {
        $customer = User::factory()->create(['role' => User::ROLE_MITRA]);

        $this->actingAs($customer)
            ->get(route('recap.monthly.pdf'))
            ->assertForbidden();
    }

    /**
     * Guests are redirected to the login page
     */
    public function test_guest_cannot_download_monthly_recap_pdf(): void
    {
        $this->get(route('recap.monthly.pdf'))
            ->assertRedirect();
    }

    /**
     * An invalid month parameter falls back to the current month
     */
    public function test_invalid_month_falls_back_to_current_month(): void
    {
        $response = $this->actingAs($this->admin)
            ->get(route('recap.monthly.pdf', ['month' => 'bukan-bulan']));

        $response->assertDownload('Rekap-Pesanan-Bulanan-'.now()->format('Y-m').'.pdf');
    }

    /**
     * Each account card has a per-user PDF download button for the selected month
     */
    public function test_account_card_has_per_user_pdf_button(): void
    {
        $customer = User::factory()->create(['name' => 'Budi Santoso']);
        $order = $this->createOrderFor($customer, 500000, [
            ['product_name' => 'Gamis Premium', 'quantity' => 2],
        ]);

        $response = $this->actingAs($this->admin)
            ->get(route('filament.admin.pages.monthly-order-recap'));

        $response->assertSuccessful();
        $response->assertSee(
            route('recap.monthly.user.pdf', ['user' => $customer->id, 'month' => $order->created_at->format('Y-m')])
        );
    }

    /**
     * Admin can download the per-user monthly recap PDF for the selected month
     */
    public function test_admin_can_download_per_user_recap_pdf(): void
    {
        $customer = User::factory()->create(['name' => 'Budi Santoso']);
        $order = $this->createOrderFor($customer, 500000, [
            ['product_name' => 'Gamis Premium', 'quantity' => 2],
        ], ['created_at' => now()->subMonth()]);

        $month = $order->created_at->format('Y-m');

        $response = $this->actingAs($this->admin)
            ->get(route('recap.monthly.user.pdf', ['user' => $customer, 'month' => $month]));

        $response->assertSuccessful();
        $this->assertEquals('application/pdf', $response->headers->get('content-type'));
        $response->assertDownload('Rekap-Pesanan-budi-santoso-'.$month.'.pdf');
    }

    /**
     * The per-user PDF still works for a month without any orders
     */
    public function test_per_user_pdf_works_for_empty_month(): void
    {
        $customer = User::factory()->create(['name' => 'Tanpa Pesanan']);

        $response = $this->actingAs($this->admin)
            ->get(route('recap.monthly.user.pdf', ['user' => $customer]));

        $response->assertSuccessful();
        $response->assertDownload('Rekap-Pesanan-tanpa-pesanan-'.now()->format('Y-m').'.pdf');
    }

    /**
     * The per-user PDF download is admin only
     */
    public function test_per_user_pdf_is_admin_only(): void
    {
        $customer = User::factory()->create(['role' => User::ROLE_MITRA]);
        $other = User::factory()->create();

        $this->actingAs($customer)
            ->get(route('recap.monthly.user.pdf', ['user' => $other]))
            ->assertForbidden();
    }

    /**
     * Guests are redirected to the login page from the per-user PDF route
     */
    public function test_guest_cannot_download_per_user_pdf(): void
    {
        $customer = User::factory()->create();

        $this->get(route('recap.monthly.user.pdf', ['user' => $customer]))
            ->assertRedirect();
    }
}
