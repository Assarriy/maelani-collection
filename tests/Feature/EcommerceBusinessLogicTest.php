<?php

namespace Tests\Feature;

use App\Models\CartItem;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Filament\Panel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EcommerceBusinessLogicTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Harga produk mengikuti akun Mitra dan kuantitas pembelian.
     */
    public function test_product_price_uses_mitra_price_and_quantity_tiers(): void
    {
        $category = Category::create([
            'name' => 'Gamis',
            'slug' => 'gamis',
        ]);

        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Gamis Syari Medina',
            'slug' => 'gamis-syari-medina',
            'base_price' => 100000,
            'mitra_price' => 90000,
            'wholesale_price' => 80000,
            'party_price' => 70000,
            'type' => Product::TYPE_READY_STOCK,
        ]);

        $mitra = User::factory()->create(['role' => User::ROLE_MITRA]);
        $customer = User::factory()->create(['role' => User::ROLE_PELANGGAN]);

        // Mitra receives its price only below the wholesale threshold.
        $this->assertEquals(100000, $product->getPriceForUser(null));
        $this->assertEquals(90000, $product->getPriceForUser($mitra));
        $this->assertEquals(100000, $product->getPriceForUser($customer));
        $this->assertEquals(80000, $product->getPriceForUser($mitra, quantity: 5));
        $this->assertEquals(70000, $product->getPriceForUser($customer, quantity: 20));
    }

    public function test_new_registration_creates_a_pelanggan_account(): void
    {
        $response = $this->post(route('register.post'), [
            'name' => 'Pelanggan Baru',
            'email' => 'pelanggan@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'phone' => '081234567890',
            'address' => 'Bandung',
        ]);

        $response->assertRedirect(route('home'));
        $this->assertDatabaseHas('users', [
            'email' => 'pelanggan@example.com',
            'role' => User::ROLE_PELANGGAN,
        ]);
    }

    /**
     * Uji variasi ukuran yang mempengaruhi harga
     */
    public function test_size_variants_affecting_product_price(): void
    {
        $category = Category::create(['name' => 'Tunik', 'slug' => 'tunik']);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Tunik Linen',
            'slug' => 'tunik-linen',
            'base_price' => 150000,
        ]);

        // Variant Standar (mengikuti base price)
        $variantM = ProductVariant::create([
            'product_id' => $product->id,
            'color' => 'Olive',
            'size' => 'M',
            'price' => null,
            'stock' => 10,
        ]);

        // Variant Jumbo (ukuran mempengaruhi harga khusus)
        $variantXL = ProductVariant::create([
            'product_id' => $product->id,
            'color' => 'Olive',
            'size' => 'XL (Jumbo)',
            'price' => 170000,
            'stock' => 5,
        ]);

        $reseller = User::factory()->create(['role' => User::ROLE_PELANGGAN]);

        $this->assertEquals(150000, $product->getPriceForUser($reseller, $variantM));

        $this->assertEquals(170000, $product->getPriceForUser($reseller, $variantXL));
    }

    /**
     * Uji hanya role Admin yang bisa mengakses Panel Filament
     */
    public function test_only_admin_can_access_filament_panel(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $buyer = User::factory()->create(['role' => User::ROLE_MITRA]);

        $panel = new Panel;

        $this->assertTrue($admin->canAccessPanel($panel));
        $this->assertFalse($buyer->canAccessPanel($panel));
    }

    /**
     * Uji format nomor pesanan unik
     */
    public function test_order_number_generation(): void
    {
        $orderNumber = Order::generateOrderNumber();

        $prefix = 'RGL-'.now()->format('Ymd').'-';
        $this->assertStringStartsWith($prefix, $orderNumber);
        $this->assertEquals(17, strlen($orderNumber));
    }

    /**
     * Uji proteksi login untuk keranjang belanja
     */
    public function test_cart_requires_authentication(): void
    {
        $response = $this->get(route('cart.index'));
        $response->assertRedirect(route('login'));
    }

    /**
     * Uji alur penambahan ke keranjang untuk user yang login
     */
    public function test_authenticated_user_can_add_to_cart(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_PELANGGAN]);
        $category = Category::create(['name' => 'Hijab', 'slug' => 'hijab']);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Pashmina Silk',
            'slug' => 'pashmina-silk',
            'base_price' => 50000,
        ]);
        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'color' => 'Olive',
            'size' => 'All Size',
            'stock' => 10,
        ]);

        $response = $this->actingAs($user)->post(route('cart.add', $product->id), [
            'product_variant_id' => $variant->id,
            'quantity' => 2,
            'notes' => 'Tolong bungkus rapi',
        ]);

        $response->assertRedirect(route('cart.index'));

        $this->assertDatabaseHas('cart_items', [
            'user_id' => $user->id,
            'product_id' => $product->id,
            'product_variant_id' => $variant->id,
            'quantity' => 2,
            'notes' => 'Tolong bungkus rapi',
        ]);

        // Harga Best Price remains the effective price when no other tier is configured.
        $cartItem = CartItem::where('user_id', $user->id)->first();
        $this->assertEquals(50000, $cartItem->unit_price);
        $this->assertEquals(100000, $cartItem->subtotal);
    }

    /**
     * Uji tambah ke keranjang via AJAX: dibalas JSON (bukan redirect) supaya
     * pembeli tetap di halaman produk dan bisa menambah varian lain.
     */
    public function test_adding_to_cart_via_ajax_returns_json_instead_of_redirect(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_MITRA]);
        $category = Category::create(['name' => 'Hijab', 'slug' => 'hijab']);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Bergo Instan',
            'slug' => 'bergo-instan',
            'base_price' => 35000,
        ]);
        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'color' => 'Hitam',
            'size' => 'All Size',
            'stock' => 5,
        ]);

        $response = $this->actingAs($user)
            ->postJson(route('cart.add', $product->id), [
                'product_variant_id' => $variant->id,
                'quantity' => 2,
            ]);

        $response->assertOk()
            ->assertJsonPath('cart_count', 1)
            ->assertJsonStructure(['message', 'cart_count']);

        $this->assertDatabaseHas('cart_items', [
            'user_id' => $user->id,
            'product_id' => $product->id,
            'product_variant_id' => $variant->id,
            'quantity' => 2,
        ]);
    }

    /**
     * Uji ekspor rekap Pre-Order (Spreadsheet & PDF)
     */
    public function test_pre_order_exports(): void
    {
        $category = Category::create(['name' => 'Sarimbit', 'slug' => 'sarimbit']);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Sarimbit Eid Mubarak',
            'slug' => 'sarimbit-eid-mubarak',
            'base_price' => 300000,
            'type' => Product::TYPE_PRE_ORDER,
            'pre_order_close_at' => now()->addDays(5),
        ]);

        $blackSmall = ProductVariant::factory()->for($product)->create([
            'color' => 'Hitam',
            'size' => 'S',
        ]);
        $blackMedium = ProductVariant::factory()->for($product)->create([
            'color' => 'Hitam',
            'size' => 'M',
        ]);
        $whiteSmall = ProductVariant::factory()->for($product)->create([
            'color' => 'Putih',
            'size' => 'S',
        ]);

        $agen = User::factory()->create([
            'name' => 'Agen Satu',
            'role' => User::ROLE_PELANGGAN,
        ]);
        $agenFirstOrder = Order::factory()->for($agen)->create([
            'type' => Order::TYPE_PRE_ORDER,
            'user_role' => User::ROLE_PELANGGAN,
            'status' => Order::STATUS_CONFIRMED,
        ]);
        $this->createPreOrderExportItem($agenFirstOrder, $product, $blackSmall, 2);
        $this->createPreOrderExportItem($agenFirstOrder, $product, $blackMedium, 1);

        $agenSecondOrder = Order::factory()->for($agen)->create([
            'type' => Order::TYPE_PRE_ORDER,
            'user_role' => User::ROLE_PELANGGAN,
            'status' => Order::STATUS_CONFIRMED,
        ]);
        $this->createPreOrderExportItem($agenSecondOrder, $product, $blackSmall, 3);

        $reseller = User::factory()->create([
            'name' => 'Mitra Dua',
            'role' => User::ROLE_MITRA,
        ]);
        $resellerOrder = Order::factory()->for($reseller)->create([
            'type' => Order::TYPE_PRE_ORDER,
            'user_role' => User::ROLE_MITRA,
            'status' => Order::STATUS_CONFIRMED,
        ]);
        $this->createPreOrderExportItem($resellerOrder, $product, $whiteSmall, 4);

        $cancelledBuyer = User::factory()->create(['name' => 'Pembeli Batal']);
        $cancelledOrder = Order::factory()->for($cancelledBuyer)->create([
            'type' => Order::TYPE_PRE_ORDER,
            'status' => Order::STATUS_CANCELLED,
        ]);
        $this->createPreOrderExportItem($cancelledOrder, $product, $blackMedium, 99);

        $spreadsheetResponse = $this->get(route('preorder.export.spreadsheet', $product->id));
        $spreadsheetResponse->assertOk();
        $spreadsheetResponse->assertHeader(
            'content-type',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        );
        $this->assertStringContainsString(
            '.xlsx',
            $spreadsheetResponse->headers->get('content-disposition'),
        );

        $spreadsheetFile = $spreadsheetResponse->baseResponse->getFile()->getPathname();
        $zip = new \ZipArchive;
        $this->assertSame(true, $zip->open($spreadsheetFile));

        $worksheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
        $stylesXml = $zip->getFromName('xl/styles.xml');
        $zip->close();

        $this->assertIsString($worksheetXml);
        $this->assertIsString($stylesXml);
        $this->assertStringContainsString('Sarimbit Eid Mubarak', $worksheetXml);
        $this->assertStringContainsString('Agen Satu', $worksheetXml);
        $this->assertStringContainsString('Hitam', $worksheetXml);
        $this->assertStringContainsString('Putih', $worksheetXml);
        $this->assertStringContainsString('mergeCell', $worksheetXml);
        $this->assertStringContainsString('E5:E6', $worksheetXml);
        $this->assertStringContainsString('TOTAL PCS', $worksheetXml);
        $this->assertMatchesRegularExpression('/<c r="E7"[^>]*><v>6<\/v><\/c>/', $worksheetXml);
        $this->assertMatchesRegularExpression('/<c r="E8"[^>]*><v>4<\/v><\/c>/', $worksheetXml);
        $this->assertMatchesRegularExpression('/<c r="E9"[^>]*><v>10<\/v><\/c>/', $worksheetXml);
        $this->assertStringContainsString('F5EFD7', $stylesXml);
        $this->assertStringNotContainsString('Variasi Warna Produk:', $worksheetXml);
        $this->assertStringNotContainsString('Pembeli Batal', $worksheetXml);

        $pdfResponse = $this->get(route('preorder.export.pdf', $product->id));
        $pdfResponse->assertOk();
        $this->assertEquals('application/pdf', $pdfResponse->headers->get('content-type'));
        $this->assertStringContainsString('841.89', $pdfResponse->getContent());
    }

    private function createPreOrderExportItem(
        Order $order,
        Product $product,
        ProductVariant $variant,
        int $quantity,
    ): OrderItem {
        return OrderItem::factory()->for($order)->create([
            'product_id' => $product->id,
            'product_variant_id' => $variant->id,
            'product_name' => $product->name,
            'unit_price' => 300000,
            'quantity' => $quantity,
            'subtotal' => 300000 * $quantity,
        ]);
    }
}
