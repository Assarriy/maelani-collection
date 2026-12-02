<?php

namespace Tests\Feature;

use App\Models\CartItem;
use App\Models\Order;
use App\Models\Product;
use App\Models\Shipment;
use App\Models\User;
use App\Services\RajaOngkirClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ShippingEstimateTest extends TestCase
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
     * Konfigurasi API ongkir untuk mode estimasi realtime.
     */
    protected function configureRajaOngkir(): void
    {
        config([
            'services.rajaongkir.key' => 'raja-test-key',
            'services.rajaongkir.origin_district_id' => 31555,
        ]);
    }

    /**
     * Respons standar API RajaOngkir untuk daftar wilayah.
     *
     * @return array<string, mixed>
     */
    protected function provincePayload(): array
    {
        return [
            'meta' => ['status' => 'success', 'message' => 'OK'],
            'data' => [
                ['id' => 1, 'name' => 'DKI JAKARTA'],
                ['id' => 2, 'name' => 'JAWA BARAT'],
            ],
        ];
    }

    /**
     * Respons standar API RajaOngkir untuk hitung biaya satu tujuan.
     *
     * @return array<string, mixed>
     */
    protected function costPayload(int $cost): array
    {
        return [
            'meta' => ['status' => 'success', 'message' => 'OK'],
            'data' => [
                [
                    'code' => 'jnt',
                    'name' => 'J&T Express',
                    'service' => 'REG',
                    'description' => 'Layanan Reguler',
                    'cost' => $cost,
                    'etd' => '2-3 days',
                ],
                [
                    'code' => 'jnt',
                    'name' => 'J&T Express',
                    'service' => 'OKE',
                    'description' => 'Ongkir Ekonomis',
                    'cost' => max(1, $cost - 5000),
                    'etd' => '4-6 days',
                ],
            ],
        ];
    }

    /**
     * Halaman pengiriman menampilkan pilihan ekspedisi dan, saat API aktif,
     * field provinsi/kota/kecamatan untuk estimasi ongkir.
     */
    public function test_cart_page_shows_courier_selection(): void
    {
        CartItem::factory()->create([
            'user_id' => $this->customer->id,
            'quantity' => 2,
        ]);

        $response = $this->actingAs($this->customer)->get(route('cart.checkout.form'));

        $response->assertSuccessful();
        $response->assertSee('name="courier"', false);
        $response->assertSee('Pilih ekspedisi');
        $response->assertSee('Ongkir dihitung Admin');
        $response->assertDontSee('name="district_id"', false);
    }

    /**
     * Dengan API aktif, halaman pengiriman ikut menampilkan field kecamatan
     * yang dibutuhkan untuk menghitung ongkir.
     */
    public function test_cart_page_shows_location_fields_when_shipping_enabled(): void
    {
        $this->configureRajaOngkir();

        CartItem::factory()->create([
            'user_id' => $this->customer->id,
            'quantity' => 2,
        ]);

        $response = $this->actingAs($this->customer)->get(route('cart.checkout.form'));

        $response->assertSuccessful();
        $response->assertSee('name="district_id"', false);
        $response->assertSee('Estimasi Realtime');
        $response->assertSee('Kelurahan / Desa (opsional)');
    }

    /**
     * Checkout wajib menyertakan pilihan ekspedisi.
     */
    public function test_checkout_requires_courier(): void
    {
        CartItem::factory()->create([
            'user_id' => $this->customer->id,
            'quantity' => 5,
        ]);

        $response = $this->actingAs($this->customer)
            ->from(route('cart.index'))
            ->post(route('cart.checkout'), [
                'customer_name' => 'Budi Santoso',
                'customer_phone' => '081234567890',
                'customer_address' => 'Jl. Melati No. 1, Bandung',
            ]);

        $response->assertRedirect(route('cart.index'));
        $response->assertSessionHasErrors('courier');

        $this->assertDatabaseCount('orders', 0);
    }

    /**
     * Pilihan ekspedisi di luar daftar yang didukung ditolak.
     */
    public function test_checkout_rejects_unknown_courier(): void
    {
        CartItem::factory()->create([
            'user_id' => $this->customer->id,
            'quantity' => 5,
        ]);

        $response = $this->actingAs($this->customer)
            ->from(route('cart.index'))
            ->post(route('cart.checkout'), [
                'customer_name' => 'Budi Santoso',
                'customer_phone' => '081234567890',
                'customer_address' => 'Jl. Melati No. 1, Bandung',
                'courier' => 'kurir-palsu',
            ]);

        $response->assertSessionHasErrors('courier');
        $this->assertDatabaseCount('orders', 0);
    }

    /**
     * Checkout menyimpan ekspedisi, layanan, dan estimasi ongkir ke pesanan
     * sekaligus ke satu baris pengiriman.
     */
    public function test_checkout_persists_courier_and_shipping_cost(): void
    {
        CartItem::factory()->create([
            'user_id' => $this->customer->id,
            'quantity' => 5,
        ]);

        $this->actingAs($this->customer)->post(route('cart.checkout'), [
            'customer_name' => 'Budi Santoso',
            'customer_phone' => '081234567890',
            'customer_address' => 'Jl. Melati No. 1, Bandung',
            'courier' => 'jnt',
            'courier_service' => 'REG',
            'shipping_cost' => '18000',
        ]);

        $order = Order::firstOrFail();
        $shipment = $order->shipments()->firstOrFail();

        $this->assertSame('jnt', $order->courier);
        $this->assertSame('REG', $order->courier_service);
        $this->assertSame('18000.00', $order->shipping_cost);
        $this->assertSame('18000.00', $shipment->shipping_cost);
        $this->assertNull($shipment->destination_district_id);
    }

    /**
     * Saat dropdown lokasi aktif, alamat pesanan dilengkapi label kecamatan,
     * kota, dan provinsi hasil pilihan pembeli.
     */
    public function test_checkout_appends_location_label_to_address(): void
    {
        $this->configureRajaOngkir();

        CartItem::factory()->create([
            'user_id' => $this->customer->id,
            'quantity' => 5,
        ]);

        $this->actingAs($this->customer)->post(route('cart.checkout'), [
            'customer_name' => 'Budi Santoso',
            'customer_phone' => '081234567890',
            'customer_address' => 'Jl. Melati No. 1',
            'district_id' => '1234',
            'subdistrict_id' => '5678',
            'destination_label' => 'Tebet, Jakarta Selatan, DKI Jakarta',
            'courier' => 'jnt',
            'courier_service' => 'REG',
            'shipping_cost' => '18000',
        ]);

        $order = Order::firstOrFail();
        $shipment = $order->shipments()->firstOrFail();

        $this->assertSame('Jl. Melati No. 1, Tebet, Jakarta Selatan, DKI Jakarta', $order->customer_address);
        $this->assertSame(1234, $shipment->destination_district_id);
        $this->assertSame(5678, $shipment->destination_subdistrict_id);
    }

    /**
     * Checkout tetap dapat dilanjutkan dengan kecamatan sebagai tujuan ongkir
     * ketika data kelurahan tidak tersedia dari RajaOngkir.
     */
    public function test_checkout_accepts_district_without_subdistrict_when_shipping_enabled(): void
    {
        $this->configureRajaOngkir();

        CartItem::factory()->create([
            'user_id' => $this->customer->id,
            'quantity' => 1,
        ]);

        $response = $this->actingAs($this->customer)->post(route('cart.checkout'), [
            'customer_name' => 'Budi Santoso',
            'customer_phone' => '081234567890',
            'customer_address' => 'Jl. Melati No. 1',
            'district_id' => 1234,
            'destination_label' => 'Tebet, Jakarta Selatan, DKI Jakarta',
            'courier' => 'jnt',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('shipments', [
            'destination_district_id' => 1234,
            'destination_subdistrict_id' => null,
        ]);
    }

    /**
     * Label lokasi dari input tebus tidak ikut tersimpan (tag HTML dibersihkan).
     */
    public function test_checkout_strips_tags_from_location_label(): void
    {
        CartItem::factory()->create([
            'user_id' => $this->customer->id,
            'quantity' => 5,
        ]);

        $this->actingAs($this->customer)->post(route('cart.checkout'), [
            'customer_name' => 'Budi Santoso',
            'customer_phone' => '081234567890',
            'customer_address' => 'Jl. Melati No. 1',
            'courier' => 'jnt',
            'destination_label' => '<b>Tebet</b>, Jakarta Selatan',
        ]);

        $order = Order::firstOrFail();

        $this->assertSame('Jl. Melati No. 1, Tebet, Jakarta Selatan', $order->customer_address);
        $this->assertStringNotContainsString('<b>', $order->customer_address);
    }

    /**
     * Saat pesanan dibagi, estimasi ongkir tiap tujuan dijumlahkan menjadi
     * ongkir total pesanan.
     */
    public function test_split_checkout_sums_shipping_cost_per_destination(): void
    {
        $cartItem = CartItem::factory()->create([
            'user_id' => $this->customer->id,
            'quantity' => 30,
        ]);

        $this->actingAs($this->customer)->post(route('cart.checkout'), [
            'customer_name' => 'Toko Berkah',
            'customer_phone' => '081234567890',
            'courier' => 'jnt',
            'courier_service' => 'REG',
            'split_shipments' => '1',
            'destinations' => [
                [
                    'recipient_name' => 'Cabang A',
                    'address' => 'Jl. Alamat A No. 10, Jakarta',
                    'district_id' => 111,
                    'shipping_cost' => 12000,
                    'quantities' => [$cartItem->id => 10],
                ],
                [
                    'recipient_name' => 'Cabang B',
                    'address' => 'Jl. Alamat B No. 15, Surabaya',
                    'district_id' => 222,
                    'shipping_cost' => 18000,
                    'quantities' => [$cartItem->id => 20],
                ],
            ],
        ]);

        $order = Order::firstOrFail();

        $this->assertSame('30000.00', $order->shipping_cost);

        $this->assertSame(
            ['12000.00', '18000.00'],
            $order->shipments()->orderBy('id')->pluck('shipping_cost')->all(),
        );

        $this->assertSame(
            [111, 222],
            $order->shipments()->orderBy('id')->pluck('destination_district_id')->all(),
        );
    }

    /**
     * Tanpa API key, endpoint estimasi menolak dengan pesan jelas.
     */
    public function test_estimate_endpoint_unavailable_without_api_key(): void
    {
        $response = $this->actingAs($this->customer)->postJson(route('cart.shipping.estimate'), [
            'courier' => 'jnt',
            'destinations' => [['district_id' => 1234]],
        ]);

        $response->assertStatus(503);
    }

    /**
     * Endpoint estimasi menghitung bobot dari berat produk x jumlah keranjang
     * dan mengembalikan layanan yang diurutkan dari termurah.
     */
    public function test_estimate_endpoint_returns_services_sorted_by_cost(): void
    {
        $this->configureRajaOngkir();

        $product = Product::factory()->create(['weight_grams' => 250]);

        CartItem::factory()->create([
            'user_id' => $this->customer->id,
            'product_id' => $product->id,
            'quantity' => 4,
        ]);

        Http::fake([
            'rajaongkir.komerce.id/api/v1/calculate/district/domestic-cost' => Http::response($this->costPayload(20000)),
        ]);

        $response = $this->actingAs($this->customer)->postJson(route('cart.shipping.estimate'), [
            'courier' => 'jnt',
            'destinations' => [['district_id' => 1234]],
        ]);

        $response->assertOk();
        $response->assertJsonPath('courier', 'jnt');
        // Urutan termurah dulu: OKE (15.000) sebelum REG (20.000).
        $response->assertJsonPath('services.0.service', 'OKE');
        $response->assertJsonPath('services.0.cost', 15000);
        $response->assertJsonPath('services.1.service', 'REG');
        $response->assertJsonPath('services.1.cost', 20000);

        // Bobot: 4 pcs x 250 gram. Percobaan pertama meminta semua ekspedisi API sekaligus.
        Http::assertSent(fn ($request) => $request->url() === 'https://rajaongkir.komerce.id/api/v1/calculate/district/domestic-cost'
            && $request['weight'] === 1000
            && $request['courier'] === 'jnt:pos'
            && (string) $request['destination'] === '1234'
            && (string) $request['origin'] === '31555');
    }

    /**
     * Pada pesanan terbagi, ongkir tiap tujuan dijumlahkan; layanan yang tidak
     * tersedia di salah satu tujuan gugur dari daftar pilihan.
     */
    public function test_estimate_endpoint_merges_services_across_destinations(): void
    {
        $this->configureRajaOngkir();

        CartItem::factory()->create([
            'user_id' => $this->customer->id,
            'quantity' => 10,
        ]);

        Http::fake([
            'rajaongkir.komerce.id/api/v1/calculate/district/domestic-cost' => Http::sequence()
                ->push($this->costPayload(12000))
                ->push([
                    'meta' => ['status' => 'success', 'message' => 'OK'],
                    'data' => [
                        [
                            'code' => 'jnt',
                            'name' => 'J&T Express',
                            'service' => 'REG',
                            'description' => 'Layanan Reguler',
                            'cost' => 18000,
                            'etd' => '2-3 days',
                        ],
                    ],
                ]),
        ]);

        $response = $this->actingAs($this->customer)->postJson(route('cart.shipping.estimate'), [
            'courier' => 'jnt',
            'destinations' => [
                ['district_id' => 111, 'items' => ['4' => 4]],
                ['district_id' => 222, 'items' => ['6' => 6]],
            ],
        ]);

        $response->assertOk();
        $response->assertJsonCount(1, 'services');
        $response->assertJsonPath('services.0.service', 'REG');
        $response->assertJsonPath('services.0.cost', 30000);
        $response->assertJsonPath('services.0.per_destination.0', 12000);
        $response->assertJsonPath('services.0.per_destination.1', 18000);

        Http::assertSentCount(2);
    }

    /**
     * Kegagalan API ongkir dikembalikan sebagai JSON anggun berstatus 502.
     */
    public function test_estimate_endpoint_returns_error_when_api_fails(): void
    {
        $this->configureRajaOngkir();

        CartItem::factory()->create([
            'user_id' => $this->customer->id,
            'quantity' => 2,
        ]);

        Http::fake([
            'rajaongkir.komerce.id/api/v1/calculate/district/domestic-cost' => Http::response([
                'meta' => ['status' => 'error', 'message' => 'API key tidak valid'],
            ], 400),
        ]);

        $response = $this->actingAs($this->customer)->postJson(route('cart.shipping.estimate'), [
            'courier' => 'jnt',
            'destinations' => [['district_id' => 1234]],
        ]);

        $response->assertStatus(502);
        $response->assertJsonStructure(['message']);
    }

    /**
     * Saat ekspedisi tidak melayani rute ke tujuan (respons "not found" dari
     * API), estimasi tetap 200 dengan layanan kosong agar pembeli bisa memilih
     * ekspedisi lain, bukan gagal total.
     */
    public function test_estimate_endpoint_treats_uncovered_route_as_empty_services(): void
    {
        $this->configureRajaOngkir();

        CartItem::factory()->create([
            'user_id' => $this->customer->id,
            'quantity' => 2,
        ]);

        Http::fake([
            'rajaongkir.komerce.id/api/v1/calculate/district/domestic-cost' => Http::response([
                'meta' => ['status' => 'error', 'message' => 'Calculate Domestic Shipping Cost not found'],
            ], 200),
        ]);

        $response = $this->actingAs($this->customer)->postJson(route('cart.shipping.estimate'), [
            'courier' => 'pos',
            'destinations' => [['district_id' => 1234]],
        ]);

        $response->assertOk();
        $response->assertJsonPath('courier', 'pos');
        $response->assertJsonCount(0, 'services');
    }

    /**
     * Pada pesanan terbagi, jika salah satu tujuan tidak dicover ekspedisi
     * tersebut maka seluruh layanan gugur dari pilihan (tidak ada ongkir
     * parsial yang menyesatkan).
     */
    public function test_estimate_endpoint_drops_services_when_a_destination_is_not_covered(): void
    {
        $this->configureRajaOngkir();

        CartItem::factory()->create([
            'user_id' => $this->customer->id,
            'quantity' => 10,
        ]);

        Http::fake(function ($request) {
            if ((string) $request['destination'] === '111') {
                return Http::response([
                    'meta' => ['status' => 'success', 'message' => 'OK'],
                    'data' => [
                        [
                            'code' => 'pos',
                            'name' => 'POS Indonesia',
                            'service' => 'Pos Reguler',
                            'description' => 'Pos Reguler',
                            'cost' => 12000,
                            'etd' => '2-4 days',
                        ],
                    ],
                ]);
            }

            return Http::response([
                'meta' => ['status' => 'error', 'message' => 'Calculate Domestic Shipping Cost not found'],
            ], 404);
        });

        $response = $this->actingAs($this->customer)->postJson(route('cart.shipping.estimate'), [
            'courier' => 'pos',
            'destinations' => [
                ['district_id' => 111, 'items' => ['4' => 4]],
                ['district_id' => 222, 'items' => ['6' => 6]],
            ],
        ]);

        $response->assertOk();
        $response->assertJsonCount(0, 'services');
    }

    /**
     * Satu request mengambil semua ekspedisi API sekaligus; hasil dikembalikan
     * terpisah per ekspedisi sehingga pergantian kartu ekspedisi di checkout
     * tidak perlu hit API baru. Ekspedisi manual (SPX, Indah Cargo, Baraka)
     * tidak pernah ikut request API maupun dikelompokkan sebagai layanan.
     */
    public function test_estimate_returns_services_grouped_by_courier(): void
    {
        $this->configureRajaOngkir();

        CartItem::factory()->create([
            'user_id' => $this->customer->id,
            'quantity' => 2,
        ]);

        Http::fake([
            'rajaongkir.komerce.id/api/v1/calculate/district/domestic-cost' => Http::response([
                'meta' => ['status' => 'success', 'message' => 'OK'],
                'data' => [
                    [
                        'code' => 'jnt',
                        'name' => 'J&T Express',
                        'service' => 'EZ',
                        'description' => 'EZ',
                        'cost' => 12000,
                        'etd' => '2-3 days',
                    ],
                    [
                        'code' => 'pos',
                        'name' => 'POS Indonesia',
                        'service' => 'Pos Reguler',
                        'description' => 'Pos Reguler',
                        'cost' => 15000,
                        'etd' => '2-4 days',
                    ],
                    [
                        'code' => 'spx',
                        'name' => 'SPX Express',
                        'service' => 'STANDARD',
                        'description' => 'SPX Standard',
                        'cost' => 10000,
                        'etd' => '2-5 days',
                    ],
                ],
            ]),
        ]);

        $response = $this->actingAs($this->customer)->postJson(route('cart.shipping.estimate'), [
            'courier' => 'jnt',
            'destinations' => [['district_id' => 1234]],
        ]);

        $response->assertOk();
        $response->assertJsonPath('services.0.service', 'EZ');
        $response->assertJsonPath('couriers.jnt.0.service', 'EZ');
        $response->assertJsonPath('couriers.pos.0.service', 'Pos Reguler');
        $response->assertJsonMissingPath('couriers.spx');

        Http::assertSentCount(1);
        Http::assertSent(fn ($request) => $request['courier'] === 'jnt:pos');
    }

    /**
     * Saat data ekspedisi pilihan belum kembali dari API (feed bolong), request
     * diulang dengan menyasar ekspedisi tersebut sampai datanya ada.
     */
    public function test_estimate_retries_when_requested_courier_is_missing(): void
    {
        $this->configureRajaOngkir();

        CartItem::factory()->create([
            'user_id' => $this->customer->id,
            'quantity' => 2,
        ]);

        Http::fake([
            'rajaongkir.komerce.id/api/v1/calculate/district/domestic-cost' => Http::sequence()
                ->push([
                    'meta' => ['status' => 'success', 'message' => 'OK'],
                    'data' => [
                        ['code' => 'jnt', 'name' => 'J&T Express', 'service' => 'EZ', 'description' => 'EZ', 'cost' => 12000, 'etd' => '2-3 days'],
                    ],
                ])
                ->push([
                    'meta' => ['status' => 'success', 'message' => 'OK'],
                    'data' => [
                        ['code' => 'pos', 'name' => 'POS Indonesia', 'service' => 'Pos Reguler', 'description' => 'Pos Reguler', 'cost' => 15000, 'etd' => '2-4 days'],
                    ],
                ]),
        ]);

        $response = $this->actingAs($this->customer)->postJson(route('cart.shipping.estimate'), [
            'courier' => 'pos',
            'destinations' => [['district_id' => 1234]],
        ]);

        $response->assertOk();
        $response->assertJsonPath('services.0.service', 'Pos Reguler');
        // Data ekspedisi lain dari percobaan pertama tetap dipertahankan.
        $response->assertJsonPath('couriers.jnt.0.service', 'EZ');

        Http::assertSentCount(2);
        Http::assertSent(fn ($request) => $request['courier'] === 'pos');
    }

    /**
     * Setelah percobaan habis, estimasi tetap 200 tanpa layanan ekspedisi
     * tersebut, dan kegagalan per rute diingat 60 detik agar permintaan
     * berikutnya tidak membakar kuota API.
     */
    public function test_estimate_gives_up_after_max_attempts_and_remembers_failure(): void
    {
        $this->configureRajaOngkir();

        CartItem::factory()->create([
            'user_id' => $this->customer->id,
            'quantity' => 2,
        ]);

        $onlyJnt = [
            'meta' => ['status' => 'success', 'message' => 'OK'],
            'data' => [
                ['code' => 'jnt', 'name' => 'J&T Express', 'service' => 'EZ', 'description' => 'EZ', 'cost' => 12000, 'etd' => '2-3 days'],
            ],
        ];

        Http::fake([
            'rajaongkir.komerce.id/api/v1/calculate/district/domestic-cost' => Http::response($onlyJnt),
        ]);

        $payload = [
            'courier' => 'pos',
            'destinations' => [['district_id' => 1234]],
        ];

        $response = $this->actingAs($this->customer)->postJson(route('cart.shipping.estimate'), $payload);

        $response->assertOk();
        $response->assertJsonCount(0, 'services');
        $response->assertJsonCount(0, 'couriers.pos');
        // Data J&T dari percobaan pertama tetap dikirim untuk kartu ekspedisi.
        $response->assertJsonPath('couriers.jnt.0.service', 'EZ');
        Http::assertSentCount(3);

        // Permintaan berikutnya dalam 60 detik hanya memakai 1 request.
        $this->actingAs($this->customer)
            ->postJson(route('cart.shipping.estimate'), $payload)
            ->assertOk();

        Http::assertSentCount(4);
    }

    /**
     * Daftar provinsi di-cache; dua permintaan berturut hanya memanggil API sekali.
     */
    public function test_provinces_are_cached(): void
    {
        $this->configureRajaOngkir();

        Http::fake([
            'rajaongkir.komerce.id/api/v1/destination/province' => Http::response($this->provincePayload()),
        ]);

        $this->actingAs($this->customer)
            ->getJson(route('cart.shipping.provinces'))
            ->assertOk()
            ->assertJsonPath('data.0.name', 'DKI JAKARTA');

        $this->actingAs($this->customer)
            ->getJson(route('cart.shipping.provinces'))
            ->assertOk()
            ->assertJsonCount(2, 'data');

        Http::assertSentCount(1);
    }

    /**
     * Endpoint kota menerima ID provinsi dari route parameter.
     */
    public function test_cities_endpoint_uses_province_id(): void
    {
        $this->configureRajaOngkir();

        Http::fake([
            'rajaongkir.komerce.id/api/v1/destination/city/1' => Http::response([
                'meta' => ['status' => 'success', 'message' => 'OK'],
                'data' => [
                    ['id' => 1360, 'name' => 'JAKARTA SELATAN'],
                ],
            ]),
        ]);

        $this->actingAs($this->customer)
            ->getJson(route('cart.shipping.cities', 1))
            ->assertOk()
            ->assertJsonPath('data.0.id', 1360);

        Http::fake([
            'rajaongkir.komerce.id/api/v1/destination/district/1360' => Http::response([
                'meta' => ['status' => 'success', 'message' => 'OK'],
                'data' => [
                    ['id' => 1234, 'name' => 'TEBET'],
                ],
            ]),
        ]);

        $this->actingAs($this->customer)
            ->getJson(route('cart.shipping.districts', 1360))
            ->assertOk()
            ->assertJsonPath('data.0.id', 1234);
    }

    /**
     * Pesan WhatsApp memuat info ekspedisi dan estimasi ongkir pesanan.
     */
    public function test_whatsapp_message_includes_courier_and_shipping_cost(): void
    {
        CartItem::factory()->create([
            'user_id' => $this->customer->id,
            'quantity' => 2,
        ]);

        $response = $this->actingAs($this->customer)->post(route('cart.checkout'), [
            'customer_name' => 'Budi Santoso',
            'customer_phone' => '081234567890',
            'customer_address' => 'Jl. Melati No. 1, Bandung',
            'courier' => 'jnt',
            'courier_service' => 'REG',
            'shipping_cost' => '15000',
        ]);

        $response->assertRedirect();

        $redirectUrl = $response->headers->get('Location');
        $decoded = urldecode($redirectUrl);

        $this->assertStringContainsString('J&T Express - REG', $decoded);
        $this->assertStringContainsString('Estimasi Ongkir: Rp 15.000', $decoded);
        $this->assertStringContainsString('ESTIMASI TOTAL BAYAR (produk + ongkir)', $decoded);

        $this->assertSame(1, Shipment::count());
    }

    /**
     * Halaman checkout menampilkan enam ekspedisi: dua dengan estimasi API
     * (J&T, POS) dan empat manual yang tarifnya dikonfirmasi Admin
     * (SPX, Indah Cargo, Baraka, Opsional/Lainnya).
     */
    public function test_checkout_page_lists_cargo_couriers_with_admin_pricing(): void
    {
        CartItem::factory()->create([
            'user_id' => $this->customer->id,
            'quantity' => 1,
        ]);

        $response = $this->actingAs($this->customer)->get(route('cart.checkout.form'));

        $response->assertSuccessful();
        $response->assertSee('J&T Express');
        $response->assertSee('POS Indonesia');
        $response->assertSee('SPX Express');
        $response->assertSee('Indah Cargo');
        $response->assertSee('Baraka');
        $response->assertSee('Opsional/Lainnya');
        $response->assertSee('Ongkir via Admin');
        $this->assertSame(6, substr_count($response->getContent(), 'name="courier" value='));
    }

    /**
     * Hanya J&T dan POS yang tarifnya diambil dari API ongkir. SPX, Indah
     * Cargo, Baraka, dan Opsional/Lainnya tarifnya dikonfirmasi Admin lewat
     * WhatsApp.
     */
    public function test_only_jnt_and_pos_use_api_shipping_rates(): void
    {
        $this->assertSame(['jnt', 'pos'], array_keys(RajaOngkirClient::COURIERS));
        $this->assertSame(['spx', 'indah', 'baraka', 'lainnya'], array_keys(RajaOngkirClient::MANUAL_COURIERS));

        $this->assertTrue(RajaOngkirClient::isManualCourier('spx'));
        $this->assertTrue(RajaOngkirClient::isManualCourier('indah'));
        $this->assertTrue(RajaOngkirClient::isManualCourier('baraka'));
        $this->assertTrue(RajaOngkirClient::isManualCourier('lainnya'));
        $this->assertFalse(RajaOngkirClient::isManualCourier('jnt'));
        $this->assertFalse(RajaOngkirClient::isManualCourier('pos'));

        $this->assertSame(
            ['jnt', 'pos', 'spx', 'indah', 'baraka', 'lainnya'],
            array_keys(RajaOngkirClient::ALL_COURIERS),
        );
    }

    /**
     * Cargo manual bisa dipesan tanpa tarif API; ongkir disimpan 0 dan Admin
     * yang mengonfirmasi biayanya lewat WhatsApp.
     */
    public function test_checkout_accepts_manual_cargo_courier_without_shipping_cost(): void
    {
        CartItem::factory()->create([
            'user_id' => $this->customer->id,
            'quantity' => 2,
        ]);

        $response = $this->actingAs($this->customer)->post(route('cart.checkout'), [
            'customer_name' => 'Budi Santoso',
            'customer_phone' => '081234567890',
            'customer_address' => 'Jl. Melati No. 1, Bandung',
            'courier' => 'indah',
        ]);

        $response->assertRedirect();

        $order = Order::firstOrFail();
        $shipment = $order->shipments()->firstOrFail();

        $this->assertSame('indah', $order->courier);
        $this->assertSame('0.00', $order->shipping_cost);
        $this->assertSame('0.00', $shipment->shipping_cost);
    }

    /**
     * Kurir dengan ongkir manual tidak mewajibkan lokasi RajaOngkir meski API
     * sudah dikonfigurasi untuk kurir lain.
     */
    public function test_manual_courier_checkout_does_not_require_rajaongkir_location(): void
    {
        $this->configureRajaOngkir();

        CartItem::factory()->create([
            'user_id' => $this->customer->id,
            'quantity' => 1,
        ]);

        $response = $this->actingAs($this->customer)->post(route('cart.checkout'), [
            'customer_name' => 'Budi Santoso',
            'customer_phone' => '081234567890',
            'customer_address' => 'Jl. Melati No. 1, Bandung',
            'district_id' => '',
            'subdistrict_id' => '',
            'courier' => 'spx',
        ]);

        $response->assertRedirect();
        $response->assertSessionHasNoErrors();
        $this->assertDatabaseHas('shipments', [
            'destination_district_id' => null,
            'destination_subdistrict_id' => null,
        ]);

        $decoded = urldecode($response->headers->get('Location'));

        $this->assertStringContainsString('SPX Express', $decoded);
        $this->assertStringContainsString('dihitung Admin', $decoded);
    }

    /**
     * SPX tidak memakai tarif API, jadi pesanannya tetap bisa dibuat tanpa
     * estimasi ongkir; biayanya dikonfirmasi Admin lewat WhatsApp.
     */
    public function test_checkout_accepts_spx_courier_without_shipping_cost(): void
    {
        CartItem::factory()->create([
            'user_id' => $this->customer->id,
            'quantity' => 2,
        ]);

        $response = $this->actingAs($this->customer)->post(route('cart.checkout'), [
            'customer_name' => 'Budi Santoso',
            'customer_phone' => '081234567890',
            'customer_address' => 'Jl. Melati No. 1, Bandung',
            'courier' => 'spx',
        ]);

        $response->assertRedirect();

        $order = Order::firstOrFail();
        $shipment = $order->shipments()->firstOrFail();

        $this->assertSame('spx', $order->courier);
        $this->assertSame('0.00', $order->shipping_cost);
        $this->assertSame('0.00', $shipment->shipping_cost);

        $decoded = urldecode($response->headers->get('Location'));

        $this->assertStringContainsString('SPX Express', $decoded);
        $this->assertStringContainsString('dihitung Admin', $decoded);
    }

    /**
     * Opsional/Lainnya bisa dipilih untuk ekspedisi yang tidak ada di daftar;
     * ongkirnya dikonfirmasi Admin lewat WhatsApp.
     */
    public function test_checkout_accepts_lainnya_courier_without_shipping_cost(): void
    {
        CartItem::factory()->create([
            'user_id' => $this->customer->id,
            'quantity' => 1,
        ]);

        $response = $this->actingAs($this->customer)->post(route('cart.checkout'), [
            'customer_name' => 'Budi Santoso',
            'customer_phone' => '081234567890',
            'customer_address' => 'Jl. Melati No. 1, Bandung',
            'courier' => 'lainnya',
        ]);

        $response->assertRedirect();

        $order = Order::firstOrFail();
        $shipment = $order->shipments()->firstOrFail();

        $this->assertSame('lainnya', $order->courier);
        $this->assertSame('0.00', $order->shipping_cost);
        $this->assertSame('0.00', $shipment->shipping_cost);

        $decoded = urldecode($response->headers->get('Location'));

        $this->assertStringContainsString('Opsional/Lainnya', $decoded);
        $this->assertStringContainsString('dihitung Admin', $decoded);
    }

    /**
     * Endpoint estimasi hanya melayani ekspedisi API, bukan ekspedisi manual.
     */
    public function test_estimate_endpoint_rejects_manual_cargo_courier(): void
    {
        $this->configureRajaOngkir();

        foreach (['spx', 'indah', 'baraka', 'lainnya'] as $courier) {
            $response = $this->actingAs($this->customer)->postJson(route('cart.shipping.estimate'), [
                'courier' => $courier,
                'destinations' => [['district_id' => 1234]],
            ]);

            $response->assertStatus(422);
        }
    }

    /**
     * Checkout menampilkan langkah kelurahan/desa agar estimasi memakai ID
     * subdistrict yang tarifnya lebih lengkap (termasuk POS).
     */
    public function test_checkout_page_shows_subdistrict_step(): void
    {
        $this->configureRajaOngkir();

        CartItem::factory()->create([
            'user_id' => $this->customer->id,
            'quantity' => 1,
        ]);

        $response = $this->actingAs($this->customer)->get(route('cart.checkout.form'));

        $response->assertSuccessful();
        $response->assertSee('Kelurahan / Desa');
        $response->assertSee('name="subdistrict_id"', false);
        $response->assertSee('data-level="subdistrict"', false);
    }

    /**
     * Endpoint kelurahan mengembalikan daftar desa pada kecamatan terpilih.
     */
    public function test_subdistricts_endpoint_returns_villages(): void
    {
        $this->configureRajaOngkir();

        Http::fake([
            'rajaongkir.komerce.id/api/v1/destination/sub-district/1272' => Http::response([
                'meta' => ['status' => 'success', 'message' => 'OK'],
                'data' => [
                    ['id' => 16939, 'name' => 'SUKAHAJI', 'zip_code' => '45471'],
                ],
            ]),
        ]);

        $this->actingAs($this->customer)
            ->getJson(route('cart.shipping.subdistricts', 1272))
            ->assertOk()
            ->assertJsonPath('data.0.id', 16939)
            ->assertJsonPath('data.0.name', 'SUKAHAJI');
    }

    /**
     * Bila origin kelurahan toko dikonfigurasi dan tujuan punya subdistrict_id,
     * estimasi memakai endpoint subdistrict, bukan endpoint district lama.
     */
    public function test_estimate_uses_subdistrict_endpoint_when_configured(): void
    {
        config([
            'services.rajaongkir.key' => 'raja-test-key',
            'services.rajaongkir.origin_district_id' => 1272,
            'services.rajaongkir.origin_subdistrict_id' => 16939,
        ]);

        $product = Product::factory()->create(['weight_grams' => 250]);

        CartItem::factory()->create([
            'user_id' => $this->customer->id,
            'product_id' => $product->id,
            'quantity' => 2,
        ]);

        Http::fake([
            'rajaongkir.komerce.id/api/v1/calculate/domestic-cost' => Http::response($this->costPayload(20000)),
        ]);

        $response = $this->actingAs($this->customer)->postJson(route('cart.shipping.estimate'), [
            'courier' => 'jnt',
            'destinations' => [['district_id' => 1234, 'subdistrict_id' => 5678]],
        ]);

        $response->assertOk();
        $response->assertJsonPath('services.0.service', 'OKE');

        Http::assertSent(fn ($request) => $request->url() === 'https://rajaongkir.komerce.id/api/v1/calculate/domestic-cost'
            && $request['origin'] === 16939
            && $request['destination'] === 5678
            && $request['weight'] === 500
            && $request['courier'] === 'jnt:pos');
    }

    /**
     * Tujuan tanpa subdistrict_id tetap memakai endpoint district agar data
     * lama/klien lama tidak langsung rusak.
     */
    public function test_estimate_falls_back_to_district_endpoint_without_subdistrict(): void
    {
        config([
            'services.rajaongkir.key' => 'raja-test-key',
            'services.rajaongkir.origin_district_id' => 1272,
            'services.rajaongkir.origin_subdistrict_id' => 16939,
        ]);

        CartItem::factory()->create([
            'user_id' => $this->customer->id,
            'quantity' => 1,
        ]);

        Http::fake([
            'rajaongkir.komerce.id/api/v1/calculate/district/domestic-cost' => Http::response($this->costPayload(20000)),
        ]);

        $response = $this->actingAs($this->customer)->postJson(route('cart.shipping.estimate'), [
            'courier' => 'jnt',
            'destinations' => [['district_id' => 1234]],
        ]);

        $response->assertOk();

        Http::assertSent(fn ($request) => $request->url() === 'https://rajaongkir.komerce.id/api/v1/calculate/district/domestic-cost'
            && $request['origin'] === 1272
            && $request['destination'] === 1234);
    }
}
