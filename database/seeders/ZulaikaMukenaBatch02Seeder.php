<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class ZulaikaMukenaBatch02Seeder extends Seeder
{
    /**
     * @return array<string, mixed>
     */
    public static function productData(): array
    {
        return [
            'category_slug' => 'mukena',
            'name' => 'ZULAIKA MUKENA BATCH 02',
            'description' => "<p>Hadir dengan sentuhan motif pita cantik yang manis dan elegan 🌸</p>\n<p>Dibuat dari bahan Rayon premium yang lembut dan nyaman, ringan saat dipakai, serta jatuhnya flowy mengikuti gerak, pas untuk kamu yang mengutamakan kenyamanan sekaligus keindahan 💫</p>\n<p><strong>Detail mukena:</strong><br>- Karet elastis di bagian wajah<br>- Tali ikat kepala<br>- Aksen renda halus di bagian muka<br>- Rok dengan pinggang elastis<br>- Cutting longgar, nyaman dipakai<br>- Dilengkapi tas praktis</p>\n<p><strong>Pilihan warna:</strong><br>- Black<br>- White</p>\n<p><strong>Size Reguler:</strong><br>Panjang atasan depan: 115 cm<br>Panjang atasan belakang: 125 cm<br>Panjang rok bawah: 117 cm</p>\n<p><strong>Size Jumbo:</strong><br>Panjang atasan depan: 120 cm<br>Panjang atasan belakang: 130 cm<br>Panjang rok bawahan: 120 cm</p>\n<p><strong>Harga:</strong><br>Reguler: Rp209.000<br>Jumbo: Rp219.000</p>\n<p><strong>Informasi produk:</strong> Pre-Order, tutup PO 29 Oktober 2026<br>Berat: 600 gram</p>",
            'base_price' => 209000,
            'weight_grams' => 600,
            'type' => Product::TYPE_PRE_ORDER,
            'pre_order_close_at' => '2026-10-29 23:59:59',
            'minimum_dp_percentage' => 50.00,
            'is_active' => true,
            'images' => [
                ['image_path' => 'images/product_images/mukena-zulaika/photo_2026-10-27_14-19-18.jpg', 'is_primary' => true, 'sort_order' => 0],
                ['image_path' => 'images/product_images/mukena-zulaika/photo_2026-10-27_14-19-24.jpg', 'is_primary' => false, 'sort_order' => 1],
                ['image_path' => 'images/product_images/mukena-zulaika/photo_2026-10-27_14-20-27.jpg', 'is_primary' => false, 'sort_order' => 2],
                ['image_path' => 'images/product_images/mukena-zulaika/photo_2026-10-27_14-20-37.jpg', 'is_primary' => false, 'sort_order' => 3],
                ['image_path' => 'images/product_images/mukena-zulaika/photo_2026-10-27_14-20-39.jpg', 'is_primary' => false, 'sort_order' => 4],
            ],
            'variants' => [
                ['color' => 'Black', 'size' => 'Reguler', 'sku' => 'ZL02-BLK-REG', 'price' => 209000, 'stock' => 0],
                ['color' => 'Black', 'size' => 'Jumbo', 'sku' => 'ZL02-BLK-JMB', 'price' => 219000, 'stock' => 0],
                ['color' => 'White', 'size' => 'Reguler', 'sku' => 'ZL02-WHT-REG', 'price' => 209000, 'stock' => 0],
                ['color' => 'White', 'size' => 'Jumbo', 'sku' => 'ZL02-WHT-JMB', 'price' => 219000, 'stock' => 0],
            ],
        ];
    }

    public function run(): void
    {
        $productData = self::productData();
        $category = Category::query()->where('slug', $productData['category_slug'])->firstOrFail();
        $slug = Str::slug($productData['name']);

        $product = Product::updateOrCreate(
            ['slug' => $slug],
            [
                'category_id' => $category->id,
                'name' => $productData['name'],
                'slug' => $slug,
                'description' => $productData['description'],
                'base_price' => $productData['base_price'],
                'weight_grams' => $productData['weight_grams'],
                'type' => $productData['type'],
                'pre_order_close_at' => $productData['pre_order_close_at'],
                'minimum_dp_percentage' => $productData['minimum_dp_percentage'],
                'is_active' => $productData['is_active'],
            ],
        );

        foreach ($productData['images'] as $imageData) {
            ProductImage::updateOrCreate(
                [
                    'product_id' => $product->id,
                    'image_path' => $imageData['image_path'],
                ],
                [
                    'sort_order' => $imageData['sort_order'],
                    'is_primary' => $imageData['is_primary'],
                ],
            );
        }

        foreach ($productData['variants'] as $variantData) {
            ProductVariant::updateOrCreate(
                [
                    'product_id' => $product->id,
                    'color' => $variantData['color'],
                    'size' => $variantData['size'],
                ],
                [
                    'sku' => $variantData['sku'],
                    'price' => $variantData['price'],
                    'stock' => $variantData['stock'],
                    'is_active' => true,
                ],
            );
        }
    }
}
