<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class StorefrontPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_product_detail_page_can_be_rendered(): void
    {
        $product = Product::factory()->create(['is_active' => true]);

        $response = $this->get(route('product.show', $product->slug));

        $response->assertStatus(200);
        $response->assertSee($product->name);
    }

    public function test_ready_stock_share_message_lists_each_variant_size_and_stock(): void
    {
        $product = Product::factory()->create([
            'slug' => 'mukena-ready-stock',
            'type' => Product::TYPE_READY_STOCK,
            'is_active' => true,
        ]);
        ProductVariant::factory()->for($product)->create([
            'color' => 'Hitam',
            'size' => 'S',
            'stock' => 2,
        ]);
        ProductVariant::factory()->for($product)->create([
            'color' => 'Hitam',
            'size' => 'M',
            'stock' => 3,
        ]);

        $response = $this->get(route('product.show', $product->slug));

        $response->assertOk();
        $shareMessage = $this->whatsappShareMessage($response->getContent());
        $this->assertStringContainsString("• Hitam\n  S = 2 pcs\n  M = 3 pcs", $shareMessage);
    }

    public function test_pre_order_share_message_lists_available_variant_sizes_without_stock(): void
    {
        $product = Product::factory()->create([
            'slug' => 'mukena-pre-order',
            'type' => Product::TYPE_PRE_ORDER,
            'is_active' => true,
        ]);
        ProductVariant::factory()->for($product)->create([
            'color' => 'Putih',
            'size' => 'S',
            'stock' => 7,
        ]);
        ProductVariant::factory()->for($product)->create([
            'color' => 'Putih',
            'size' => 'M',
            'stock' => 9,
        ]);

        $response = $this->get(route('product.show', $product->slug));

        $response->assertOk();
        $shareMessage = $this->whatsappShareMessage($response->getContent());
        $this->assertStringContainsString("• Putih\n  S\n  M", $shareMessage);
        $this->assertDoesNotMatchRegularExpression('/\b(?:S|M)\s*=\s*\d+\s*pcs\b/', $shareMessage);
    }

    public function test_product_share_metadata_uses_public_site_url_and_r2_image(): void
    {
        $product = Product::factory()->create([
            'slug' => 'mukena-share-preview',
            'is_active' => true,
        ]);
        $imageUrl = 'https://images.example-r2.dev/products/mukena-share-preview.jpg';
        ProductImage::factory()->for($product)->create([
            'image_path' => $imageUrl,
            'is_primary' => true,
        ]);

        $response = $this->get(route('product.show', $product->slug));

        $response->assertOk();
        $response->assertSee('content="http://127.0.0.1:8000/produk/mukena-share-preview"', false);
        $response->assertSee('property="og:image" content="'.$imageUrl.'"', false);
        $response->assertSee('property="og:image:secure_url" content="'.$imageUrl.'"', false);
        $response->assertSee('name="twitter:image" content="'.$imageUrl.'"', false);
        $response->assertSee('property="og:url" content="http://127.0.0.1:8000/produk/mukena-share-preview"', false);
    }

    public function test_product_folder_images_are_shown_in_the_product_detail_gallery(): void
    {
        Storage::fake('public');

        $product = Product::factory()->create([
            'name' => 'AINUN MUKENA by Ragella',
            'slug' => 'ainun-mukena-by-ragella',
            'is_active' => true,
        ]);
        $mainImageUrl = asset('images/product_images/mukena-ainun/photo_2026-10-27_10-15-29.jpg');
        $secondImageUrl = asset('images/product_images/mukena-ainun/photo_2026-10-27_10-16-12.jpg');

        $this->assertSame($mainImageUrl, $product->primary_image_url);

        $response = $this->get(route('product.show', $product->slug));

        $response->assertOk();
        $response->assertSee($mainImageUrl, false);
        $response->assertSee($secondImageUrl, false);

        $catalogResponse = $this->get(route('catalog.index'));

        $catalogResponse->assertOk();
        $catalogResponse->assertSee($mainImageUrl, false);
    }

    public function test_product_image_folders_match_slugs_with_brand_names_and_reordered_words(): void
    {
        Storage::fake('public');

        $productImageBySlug = [
            'zaiya-mukena-by-ragela' => 'mukena-zaiya/photo_2026-10-27_10-19-08.jpg',
            'dania-mukena-by-ragella' => 'mukena-dania/photo_2026-10-27_10-17-50.jpg',
            'ainun-mukena-by-ragella' => 'mukena-ainun/photo_2026-10-27_10-15-29.jpg',
            'havia-mukena-by-ragella' => 'mukena-havia/photo_2026-10-27_10-09-25.jpg',
            'mukena-habibah-by-ragela-hijab' => 'mukena-habibah/photo_2026-10-27_10-05-53.jpg',
        ];

        foreach ($productImageBySlug as $slug => $imagePath) {
            $product = new Product(['slug' => $slug]);

            $this->assertSame(asset('images/product_images/'.$imagePath), $product->primary_image_url);
        }
    }

    public function test_admin_uploaded_primary_image_takes_precedence_over_matching_product_folder(): void
    {
        $product = Product::factory()->create([
            'name' => 'AINUN MUKENA by Ragella',
            'slug' => 'ainun-mukena-by-ragella',
        ]);
        $primaryImage = ProductImage::factory()->create([
            'product_id' => $product->id,
            'image_path' => 'images/logo.png',
            'is_primary' => true,
        ]);

        $this->assertSame($primaryImage->url, $product->primary_image_url);
    }

    public function test_missing_local_product_image_uses_store_logo_fallback(): void
    {
        config(['filesystems.disks.public.driver' => 'local']);
        Storage::fake('public');

        $this->assertSame(
            asset('images/logo.png'),
            ProductImage::resolveUrl('images/product_images/missing/photo.jpg'),
        );
    }

    public function test_navigation_omits_separate_stock_type_links_and_shows_customer_pages_when_authenticated(): void
    {
        $customer = User::factory()->create();

        $response = $this->actingAs($customer)->get(route('home'));

        $response->assertOk();
        $navigationHtml = $this->navigationHtml($response->getContent());

        $this->assertStringContainsString('href="'.route('orders.history').'"', $navigationHtml);
        $this->assertStringContainsString('href="'.route('orders.billing.index').'"', $navigationHtml);
        $this->assertStringNotContainsString('href="'.route('profile.edit').'"', $navigationHtml);
        $this->assertStringNotContainsString('Admin Panel Filament', $navigationHtml);
        $this->assertStringNotContainsString('Ready Stock', $navigationHtml);
        $this->assertStringNotContainsString('Pre-Order (PO)', $navigationHtml);
        $this->assertStringNotContainsString('Riwayat Pesanan Saya', $navigationHtml);
        $this->assertDoesNotMatchRegularExpression('/href="[^"]*\?type=(ready_stock|pre_order)/', $navigationHtml);
    }

    public function test_guest_navigation_omits_customer_pages_and_separate_stock_type_links(): void
    {
        $response = $this->get(route('home'));

        $response->assertOk();
        $navigationHtml = $this->navigationHtml($response->getContent());

        $this->assertStringNotContainsString('Riwayat Pesanan', $navigationHtml);
        $this->assertStringNotContainsString('Rincian Tagihan', $navigationHtml);
        $this->assertStringNotContainsString('Ready Stock', $navigationHtml);
        $this->assertStringNotContainsString('Pre-Order (PO)', $navigationHtml);
        $this->assertDoesNotMatchRegularExpression('/href="[^"]*\?type=(ready_stock|pre_order)/', $navigationHtml);
    }

    public function test_home_page_shows_mitra_reguler_level_for_mitra_users(): void
    {
        $mitra = User::factory()->create(['role' => User::ROLE_MITRA]);

        $response = $this->actingAs($mitra)->get(route('home'));

        $response->assertOk();
        $response->assertSee('Mitra Reguler');
    }

    private function navigationHtml(string $html): string
    {
        preg_match_all('/<nav\b[^>]*>(.*?)<\/nav>/s', $html, $navigationMatches);

        return implode("\n", $navigationMatches[1]);
    }

    private function whatsappShareMessage(string $html): string
    {
        preg_match('/href="(https:\/\/wa\.me\/\?text=[^"]+)"/', $html, $matches);
        $this->assertNotEmpty($matches[1] ?? null, 'Expected the page to render a WhatsApp share link.');

        $shareUrl = html_entity_decode($matches[1], ENT_QUOTES);
        $query = parse_url($shareUrl, PHP_URL_QUERY);

        return rawurldecode(substr((string) $query, strlen('text=')));
    }

    public function test_product_detail_page_returns_not_found_for_inactive_product(): void
    {
        $product = Product::factory()->create(['is_active' => false]);

        $response = $this->get(route('product.show', $product->slug));

        $response->assertStatus(404);
    }

    public function test_product_detail_page_shows_share_options(): void
    {
        $product = Product::factory()->create(['is_active' => true]);

        $response = $this->get(route('product.show', $product->slug));

        $response->assertStatus(200);
        $response->assertSee('https://wa.me/?text=', false);
        $response->assertSee('https://t.me/share/url?url=', false);
        $response->assertSee('id="instagramShareButton"', false);
        $response->assertSee('id="copyShareButton"', false);
    }

    public function test_product_share_message_and_open_graph_preview_are_rendered(): void
    {
        $product = Product::factory()->create(['is_active' => true]);

        $response = $this->get(route('product.show', $product->slug));

        $response->assertStatus(200);

        // Open Graph: link share menampilkan gambar & info produk sebagai pratinjau
        $response->assertSee('<meta property="og:image" content="http://127.0.0.1:8000/images/logo.png">', false);
        $response->assertSee('<meta property="og:title" content="'.e($product->name).'">', false);
        $shareUrl = 'http://127.0.0.1:8000/produk/'.$product->slug;
        $response->assertSee('<meta property="og:url" content="'.$shareUrl.'">', false);
        $response->assertSee('<meta name="twitter:card" content="summary_large_image">', false);

        // Pesan share: nama produk ditebalkan dan format pesan multi-baris
        $response->assertSee('https://wa.me/?text='.rawurlencode('✨ *'.$product->name.'*'), false);
        $this->assertMatchesRegularExpression('/wa\.me\/\?text=[^"]*%0A/', $response->getContent());
        $this->assertStringContainsString($shareUrl, $this->whatsappShareMessage($response->getContent()));
    }

    public function test_login_page_can_be_rendered(): void
    {
        $response = $this->get(route('login'));

        $response->assertStatus(200);
    }

    public function test_register_page_can_be_rendered(): void
    {
        $response = $this->get(route('register'));

        $response->assertStatus(200);
    }

    public function test_order_history_requires_authentication(): void
    {
        $response = $this->get(route('orders.history'));

        $response->assertRedirect(route('login'));
    }

    public function test_order_history_page_can_be_rendered_for_authenticated_user(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('orders.history'));

        $response->assertStatus(200);
    }

    public function test_cart_page_requires_authentication(): void
    {
        $response = $this->get(route('cart.index'));

        $response->assertRedirect(route('login'));
    }

    public function test_admin_blocked_page_can_be_rendered_for_authenticated_user(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('admin.ngapain-belanja'));

        $response->assertStatus(200);
    }
}
