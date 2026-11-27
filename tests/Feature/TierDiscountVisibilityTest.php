<?php

namespace Tests\Feature;

use App\Models\CartItem;
use App\Models\Event;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class TierDiscountVisibilityTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Harga dasar produk. Nilainya sengaja di luar rentang factory
     * (50.000 - 500.000) supaya tidak bentrok dengan produk lain.
     */
    private const ORIGINAL_PRICE = 875000;

    private const EVENT_PRICE = 700000;

    private function makeProduct(): Product
    {
        return Product::factory()->create([
            'base_price' => self::ORIGINAL_PRICE,
            'is_active' => true,
        ]);
    }

    private function makeReseller(): User
    {
        return User::factory()->create([
            'role' => User::ROLE_RESELLER,
            'phone' => '081234567890',
        ]);
    }

    /**
     * Etalase menampilkan harga normal karena diskon jumlah baru dihitung saat checkout.
     */
    public function test_storefront_hides_tier_discount(): void
    {
        $product = $this->makeProduct();
        $reseller = $this->makeReseller();

        $urls = [
            route('home'),
            route('catalog.index'),
            route('product.show', $product->slug),
        ];

        foreach ($urls as $url) {
            $response = $this->actingAs($reseller)->get($url);

            $response->assertSuccessful();
            $response->assertSee('875.000');
            $response->assertDontSee('787.500');
            $response->assertDontSee('Harga Reseller');
            $response->assertDontSee('Diskon 10%');
        }
    }

    /**
     * Harga event tetap publik karena berlaku untuk semua pembeli.
     */
    public function test_event_price_stays_visible_on_storefront(): void
    {
        $product = $this->makeProduct();
        $event = Event::factory()->create();
        $event->products()->attach($product->id, ['promo_price' => self::EVENT_PRICE]);

        $response = $this->get(route('home'));

        $response->assertSuccessful();
        $response->assertSee('875.000');
        $response->assertSee('700.000');
        $response->assertSee('EVENT -20%');
    }

    /**
     * Halaman keranjang menampilkan harga dasar sebelum diskon jumlah pesanan.
     */
    public function test_cart_page_hides_tier_discount(): void
    {
        $reseller = $this->makeReseller();
        $product = $this->makeProduct();

        CartItem::factory()->create([
            'user_id' => $reseller->id,
            'product_id' => $product->id,
            'quantity' => 1,
        ]);

        $response = $this->actingAs($reseller)->get(route('cart.index'));

        $response->assertSuccessful();
        $response->assertSee('875.000');
        $response->assertDontSee('787.500');
        $response->assertDontSee('Diskon 10% Aktif');
    }

    public static function quantityDiscounts(): array
    {
        return [
            'one piece' => [User::ROLE_AGEN, 1, '0', '0', '875.000'],
            'five pieces' => [User::ROLE_RESELLER, 5, '10', '437.500', '3.937.500'],
            'twenty pieces' => [User::ROLE_SUB_AGEN, 20, '15', '2.625.000', '14.875.000'],
        ];
    }

    /**
     * Checkout shows the subtotal, quantity-based savings, and final price for every account role.
     */
    #[DataProvider('quantityDiscounts')]
    public function test_checkout_shows_discount_for_the_selected_quantity(
        string $role,
        int $quantity,
        string $percentage,
        string $discountAmount,
        string $total,
    ): void {
        $customer = User::factory()->create([
            'role' => $role,
            'phone' => '081234567890',
        ]);
        $product = $this->makeProduct();

        CartItem::factory()->create([
            'user_id' => $customer->id,
            'product_id' => $product->id,
            'quantity' => $quantity,
        ]);

        $response = $this->actingAs($customer)->get(route('cart.checkout.form'));

        $response->assertSuccessful();
        $response->assertSee('Subtotal Produk:');
        $response->assertSee('Rp 875.000');
        if ($percentage === '0') {
            $response->assertSee('Harga normal');
        } else {
            $response->assertSee("Diskon {$quantity} pcs ({$percentage}%):");
        }
        if ($percentage !== '0') {
            $response->assertSee("- Rp {$discountAmount}");
        }
        $response->assertSee("Rp {$total}");
        $response->assertDontSee('Telah Dipotong');
    }

    public function test_account_role_does_not_add_discount_to_event_price(): void
    {
        $agent = User::factory()->create([
            'role' => User::ROLE_AGEN,
            'phone' => '081234567890',
        ]);
        $product = $this->makeProduct();
        $event = Event::factory()->create();
        $event->products()->attach($product->id, ['promo_price' => 700000]);
        CartItem::factory()->create([
            'user_id' => $agent->id,
            'product_id' => $product->id,
            'quantity' => 1,
        ]);

        $response = $this->actingAs($agent)->get(route('cart.checkout.form'));

        $response->assertSuccessful();
        $response->assertSee('Rp 700.000');
        $response->assertSee('Harga normal');
        $response->assertDontSee('- Rp 87.500');
        $response->assertDontSee('Rp 490.000');
    }
}
