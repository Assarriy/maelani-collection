<?php

namespace Tests\Feature;

use App\Models\CartItem;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DropshipCheckoutTest extends TestCase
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
     * Payload checkout dasar tanpa opsi dropship.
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
     * Halaman checkout menampilkan opsi kirim sebagai dropshipper beserta
     * field nama & nomor HP dropshipper dan informasi biaya tambahan.
     */
    public function test_checkout_page_shows_dropship_option(): void
    {
        CartItem::factory()->create([
            'user_id' => $this->customer->id,
            'quantity' => 2,
        ]);

        $response = $this->actingAs($this->customer)->get(route('cart.checkout.form'));

        $response->assertSuccessful();
        $response->assertSee('Kirim sebagai Dropshipper');
        $response->assertSee('name="is_dropship"', false);
        $response->assertSee('name="dropshipper_name"', false);
        $response->assertSee('name="dropshipper_phone"', false);
        $response->assertSee('Rp 1.000');
    }

    /**
     * Mengaktifkan opsi dropship menyimpan identitas dropshipper dan biaya
     * layanan Rp 1.000 pada pesanan.
     */
    public function test_checkout_with_dropship_persists_dropshipper_and_fee(): void
    {
        CartItem::factory()->create([
            'user_id' => $this->customer->id,
            'quantity' => 2,
        ]);

        $response = $this->actingAs($this->customer)->post(route('cart.checkout'), [
            ...$this->checkoutPayload(),
            'is_dropship' => '1',
            'dropshipper_name' => 'Toko Online Berkah',
            'dropshipper_phone' => '081298765432',
        ]);

        $response->assertRedirect();

        $order = Order::firstOrFail();

        $this->assertTrue($order->is_dropship);
        $this->assertSame('Toko Online Berkah', $order->dropshipper_name);
        $this->assertSame('081298765432', $order->dropshipper_phone);
        $this->assertSame('1000.00', $order->dropship_fee);

        $decoded = urldecode($response->headers->get('Location'));

        $this->assertStringContainsString('Dikirim sebagai Dropshipper', $decoded);
        $this->assertStringContainsString('Nama Pengirim: Toko Online Berkah', $decoded);
        $this->assertStringContainsString('No. HP Pengirim: 081298765432', $decoded);
        $this->assertStringContainsString('Biaya Layanan Dropship: Rp 1.000', $decoded);
        $this->assertStringContainsString(
            'ESTIMASI TOTAL BAYAR (produk + dropship): Rp '.number_format((float) $order->total + 1000, 0, ',', '.'),
            $decoded,
        );
    }

    /**
     * Biaya dropship ikut dijumlahkan dengan ongkir pada estimasi total bayar.
     */
    public function test_dropship_fee_is_added_to_estimated_total_with_shipping(): void
    {
        CartItem::factory()->create([
            'user_id' => $this->customer->id,
            'quantity' => 2,
        ]);

        $response = $this->actingAs($this->customer)->post(route('cart.checkout'), [
            ...$this->checkoutPayload(),
            'shipping_cost' => '15000',
            'is_dropship' => '1',
            'dropshipper_name' => 'Toko Online Berkah',
            'dropshipper_phone' => '081298765432',
        ]);

        $response->assertRedirect();

        $order = Order::firstOrFail();
        $decoded = urldecode($response->headers->get('Location'));

        $this->assertStringContainsString('ESTIMASI ONGKIR', strtoupper($decoded));
        $this->assertStringContainsString(
            'ESTIMASI TOTAL BAYAR (produk + dropship + ongkir): Rp '.number_format((float) $order->total + 15000 + 1000, 0, ',', '.'),
            $decoded,
        );
    }

    /**
     * Tanpa opsi dropship, biaya layanan tidak dikenakan dan identitas
     * dropshipper tidak disimpan.
     */
    public function test_checkout_without_dropship_does_not_charge_fee(): void
    {
        CartItem::factory()->create([
            'user_id' => $this->customer->id,
            'quantity' => 2,
        ]);

        $response = $this->actingAs($this->customer)->post(route('cart.checkout'), $this->checkoutPayload());

        $response->assertRedirect();

        $order = Order::firstOrFail();

        $this->assertFalse($order->is_dropship);
        $this->assertNull($order->dropshipper_name);
        $this->assertNull($order->dropshipper_phone);
        $this->assertSame('0.00', $order->dropship_fee);

        $this->assertStringNotContainsString('Biaya Layanan Dropship', urldecode($response->headers->get('Location')));
    }

    /**
     * Nama dan nomor HP dropshipper wajib diisi saat opsi dropship aktif.
     */
    public function test_dropship_requires_name_and_phone(): void
    {
        CartItem::factory()->create([
            'user_id' => $this->customer->id,
            'quantity' => 2,
        ]);

        $response = $this->actingAs($this->customer)
            ->from(route('cart.checkout.form'))
            ->post(route('cart.checkout'), [
                ...$this->checkoutPayload(),
                'is_dropship' => '1',
            ]);

        $response->assertRedirect(route('cart.checkout.form'));
        $response->assertSessionHasErrors(['dropshipper_name', 'dropshipper_phone']);

        $this->assertDatabaseCount('orders', 0);
    }
}
