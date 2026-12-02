<?php

namespace Tests\Feature;

use App\Filament\Resources\Products\Pages\CreateProduct;
use App\Models\CartItem;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PreOrderMinimumDpTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_must_enter_a_minimum_dp_percentage_for_preorder_products(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $category = Category::factory()->create();

        Livewire::actingAs($admin)
            ->test(CreateProduct::class)
            ->fillForm([
                'category_id' => $category->id,
                'name' => 'Khimar Pre Order',
                'slug' => 'khimar-pre-order',
                'type' => 'pre_order',
                'pre_order_close_at' => now()->addDays(5)->format('Y-m-d H:i:s'),
                'base_price' => 200000,
                'weight_grams' => 300,
                'is_active' => true,
                'variants' => [],
                'images' => [],
            ])
            ->call('create')
            ->assertHasFormErrors(['minimum_dp_percentage']);

        $this->assertDatabaseMissing('products', ['slug' => 'khimar-pre-order']);
    }

    public function test_admin_can_save_minimum_dp_percentage_for_preorder_products(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $category = Category::factory()->create();

        Livewire::actingAs($admin)
            ->test(CreateProduct::class)
            ->fillForm([
                'category_id' => $category->id,
                'name' => 'Khimar Pre Order',
                'slug' => 'khimar-pre-order',
                'type' => 'pre_order',
                'pre_order_close_at' => now()->addDays(5)->format('Y-m-d H:i:s'),
                'minimum_dp_percentage' => 40,
                'base_price' => 200000,
                'weight_grams' => 300,
                'is_active' => true,
                'variants' => [],
                'images' => [],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('products', [
            'slug' => 'khimar-pre-order',
            'minimum_dp_percentage' => 40,
        ]);
    }

    public function test_admin_cannot_set_a_minimum_dp_percentage_above_one_hundred(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $category = Category::factory()->create();

        Livewire::actingAs($admin)
            ->test(CreateProduct::class)
            ->fillForm([
                'category_id' => $category->id,
                'name' => 'Khimar Pre Order',
                'slug' => 'khimar-pre-order',
                'type' => 'pre_order',
                'pre_order_close_at' => now()->addDays(5)->format('Y-m-d H:i:s'),
                'minimum_dp_percentage' => 101,
                'base_price' => 200000,
                'weight_grams' => 300,
                'is_active' => true,
                'variants' => [],
                'images' => [],
            ])
            ->call('create')
            ->assertHasFormErrors(['minimum_dp_percentage']);

        $this->assertDatabaseMissing('products', ['slug' => 'khimar-pre-order']);
    }

    public function test_checkout_snapshots_original_price_and_minimum_dp_percentage_for_preorder_items(): void
    {
        $agent = User::factory()->create([
            'role' => User::ROLE_PELANGGAN,
            'phone' => '081234567890',
        ]);
        $product = Product::factory()->create([
            'type' => Product::TYPE_PRE_ORDER,
            'base_price' => 200000,
            'minimum_dp_percentage' => 40,
            'is_active' => true,
        ]);
        $cartItem = CartItem::factory()->create([
            'user_id' => $agent->id,
            'product_id' => $product->id,
            'quantity' => 1,
        ]);

        $this->actingAs($agent)->post(route('cart.checkout'), [
            'customer_name' => $agent->name,
            'customer_phone' => $agent->phone,
            'customer_address' => 'Jl. Melati No. 1, Bandung',
            'courier' => 'jnt',
            'items' => [$cartItem->id],
        ]);

        $order = Order::firstOrFail();
        $orderItem = $order->items()->firstOrFail();

        $this->assertSame('200000.00', $orderItem->original_unit_price);
        $this->assertSame('200000.00', $orderItem->unit_price);
        $this->assertSame('40.00', $orderItem->minimum_dp_percentage);

        $product->update(['minimum_dp_percentage' => 75]);

        $this->assertSame(80000.0, $order->fresh()->getMinimumDpAmount());
        $this->assertSame(40.0, $order->fresh()->getMinimumDpPercentage());
    }

    public function test_invoice_displays_original_item_prices_discount_and_minimum_dp_for_each_preorder_item(): void
    {
        $buyer = User::factory()->create(['role' => User::ROLE_PELANGGAN]);
        $order = Order::factory()->for($buyer)->create([
            'order_number' => 'RGL-INVOICE-DP-001',
            'type' => Order::TYPE_PRE_ORDER,
            'status' => Order::STATUS_DP_PAID,
            'subtotal' => 1000000,
            'discount_percentage' => 30,
            'discount_amount' => 500000,
            'total' => 500000,
            'dp_amount' => 150000,
            'remaining_amount' => 350000,
        ]);
        OrderItem::factory()->for($order)->create([
            'product_name' => 'Produk PO 50 Persen',
            'unit_price' => 100000,
            'original_unit_price' => 200000,
            'minimum_dp_percentage' => 50,
            'quantity' => 2,
            'subtotal' => 200000,
        ]);
        OrderItem::factory()->for($order)->create([
            'product_name' => 'Produk PO 30 Persen',
            'unit_price' => 300000,
            'original_unit_price' => 600000,
            'minimum_dp_percentage' => 30,
            'quantity' => 1,
            'subtotal' => 300000,
        ]);
        $order->load(['items.product', 'items.productVariant', 'user', 'shipments.items.orderItem']);

        $html = view('pdf.invoice', [
            'order' => $order,
            'minimumDpAmount' => $order->getMinimumDpAmount(),
            'minimumDpPercentage' => $order->getMinimumDpPercentage(),
            'logoDataUri' => 'data:image/png;base64,'.base64_encode(file_get_contents(public_path('images/logo.png'))),
            'storeName' => 'Ragella',
            'storeTagline' => 'Test',
            'whatsapp' => '081234567890',
            'bankInfo' => 'BCA',
            'address' => 'Jakarta',
        ])->render();

        $this->assertStringContainsString('class="logo" src="data:image/png;base64,', $html);
        $this->assertStringContainsString('class="invoice-label">INVOICE</div>', $html);
        $this->assertStringContainsString('Rincian Produk', $html);
        $this->assertStringContainsString('Rp 200.000', $html);
        $this->assertStringContainsString('Rp 400.000', $html);
        $this->assertStringContainsString('Rp 600.000', $html);
        $this->assertStringContainsString('Rp 1.000.000', $html);
        $this->assertStringContainsString('- Rp 500.000', $html);
        $this->assertStringContainsString('Rp 500.000</strong>', $html);
        $this->assertStringContainsString('Minimal DP (38%):', $html);
        $this->assertStringContainsString('Rp 190.000', $html);
        $this->assertStringContainsString('Status Tagihan:', $html);
        $this->assertStringContainsString('Status Barang:', $html);
        $this->assertStringContainsString('DP Dibayar:', $html);
        $this->assertStringContainsString('Pelunasan:', $html);
        $this->assertStringContainsString('Sisa Tagihan:', $html);

        $response = $this->actingAs($buyer)->get(route('orders.invoice.pdf', $order->id));

        $response->assertOk();
        $response->assertHeader('content-type', 'application/pdf');
    }
}
