<?php

namespace Tests\Feature;

use App\Models\CartItem;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\ProductVariant;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class OrderShipmentSplitTest extends TestCase
{
    use RefreshDatabase;

    protected User $customer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->customer = User::factory()->create([
            'role' => User::ROLE_PELANGGAN,
            'phone' => '081249781394',
        ]);
    }

    /**
     * Payload checkout dasar tanpa pembagian alamat.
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
     * Checkout tanpa pembagian alamat tetap membuat satu pengiriman tunggal
     * yang memuat seluruh kuantitas pesanan.
     */
    public function test_checkout_without_split_creates_single_shipment(): void
    {
        $cartItem = CartItem::factory()->create([
            'user_id' => $this->customer->id,
            'quantity' => 30,
        ]);

        $this->actingAs($this->customer)
            ->post(route('cart.checkout'), $this->checkoutPayload());

        $order = Order::firstOrFail();

        $this->assertSame(1, $order->shipments()->count());

        $shipment = $order->shipments()->firstOrFail();
        $this->assertSame('Jl. Melati No. 1, Bandung', $shipment->full_address);
        $this->assertSame(Shipment::STATUS_PENDING, $shipment->status);
        $this->assertSame(30, $shipment->items()->sum('quantity'));
        $this->assertSame($order->items()->firstOrFail()->id, $shipment->items()->firstOrFail()->order_item_id);
        $this->assertSame(30, $cartItem->quantity);
    }

    /**
     * Pesanan reseller 30 pcs yang dikirim ke tiga alamat berbeda (10/15/5)
     * menghasilkan tiga baris pengiriman dengan pembagian kuantitas yang benar.
     */
    public function test_checkout_can_split_order_across_multiple_addresses(): void
    {
        $cartItem = CartItem::factory()->create([
            'user_id' => $this->customer->id,
            'quantity' => 30,
        ]);

        $this->actingAs($this->customer)
            ->post(route('cart.checkout'), [
                'customer_name' => 'Toko Berkah',
                'customer_phone' => '081234567890',
                'courier' => 'jnt',
                'split_shipments' => '1',
                'destinations' => [
                    [
                        'recipient_name' => 'Cabang A',
                        'phone' => '081100000001',
                        'address' => 'Jl. Alamat A No. 10, Jakarta',
                        'district_id' => 1234,
                        'subdistrict_id' => 5678,
                        'quantities' => [$cartItem->id => 10],
                    ],
                    [
                        'recipient_name' => 'Cabang B',
                        'phone' => '081100000002',
                        'address' => 'Jl. Alamat B No. 15, Surabaya',
                        'district_id' => 2345,
                        'subdistrict_id' => 6789,
                        'quantities' => [$cartItem->id => 15],
                    ],
                    [
                        'recipient_name' => 'Cabang C',
                        'phone' => '081100000003',
                        'address' => 'Jl. Alamat C No. 5, Medan',
                        'district_id' => 3456,
                        'subdistrict_id' => 7890,
                        'quantities' => [$cartItem->id => 5],
                    ],
                ],
            ]);

        $order = Order::firstOrFail();
        $orderItem = $order->items()->firstOrFail();

        $this->assertSame(3, $order->shipments()->count());
        $this->assertSame(30, $order->shipments()->with('items')->get()->sum(fn (Shipment $shipment) => $shipment->total_quantity));

        $this->assertSame(
            [
                ['Cabang A', 'Jl. Alamat A No. 10, Jakarta', 10],
                ['Cabang B', 'Jl. Alamat B No. 15, Surabaya', 15],
                ['Cabang C', 'Jl. Alamat C No. 5, Medan', 5],
            ],
            $order->shipments()->with('items')->get()->map(fn (Shipment $shipment) => [
                $shipment->recipient_name,
                $shipment->full_address,
                $shipment->items()->where('order_item_id', $orderItem->id)->sum('quantity'),
            ])->all(),
        );

        // Alamat pesanan mengikuti tujuan pertama agar invoice lama tetap relevan.
        $this->assertSame('Jl. Alamat A No. 10, Jakarta', $order->customer_address);

        $this->assertSame(
            [5678, 6789, 7890],
            $order->shipments()->orderBy('id')->pluck('destination_subdistrict_id')->all(),
        );
    }

    /**
     * Total kuantitas per produk wajib terbagi habis; kurang/lebih ditolak.
     */
    public function test_checkout_split_requires_all_quantities_allocated(): void
    {
        $cartItem = CartItem::factory()->create([
            'user_id' => $this->customer->id,
            'quantity' => 30,
        ]);

        $response = $this->actingAs($this->customer)
            ->from(route('cart.index'))
            ->post(route('cart.checkout'), [
                'customer_name' => 'Toko Berkah',
                'customer_phone' => '081234567890',
                'courier' => 'jnt',
                'split_shipments' => '1',
                'destinations' => [
                    [
                        'recipient_name' => 'Cabang A',
                        'address' => 'Jl. Alamat A No. 10, Jakarta',
                        'quantities' => [$cartItem->id => 10],
                    ],
                    [
                        'recipient_name' => 'Cabang B',
                        'address' => 'Jl. Alamat B No. 15, Surabaya',
                        'quantities' => [$cartItem->id => 15],
                    ],
                ],
            ]);

        $response->assertRedirect(route('cart.index'));
        $response->assertSessionHasErrors('destinations');

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('shipments', 0);
    }

    /**
     * Pembagian alamat butuh minimal dua tujuan; satu tujuan cukup lewat
     * alamat pengiriman biasa.
     */
    public function test_checkout_split_requires_at_least_two_destinations(): void
    {
        $cartItem = CartItem::factory()->create([
            'user_id' => $this->customer->id,
            'quantity' => 30,
        ]);

        $response = $this->actingAs($this->customer)
            ->from(route('cart.index'))
            ->post(route('cart.checkout'), [
                'customer_name' => 'Toko Berkah',
                'customer_phone' => '081234567890',
                'courier' => 'jnt',
                'split_shipments' => '1',
                'destinations' => [
                    [
                        'recipient_name' => 'Cabang A',
                        'address' => 'Jl. Alamat A No. 10, Jakarta',
                        'quantities' => [$cartItem->id => 30],
                    ],
                ],
            ]);

        $response->assertSessionHasErrors('destinations');
        $this->assertDatabaseCount('orders', 0);
    }

    /**
     * Jumlah per alamat tidak boleh melebihi jumlah yang dipesan.
     */
    public function test_checkout_split_rejects_destination_over_ordered_quantity(): void
    {
        $cartItem = CartItem::factory()->create([
            'user_id' => $this->customer->id,
            'quantity' => 30,
        ]);

        $response = $this->actingAs($this->customer)
            ->from(route('cart.index'))
            ->post(route('cart.checkout'), [
                'customer_name' => 'Toko Berkah',
                'customer_phone' => '081234567890',
                'courier' => 'jnt',
                'split_shipments' => '1',
                'destinations' => [
                    [
                        'recipient_name' => 'Cabang A',
                        'address' => 'Jl. Alamat A No. 10, Jakarta',
                        'quantities' => [$cartItem->id => 40],
                    ],
                    [
                        'recipient_name' => 'Cabang B',
                        'address' => 'Jl. Alamat B No. 15, Surabaya',
                        'quantities' => [$cartItem->id => 10],
                    ],
                ],
            ]);

        $response->assertSessionHasErrors('destinations.0.quantities');
        $this->assertDatabaseCount('orders', 0);
    }

    /**
     * Mengisi nomor resi otomatis menandai pengiriman sebagai "Sudah Dikirim"
     * dan menaikkan status pesanan ketika seluruh pengiriman sudah dikirim.
     */
    public function test_filling_tracking_number_marks_shipment_shipped_and_promotes_order(): void
    {
        $order = Order::factory()->create([
            'user_id' => $this->customer->id,
            'status' => Order::STATUS_PROCESSING,
        ]);

        $shipment = Shipment::factory()->create(['order_id' => $order->id]);
        $otherShipment = Shipment::factory()->create(['order_id' => $order->id]);

        $shipment->update(['tracking_number' => 'JNE0123456789']);

        $this->assertSame(Shipment::STATUS_SHIPPED, $shipment->fresh()->status);
        $this->assertNotNull($shipment->fresh()->shipped_at);

        // Masih ada satu pengiriman yang belum dikirim -> status pesanan tetap.
        $this->assertSame(Order::STATUS_PROCESSING, $order->fresh()->status);

        $otherShipment->update(['tracking_number' => 'JNE9876543210']);

        $this->assertSame(Order::STATUS_SHIPPED, $order->fresh()->status);
    }

    /**
     * Bukti resi saja (tanpa nomor resi) sudah cukup menandai pengiriman terkirim.
     */
    public function test_uploading_proof_only_marks_shipment_shipped(): void
    {
        $order = Order::factory()->create([
            'user_id' => $this->customer->id,
            'status' => Order::STATUS_PROCESSING,
        ]);

        $shipment = Shipment::factory()->create(['order_id' => $order->id]);

        $shipment->update(['tracking_proof' => 'shipments/resi-uji.jpg']);

        $this->assertSame(Shipment::STATUS_SHIPPED, $shipment->fresh()->status);
        $this->assertSame(Storage::disk('public')->url('shipments/resi-uji.jpg'), $shipment->fresh()->tracking_proof_url);
    }

    /**
     * Menghapus resi mengembalikan pengiriman ke status belum dikirim.
     */
    public function test_clearing_tracking_number_reverts_shipment_to_pending(): void
    {
        $order = Order::factory()->create([
            'user_id' => $this->customer->id,
            'status' => Order::STATUS_PROCESSING,
        ]);

        $shipment = Shipment::factory()->shipped()->create(['order_id' => $order->id]);

        $shipment->update(['tracking_number' => null]);

        $this->assertSame(Shipment::STATUS_PENDING, $shipment->fresh()->status);
        $this->assertNull($shipment->fresh()->shipped_at);
    }

    /**
     * Pembeli melihat nomor resi dan tautan bukti resi per pengiriman.
     */
    public function test_customer_can_see_tracking_number_and_proof_per_shipment(): void
    {
        $order = Order::factory()->create([
            'user_id' => $this->customer->id,
            'order_number' => 'RGL-20261019-0001',
            'status' => Order::STATUS_SHIPPED,
        ]);

        OrderItem::factory()->create([
            'order_id' => $order->id,
            'product_name' => 'Pashmina Premium',
            'quantity' => 10,
        ]);

        $shipment = Shipment::factory()->create([
            'order_id' => $order->id,
            'recipient_name' => 'Cabang A',
            'full_address' => 'Jl. Alamat A No. 10, Jakarta',
            'tracking_number' => 'JNE0123456789',
            'tracking_proof' => 'shipments/resi-cabang-a.jpg',
            'status' => Shipment::STATUS_SHIPPED,
            'shipped_at' => now(),
        ]);

        $shipment->items()->create([
            'order_item_id' => $order->items()->firstOrFail()->id,
            'quantity' => 10,
        ]);

        $response = $this->actingAs($this->customer)->get(route('orders.history'));

        $response->assertSuccessful();
        $response->assertSee('Info Pengiriman');
        $response->assertSee('Cabang A');
        $response->assertSee('JNE0123456789');
        $response->assertSee('Lihat Bukti Resi');
        $response->assertSee(Storage::disk('public')->url('shipments/resi-cabang-a.jpg'), false);
    }

    /**
     * Halaman keranjang menampilkan opsi pembagian alamat beserta input
     * kuantitas per tujuan untuk tiap produk.
     */
    public function test_cart_page_shows_multi_address_split_option(): void
    {
        $cartItem = CartItem::factory()->create([
            'user_id' => $this->customer->id,
            'quantity' => 30,
        ]);

        $response = $this->actingAs($this->customer)->get(route('cart.checkout.form'));

        $response->assertSuccessful();
        $response->assertSee('Kirim ke beberapa alamat berbeda');
        $response->assertSee('split_shipments', false);
        $response->assertSee('destinations[0][recipient_name]', false);
        $response->assertSee('destinations[0][quantities]['.$cartItem->id.']', false);
        $response->assertSee('Tambah Tujuan Pengiriman');
    }

    /**
     * Saat validasi pembagian alamat gagal, isian pembeli tidak hilang:
     * opsi tetap aktif dan alamat yang sudah diketik dipertahankan.
     */
    public function test_failed_split_checkout_keeps_destination_input(): void
    {
        $cartItem = CartItem::factory()->create([
            'user_id' => $this->customer->id,
            'quantity' => 30,
        ]);

        $this->actingAs($this->customer)
            ->from(route('cart.checkout.form'))
            ->post(route('cart.checkout'), [
                'customer_name' => 'Toko Berkah',
                'customer_phone' => '081234567890',
                'courier' => 'jnt',
                'split_shipments' => '1',
                'destinations' => [
                    [
                        'recipient_name' => 'Cabang A',
                        'address' => 'Jl. Alamat A No. 10, Jakarta',
                        'quantities' => [$cartItem->id => 10],
                    ],
                    [
                        'recipient_name' => 'Cabang B',
                        'address' => 'Jl. Alamat B No. 15, Surabaya',
                        'quantities' => [$cartItem->id => 15],
                    ],
                ],
            ]);

        $response = $this->actingAs($this->customer)->get(route('cart.checkout.form'));

        $response->assertSuccessful();
        $response->assertSee('value="Cabang A"', false);
        $response->assertSee('Jl. Alamat B No. 15, Surabaya');
        $response->assertSee('split_shipments', false);
        $response->assertSee('checked', false);
    }

    /**
     * Admin dapat membuka form detail pesanan yang sudah memiliki pengiriman
     * (memastikan repeater pengiriman & resi ter-render).
     */
    public function test_admin_can_open_order_edit_page_with_shipments(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $order = Order::factory()->create([
            'user_id' => $this->customer->id,
            'status' => Order::STATUS_PROCESSING,
        ]);

        $orderItem = OrderItem::factory()->create(['order_id' => $order->id]);

        $shipment = Shipment::factory()->create([
            'order_id' => $order->id,
            'tracking_number' => 'JNE0123456789',
        ]);

        $shipment->items()->create([
            'order_item_id' => $orderItem->id,
            'quantity' => 10,
        ]);

        $response = $this->actingAs($admin)
            ->get(route('filament.admin.resources.orders.edit', ['record' => $order->id]));

        $response->assertSuccessful();
    }

    /**
     * Pembeli hanya boleh mengunduh invoice miliknya sendiri; admin boleh
     * untuk semua pesanan.
     */
    public function test_invoice_download_is_restricted_to_the_order_owner(): void
    {
        $order = Order::factory()->create(['user_id' => $this->customer->id]);
        $otherCustomer = User::factory()->create(['role' => User::ROLE_PELANGGAN]);
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $this->actingAs($this->customer)
            ->get(route('orders.invoice.pdf', $order->id))
            ->assertOk();

        $this->actingAs($otherCustomer)
            ->get(route('orders.invoice.pdf', $order->id))
            ->assertNotFound();

        $this->actingAs($admin)
            ->get(route('orders.invoice.pdf', $order->id))
            ->assertOk();
    }

    /**
     * Invoice pesanan multi-alamat tetap dapat dicetak (memuat pembagian
     * pengiriman) tanpa error.
     */
    public function test_multi_address_invoice_can_be_generated(): void
    {
        $order = Order::factory()->create(['user_id' => $this->customer->id]);
        $orderItem = OrderItem::factory()->create([
            'order_id' => $order->id,
            'product_name' => 'Pashmina Premium',
            'quantity' => 30,
        ]);

        $first = Shipment::factory()->create([
            'order_id' => $order->id,
            'recipient_name' => 'Cabang A',
            'tracking_number' => 'JNE0123456789',
        ]);
        $second = Shipment::factory()->create([
            'order_id' => $order->id,
            'recipient_name' => 'Cabang B',
        ]);

        $first->items()->create(['order_item_id' => $orderItem->id, 'quantity' => 10]);
        $second->items()->create(['order_item_id' => $orderItem->id, 'quantity' => 20]);

        $response = $this->actingAs($this->customer)->get(route('orders.invoice.pdf', $order->id));

        $response->assertOk();
        $response->assertHeader('content-type', 'application/pdf');
    }

    /**
     * Pengiriman juga harus memuat item pesanan yang benar saat berbagi produk
     * yang sama ke beberapa alamat (satu order item, banyak pengiriman).
     */
    public function test_single_order_item_can_be_split_across_shipments(): void
    {
        $order = Order::factory()->create(['user_id' => $this->customer->id]);
        $orderItem = OrderItem::factory()->create([
            'order_id' => $order->id,
            'quantity' => 30,
        ]);

        $first = Shipment::factory()->create(['order_id' => $order->id]);
        $second = Shipment::factory()->create(['order_id' => $order->id]);

        $first->items()->create(['order_item_id' => $orderItem->id, 'quantity' => 10]);
        $second->items()->create(['order_item_id' => $orderItem->id, 'quantity' => 20]);

        $this->assertSame(30, $orderItem->shipmentItems()->sum('quantity'));
        $this->assertSame(10, $first->fresh()->total_quantity);
        $this->assertSame(20, $second->fresh()->total_quantity);
    }

    /**
     * Variasi stok tetap dipotong sekali saja saat pesanan dibagi ke beberapa
     * alamat (stok mengacu ke pesanan, bukan ke pengiriman).
     */
    public function test_splitting_shipments_does_not_double_deduct_stock(): void
    {
        $variant = ProductVariant::factory()->create(['stock' => 10]);

        $cartItem = CartItem::factory()->create([
            'user_id' => $this->customer->id,
            'product_id' => $variant->product_id,
            'product_variant_id' => $variant->id,
            'quantity' => 6,
        ]);

        $this->actingAs($this->customer)
            ->post(route('cart.checkout'), [
                'customer_name' => 'Toko Berkah',
                'customer_phone' => '081234567890',
                'courier' => 'jnt',
                'split_shipments' => '1',
                'destinations' => [
                    [
                        'recipient_name' => 'Cabang A',
                        'address' => 'Jl. Alamat A No. 10, Jakarta',
                        'quantities' => [$cartItem->id => 4],
                    ],
                    [
                        'recipient_name' => 'Cabang B',
                        'address' => 'Jl. Alamat B No. 15, Surabaya',
                        'quantities' => [$cartItem->id => 2],
                    ],
                ],
            ]);

        $this->assertSame(4, $variant->fresh()->stock);
        $this->assertSame(2, Order::firstOrFail()->shipments()->count());
    }
}
