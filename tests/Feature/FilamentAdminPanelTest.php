<?php

namespace Tests\Feature;

use App\Filament\Pages\ManageSettings;
use App\Filament\Pages\PreOrderRecap;
use App\Filament\Resources\Categories\Pages\ListCategories;
use App\Filament\Resources\Events\Pages\ListEvents;
use App\Filament\Resources\Orders\Pages\ListOrders;
use App\Filament\Resources\Products\Pages\ListProducts;
use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Models\Category;
use App\Models\Event;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class FilamentAdminPanelTest extends TestCase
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
     * Admin can view dashboard
     */
    public function test_admin_can_access_dashboard(): void
    {
        $response = $this->actingAs($this->admin)->get(route('filament.admin.pages.dashboard'));
        $response->assertSuccessful();
    }

    /**
     * Admin can view user edit page (checks UserForm and Section component)
     */
    public function test_admin_can_access_user_edit_page(): void
    {
        $targetUser = User::factory()->create([
            'role' => User::ROLE_MITRA,
        ]);

        $response = $this->actingAs($this->admin)
            ->get(route('filament.admin.resources.users.edit', ['record' => $targetUser->id]));

        $response->assertSuccessful();
    }

    /**
     * Admin can view product edit page (checks ProductForm, Tabs and Tab components)
     */
    public function test_admin_can_access_product_edit_page(): void
    {
        $category = Category::create([
            'name' => 'Khimar',
            'slug' => 'khimar',
        ]);

        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Khimar Syari Aulia',
            'slug' => 'khimar-syari-aulia',
            'base_price' => 125000,
            'type' => Product::TYPE_READY_STOCK,
        ]);
        ProductVariant::factory()->create([
            'product_id' => $product->id,
            'color' => 'Nude',
            'size' => 'Standard',
        ]);

        $response = $this->actingAs($this->admin)
            ->get(route('filament.admin.resources.products.edit', ['record' => $product->id]));

        $response->assertSuccessful();
        $response->assertSee('Best Price / Harga Normal');
        $response->assertSee('Harga Mitra');
        $response->assertSee('Harga Grosir (min. 5 pcs)');
        $response->assertSee('Harga Partai (min. 20 pcs)');
    }

    /**
     * Admin can view order edit page (checks OrderForm and Section component)
     */
    public function test_admin_can_access_order_edit_page(): void
    {
        $buyer = User::factory()->create(['role' => User::ROLE_PELANGGAN]);

        $order = Order::create([
            'order_number' => 'ORD-TEST-001',
            'user_id' => $buyer->id,
            'customer_name' => $buyer->name,
            'customer_phone' => $buyer->phone ?: '081234567890',
            'customer_address' => 'Jl. Test No. 1',
            'user_role' => $buyer->role,
            'type' => Order::TYPE_READY_STOCK,
            'status' => Order::STATUS_PENDING,
            'subtotal' => 100000,
            'discount_percentage' => 10.0,
            'discount_amount' => 10000,
            'total' => 90000,
        ]);

        $response = $this->actingAs($this->admin)
            ->get(route('filament.admin.resources.orders.edit', ['record' => $order->id]));

        $response->assertSuccessful();
    }

    /**
     * Admin can view category edit page
     */
    public function test_admin_can_access_category_edit_page(): void
    {
        $category = Category::create([
            'name' => 'Pashmina',
            'slug' => 'pashmina',
        ]);

        $response = $this->actingAs($this->admin)
            ->get(route('filament.admin.resources.categories.edit', ['record' => $category->id]));

        $response->assertSuccessful();
    }

    /**
     * Admin can view event edit page (checks EventResource and relation manager)
     */
    public function test_admin_can_access_event_edit_page(): void
    {
        $event = Event::factory()->create([
            'name' => 'Flash Sale 10.10',
        ]);

        $response = $this->actingAs($this->admin)
            ->get(route('filament.admin.resources.events.edit', ['record' => $event->id]));

        $response->assertSuccessful();
    }

    /**
     * Admin can view settings page (checks ManageSettings and Section component)
     */
    public function test_admin_can_access_manage_settings_page(): void
    {
        $response = $this->actingAs($this->admin)
            ->get(route('filament.admin.pages.manage-settings'));

        $response->assertSuccessful();
    }

    /**
     * Admin can view pre-order recap page
     */
    public function test_admin_can_access_pre_order_recap_page(): void
    {
        $product = Product::factory()->create([
            'name' => 'Mukena Rekap Tes',
            'type' => Product::TYPE_PRE_ORDER,
        ]);
        $variant = ProductVariant::factory()->for($product)->create([
            'color' => 'Dusty Pink',
            'size' => 'M',
        ]);
        $order = Order::factory()->create([
            'type' => Order::TYPE_PRE_ORDER,
        ]);
        OrderItem::factory()->for($order)->create([
            'product_id' => $product->id,
            'product_variant_id' => $variant->id,
            'quantity' => 2,
            'subtotal' => 400000,
        ]);

        $response = $this->actingAs($this->admin)
            ->get(route('filament.admin.pages.pre-order-recap'));

        $response->assertSuccessful()
            ->assertSee('Mukena Rekap Tes')
            ->assertSee('Rincian variasi dan pesanan')
            ->assertSee('Dusty Pink')
            ->assertSee('2 pcs dipesan')
            ->assertSee('M');
    }

    public function test_admin_can_search_pre_order_recap_by_case_insensitive_product_name(): void
    {
        Product::factory()->create([
            'name' => 'Mukena Zulaika',
            'type' => Product::TYPE_PRE_ORDER,
        ]);
        Product::factory()->create([
            'name' => 'Dress Marwah',
            'type' => Product::TYPE_PRE_ORDER,
        ]);

        $component = Livewire::actingAs($this->admin)
            ->test(PreOrderRecap::class)
            ->set('search', 'zULaI');

        $component
            ->assertSee('Mukena Zulaika')
            ->assertDontSee('Dress Marwah');
    }

    public function test_admin_sees_empty_state_when_pre_order_product_search_has_no_match(): void
    {
        Product::factory()->create([
            'name' => 'Mukena Zulaika',
            'type' => Product::TYPE_PRE_ORDER,
        ]);

        $component = Livewire::actingAs($this->admin)
            ->test(PreOrderRecap::class)
            ->set('search', 'Produk Tidak Ada');

        $component
            ->assertSee('Produk tidak ditemukan')
            ->assertDontSee('Mukena Zulaika');
    }

    /**
     * Non-admin users cannot access the Filament admin panel
     */
    public function test_non_admin_cannot_access_filament_panel(): void
    {
        $mitra = User::factory()->create(['role' => User::ROLE_MITRA]);

        $response = $this->actingAs($mitra)
            ->get(route('filament.admin.pages.dashboard'));

        $response->assertForbidden();
    }

    public function test_owner_can_access_dashboard_and_read_only_resource_lists(): void
    {
        $owner = User::factory()->create(['role' => User::ROLE_OWNER]);

        $this->actingAs($owner)
            ->get(route('filament.admin.pages.dashboard'))
            ->assertSuccessful();

        $this->actingAs($owner)
            ->get(route('filament.admin.resources.users.index'))
            ->assertSuccessful();

        $this->actingAs($owner)
            ->get(route('filament.admin.pages.manage-settings'))
            ->assertSuccessful();
    }

    public function test_owner_cannot_access_resource_create_or_edit_pages(): void
    {
        $owner = User::factory()->create(['role' => User::ROLE_OWNER]);
        $targetUser = User::factory()->create(['role' => User::ROLE_MITRA]);

        $this->actingAs($owner)
            ->get(route('filament.admin.resources.users.create'))
            ->assertForbidden();

        $this->actingAs($owner)
            ->get(route('filament.admin.resources.users.edit', ['record' => $targetUser->id]))
            ->assertForbidden();
    }

    public function test_owner_does_not_see_create_update_or_delete_actions_in_resource_lists(): void
    {
        $owner = User::factory()->create(['role' => User::ROLE_OWNER]);
        $category = Category::factory()->create();
        $product = Product::factory()->for($category)->create();
        $event = Event::factory()->create();
        $order = Order::factory()->create();
        $customer = User::factory()->create(['role' => User::ROLE_MITRA]);

        Livewire::actingAs($owner)
            ->test(ListCategories::class)
            ->assertActionHidden('create')
            ->assertTableActionHidden('edit', $category)
            ->assertTableActionHidden('delete', $category)
            ->assertTableBulkActionHidden('delete');

        Livewire::actingAs($owner)
            ->test(ListProducts::class)
            ->assertActionHidden('create')
            ->assertTableActionHidden('edit', $product)
            ->assertTableActionHidden('delete', $product)
            ->assertTableBulkActionHidden('delete');

        Livewire::actingAs($owner)
            ->test(ListEvents::class)
            ->assertActionHidden('create')
            ->assertTableActionHidden('edit', $event)
            ->assertTableActionHidden('delete', $event)
            ->assertTableBulkActionHidden('delete');

        Livewire::actingAs($owner)
            ->test(ListOrders::class)
            ->assertActionHidden('create')
            ->assertTableActionHidden('edit', $order)
            ->assertTableBulkActionHidden('delete');

        Livewire::actingAs($owner)
            ->test(ListUsers::class)
            ->assertActionHidden('create')
            ->assertTableActionHidden('edit', $customer)
            ->assertTableBulkActionHidden('delete');

        Livewire::actingAs($this->admin)
            ->test(ListCategories::class)
            ->assertActionVisible('create')
            ->assertTableActionVisible('edit', $category)
            ->assertTableActionVisible('delete', $category)
            ->assertTableBulkActionVisible('delete');
    }

    public function test_owner_cannot_save_store_settings(): void
    {
        $owner = User::factory()->create(['role' => User::ROLE_OWNER]);

        Livewire::actingAs($owner)
            ->test(ManageSettings::class)
            ->call('save')
            ->assertForbidden();
    }

    public function test_admin_can_create_an_owner_account(): void
    {
        Livewire::actingAs($this->admin)
            ->test(CreateUser::class)
            ->fillForm([
                'name' => 'Business Owner',
                'email' => 'owner@example.test',
                'password' => 'secure-owner-password',
                'phone' => '081234567890',
                'role' => User::ROLE_OWNER,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('users', [
            'email' => 'owner@example.test',
            'role' => User::ROLE_OWNER,
        ]);
    }
}
