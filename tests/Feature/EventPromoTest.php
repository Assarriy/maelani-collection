<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Event;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EventPromoTest extends TestCase
{
    use RefreshDatabase;

    private function makeProduct(float $basePrice = 100000): Product
    {
        $category = Category::factory()->create();

        return Product::factory()->create([
            'category_id' => $category->id,
            'base_price' => $basePrice,
        ]);
    }

    /**
     * Event yang sedang berlangsung memakai promo price untuk semua level pembeli.
     */
    public function test_ongoing_event_promo_price_applies_to_every_role(): void
    {
        $product = $this->makeProduct(100000);
        $event = Event::factory()->create();
        $event->products()->attach($product->id, ['promo_price' => 60000]);

        $product->load('events');

        $this->assertEquals(60000, $product->getPriceForUser(null));
        $this->assertEquals(60000, $product->getPriceForUser(User::factory()->create(['role' => User::ROLE_MITRA])));
        $this->assertEquals(60000, $product->getPriceForUser(User::factory()->create(['role' => User::ROLE_PELANGGAN])));
        $this->assertEquals(60000, $product->getPriceForUser(User::factory()->create(['role' => User::ROLE_MITRA])));
        $this->assertEquals(60000, $product->getPriceForUser(User::factory()->create(['role' => User::ROLE_PELANGGAN])));
    }

    /**
     * Harga publik tetap dipakai jika event tidak memberi potongan.
     */
    public function test_account_role_does_not_change_public_price(): void
    {
        $product = $this->makeProduct(100000);
        $event = Event::factory()->create();
        $event->products()->attach($product->id, ['promo_price' => 95000]);

        $product->load('events');

        $agen = User::factory()->create(['role' => User::ROLE_PELANGGAN]);
        $this->assertEquals(95000, $product->getPriceForUser($agen));
    }

    /**
     * Event price yang lebih murah daripada diskon role dipakai.
     */
    public function test_event_price_is_used_for_every_account_role(): void
    {
        $product = $this->makeProduct(100000);
        $event = Event::factory()->create();
        $event->products()->attach($product->id, ['promo_price' => 50000]);

        $product->load('events');

        $reseller = User::factory()->create(['role' => User::ROLE_MITRA]);
        $this->assertEquals(50000, $product->getPriceForUser($reseller));
    }

    /**
     * discount_percent dihitung dari harga normal.
     */
    public function test_discount_percent_is_calculated_from_original_price(): void
    {
        $product = $this->makeProduct(100000);
        $event = Event::factory()->create();
        $event->products()->attach($product->id, ['discount_percent' => 25]);

        $product->load('events');

        $this->assertEquals(75000, $product->getPriceForUser(null));
    }

    /**
     * Jika promo_price dan discount_percent sama-sama diisi, hasil termurah menang.
     */
    public function test_cheaper_of_promo_price_and_discount_percent_wins(): void
    {
        $product = $this->makeProduct(100000);
        $event = Event::factory()->create();
        $event->products()->attach($product->id, [
            'promo_price' => 90000,
            'discount_percent' => 50,
        ]);

        $product->load('events');

        // 90.000 (promo) vs 50.000 (50%) -> 50.000
        $this->assertEquals(50000, $product->getPriceForUser(null));
    }

    /**
     * Promo price yang tidak lebih murah dari harga normal diabaikan.
     */
    public function test_promo_price_not_cheaper_than_original_is_ignored(): void
    {
        $product = $this->makeProduct(100000);
        $event = Event::factory()->create();
        $event->products()->attach($product->id, ['promo_price' => 120000]);

        $product->load('events');

        $this->assertEquals(100000, $product->getPriceForUser(null));
        $this->assertNull($product->getBestEventDiscount());
    }

    /**
     * Event yang belum mulai / sudah berakhir / nonaktif tidak memengaruhi harga.
     */
    public function test_non_ongoing_events_do_not_affect_price(): void
    {
        $product = $this->makeProduct(100000);

        foreach (['upcoming', 'ended', 'inactive'] as $state) {
            $event = Event::factory()->{$state}()->create();
            $event->products()->attach($product->id, ['promo_price' => 50000]);
        }

        $product->load('events');

        $this->assertEquals(100000, $product->getPriceForUser(null));
        $this->assertNull($product->getBestEventDiscount());
    }

    /**
     * Mengambil event termurah saat produk ikut beberapa event berlangsung.
     */
    public function test_best_discount_from_multiple_ongoing_events(): void
    {
        $product = $this->makeProduct(100000);

        $expensiveEvent = Event::factory()->create();
        $expensiveEvent->products()->attach($product->id, ['promo_price' => 80000]);

        $cheapEvent = Event::factory()->create();
        $cheapEvent->products()->attach($product->id, ['promo_price' => 60000]);

        $product->load('events');

        $best = $product->getBestEventDiscount();

        $this->assertNotNull($best);
        $this->assertEquals(60000, $best['price']);
        $this->assertEquals($cheapEvent->id, $best['event']->id);
        $this->assertEquals(40, $best['percent']);
    }

    /**
     * Halaman event tampil untuk event yang sedang berlangsung.
     */
    public function test_ongoing_event_page_is_accessible(): void
    {
        $event = Event::factory()->create(['name' => 'Flash Sale 10.10', 'slug' => 'flash-sale-1010']);
        $product = $this->makeProduct(100000);
        $event->products()->attach($product->id, ['promo_price' => 70000]);

        $response = $this->get(route('event.show', $event->slug));

        $response->assertStatus(200);
        $response->assertSee('Flash Sale 10.10');
        $response->assertSee($product->name);
    }

    /**
     * Halaman event 404 untuk event yang belum mulai, sudah berakhir, atau nonaktif.
     */
    public function test_non_ongoing_event_page_returns_not_found(): void
    {
        $upcoming = Event::factory()->upcoming()->create();
        $ended = Event::factory()->ended()->create();
        $inactive = Event::factory()->inactive()->create();

        $this->get(route('event.show', $upcoming->slug))->assertNotFound();
        $this->get(route('event.show', $ended->slug))->assertNotFound();
        $this->get(route('event.show', $inactive->slug))->assertNotFound();
    }

    /**
     * Section event muncul di homepage saat ada event berlangsung.
     */
    public function test_homepage_shows_event_section_when_event_is_ongoing(): void
    {
        $event = Event::factory()->create(['name' => 'Ramadhan Sale']);
        $product = $this->makeProduct(100000);
        $event->products()->attach($product->id, ['promo_price' => 70000]);

        $response = $this->get(route('home'));

        $response->assertStatus(200);
        $response->assertSee('Ramadhan Sale');
    }

    /**
     * Section event tidak muncul saat tidak ada event berlangsung.
     */
    public function test_homepage_hides_event_section_when_no_ongoing_event(): void
    {
        $event = Event::factory()->ended()->create(['name' => 'Event Kedaluwarsa']);
        $product = $this->makeProduct();
        $event->products()->attach($product->id, ['promo_price' => 50000]);

        $response = $this->get(route('home'));

        $response->assertStatus(200);
        $response->assertDontSee('Event Kedaluwarsa');
    }

    /**
     * Link menu Event tunggal hanya muncul saat ada event berlangsung.
     */
    public function test_navigation_link_only_rendered_for_ongoing_event(): void
    {
        $product = $this->makeProduct();

        $ended = Event::factory()->ended()->create(['name' => 'Event Lama']);
        $ended->products()->attach($product->id, ['promo_price' => 50000]);

        $this->get(route('home'))->assertDontSee(route('event.show', $ended->slug));

        $ongoing = Event::factory()->create(['name' => 'Event Baru']);
        $ongoing->products()->attach($product->id, ['promo_price' => 50000]);

        $this->get(route('home'))->assertSee(route('event.show', $ongoing->slug));
    }
}
