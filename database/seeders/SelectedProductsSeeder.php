<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SelectedProductsSeeder extends Seeder
{
    /**
     * Hanya menyimpan Zaiya, Dania, Ainun, Havia, dan Mukena Habibah.
     *
     * Jalankan: php artisan db:seed --class=SelectedProductsSeeder
     */
    public function run(): void
    {
        $products = $this->products();
        $slugs = array_column($products, 'slug');

        DB::transaction(function () use ($products, $slugs): void {
            // Foreign key cascade membersihkan varian, gambar, keranjang, dan event produk.
            $deletedCount = Product::whereNotIn('slug', $slugs)->delete();

            foreach ($products as $productData) {
                $category = $this->resolveCategory($productData['category_slug']);

                $product = Product::updateOrCreate(
                    ['slug' => $productData['slug']],
                    [
                        'category_id' => $category->id,
                        'name' => $productData['name'],
                        'slug' => $productData['slug'],
                        'description' => $productData['description'],
                        'base_price' => $productData['base_price'],
                        'weight_grams' => $productData['weight_grams'],
                        'type' => $productData['type'],
                        'pre_order_close_at' => null,
                        'minimum_dp_percentage' => 50.00,
                        'is_active' => true,
                    ],
                );

                $this->syncImages($product, $productData['image_folder'], $productData['image_files']);
                $this->syncVariants($product, $productData['variants']);
            }

            $this->command?->info("Produk lain dihapus: {$deletedCount}. Produk terpilih: ".count($products).'.');
        });
    }

    private function resolveCategory(string $slug): Category
    {
        return Category::firstOrCreate(
            ['slug' => $slug],
            [
                'name' => Str::headline($slug),
                'description' => 'Koleksi mukena Maelani Collection.',
                'sort_order' => 5,
                'is_active' => true,
            ],
        );
    }

    /**
     * @param  list<string>  $filenames
     */
    private function syncImages(Product $product, string $folder, array $filenames): void
    {
        $imagePaths = [];

        foreach ($filenames as $sortOrder => $filename) {
            $imagePath = "images/product_images/{$folder}/{$filename}";
            $imagePaths[] = $imagePath;

            ProductImage::updateOrCreate(
                [
                    'product_id' => $product->id,
                    'image_path' => $imagePath,
                ],
                [
                    'sort_order' => $sortOrder,
                    'is_primary' => $sortOrder === 0,
                ],
            );
        }

        $product->images()->whereNotIn('image_path', $imagePaths)->delete();
    }

    /**
     * @param  list<array{color: string, size: string|null, price: int|null, stock: int}>  $variants
     */
    private function syncVariants(Product $product, array $variants): void
    {
        $variantIds = [];

        foreach ($variants as $variantData) {
            $variant = ProductVariant::firstOrNew([
                'product_id' => $product->id,
                'color' => $variantData['color'],
                'size' => $variantData['size'],
            ]);

            if (! $variant->exists) {
                $variant->sku = Str::upper(Str::random(8));
                // Stok existing tidak ditimpa agar menjalankan ulang seeder tidak mengubah inventory.
                $variant->stock = $variantData['stock'];
            }

            $variant->price = $variantData['price'];
            $variant->is_active = true;
            $variant->save();

            $variantIds[] = $variant->id;
        }

        $product->variants()->whereNotIn('id', $variantIds)->delete();
    }

    /**
     * @return list<array{
     *     category_slug: string,
     *     name: string,
     *     slug: string,
     *     description: string,
     *     base_price: int,
     *     weight_grams: int,
     *     type: string,
     *     image_folder: string,
     *     image_files: list<string>,
     *     variants: list<array{color: string, size: string|null, price: int|null, stock: int}>
     * }>
     */
    private function products(): array
    {
        return [
            [
                'category_slug' => 'mukena',
                'name' => 'Zaiya Mukena By Maelani Collection',
                'slug' => 'zaiya-mukena-by-maelani-collection',
                'description' => "<p>Bismillah</p>\n<p>Siapa yang ga sabar nunggu mukena mewah ini hadir kembali 😍</p>\n<p>Taraaaa.... Hadir kembali nih buat bunda sekalian<br>Zaiya Mukena By Maelani Collection</p>\n<p>Mukena model setelan atas-bawah, dibalut dengan motif mewah ala ala timur tengah<br>yang kainnya bertekstur lembut.</p>\n<p>Zaiya mukena ini berbahan Yukata Dobby (matching motif) Merupakan jenis kain yang bermotif dengan melalui proses tenun dobby, dibuat dari campuran serat katun dan polyester, bahan kain adem, flowy, halus dan tidak nerawang.</p>\n<p>tekstur kainnya itu sangaat cantik, terdapat tenunan yang mewah dan berkelas.</p>\n<p>Harga spesial menyambut bulan suci Ramadhan,Mukena cantik ini dari harga Rp.279.000<br>Zaiya dilengkapi tas simple</p>\n<p><strong>Warna Zaiya Mukena</strong><br>1. Light Mauve<br>2. Cloud Grey<br>3. Casmere</p>\n<p><strong>Ukuran Mukena Zaiya</strong><br>Panjang atasan depan 113cm<br>Panjang atasan belakang 129cm.<br>Panjang rok bawahan 118cm</p>",
                'base_price' => 279000,
                'weight_grams' => 700,
                'type' => Product::TYPE_READY_STOCK,
                'image_folder' => 'mukena-zaiya',
                'image_files' => [
                    'photo_2026-10-27_10-19-08.jpg',
                    'photo_2026-10-27_10-19-26.jpg',
                    'photo_2026-10-27_10-19-41.jpg',
                    'photo_2026-10-27_10-19-53.jpg',
                ],
                'variants' => [
                    ['color' => 'Light Mauve', 'size' => null, 'price' => null, 'stock' => 132],
                    ['color' => 'Cloud Grey', 'size' => null, 'price' => null, 'stock' => 84],
                    ['color' => 'Casmere', 'size' => null, 'price' => null, 'stock' => 158],
                ],
            ],
            [
                'category_slug' => 'mukena',
                'name' => 'Dania Mukena By Maelani Collection',
                'slug' => 'dania-mukena-by-maelani-collection',
                'description' => "<p><strong>DANIA MUKENA ✨</strong></p>\n<p>Mukena Dania tampil dengan Elegant dan Berkharisma 🤩<br>Cocok banget buat dipakai sholat Ied nanti<br>Perpaduan bawahan polosan dengan Atasan motif membuat tampilan mukena ini terlihat anggun dan berkelas, cocok juga loh di jadikan hampers hari raya.</p>\n<p>Dania menggunakan material yang unggul, terbuat dari bahan rayon premium,<br>Sudah tidak diragukan lagi keademan bahan rayon mukena Ragela</p>\n<p><strong>🧩Size Chart Mukena Dania</strong></p>\n<p><strong>Size Reguler</strong><br>Panjang atasan depan : 115 cm<br>Panjang atasan belakang : 125 cm<br>Panjang bawahan : 117cm</p>\n<p><strong>Size jumbo</strong><br>Panjang atasan depan : 120 cm<br>Panjang atasan belakang : 130 cm<br>Panjang bawahan : 120 cm</p>\n<p><strong>PRICE LIST</strong><br>Regular = IDR 199.000<br>Jumbo = IDR 209.000</p>\n<p><strong>Informasi produk:</strong> Ready Stok</p>",
                'base_price' => 199000,
                'weight_grams' => 600,
                'type' => Product::TYPE_READY_STOCK,
                'image_folder' => 'mukena-dania',
                'image_files' => [
                    'photo_2026-10-27_10-17-50.jpg',
                    'photo_2026-10-27_10-17-56.jpg',
                    'photo_2026-10-27_10-18-04.jpg',
                    'photo_2026-10-27_10-18-10.jpg',
                    'photo_2026-10-27_10-18-14.jpg',
                    'photo_2026-10-27_10-18-19.jpg',
                    'photo_2026-10-27_10-18-22.jpg',
                ],
                'variants' => [
                    ['color' => 'White Purple', 'size' => 'Reguler', 'price' => 199000, 'stock' => 0],
                    ['color' => 'White Purple', 'size' => 'Jumbo', 'price' => 209000, 'stock' => 0],
                    ['color' => 'Midnight Blue', 'size' => 'Reguler', 'price' => 199000, 'stock' => 89],
                    ['color' => 'Midnight Blue', 'size' => 'Jumbo', 'price' => 209000, 'stock' => 0],
                    ['color' => 'Ebony Cream', 'size' => 'Reguler', 'price' => 199000, 'stock' => 102],
                    ['color' => 'Ebony Cream', 'size' => 'Jumbo', 'price' => 209000, 'stock' => 0],
                    ['color' => 'White Cocoa', 'size' => 'Reguler', 'price' => 199000, 'stock' => 0],
                    ['color' => 'White Cocoa', 'size' => 'Jumbo', 'price' => 209000, 'stock' => 0],
                ],
            ],
            [
                'category_slug' => 'mukena',
                'name' => 'AINUN MUKENA by Maelani Collection',
                'slug' => 'ainun-mukena-by-maelani-collection',
                'description' => "<p>✨ <strong>AINUN MUKENA</strong></p>\n<p>Dibalut dengan material rayon premium berkualitas dengan suguhan motif yang mewah serta warna yang harmoni.<br>Membuat mukena ini kenyamanan nya sampai ke dalam lubuk hatii ❤️</p>\n<p><strong>Detail mukena</strong><br>- Rubber elastis dibagian wajah<br>- Tali ikat kepala<br>- Brukat kecil bagian muka<br>- Bagian Pinggang elastis<br>- Dilengkapi dengan tas praktis untuk membawa mukena</p>\n<p>Kali ini hadir dengan dua pilihan size yang pastinya tambah praktis dan nyaman dipakai untuk beribadah.</p>\n<p><strong>Size Ainun Mukena Reguler :</strong><br>Panjang Atasan Depan = 115 cm<br>Panjang Atasan Belakang = 125 cm<br>Panjang rok Bawahan = 117 cm</p>\n<p><strong>Size Ainun Mukena Jumbo:</strong><br>Panjang atasan depan = 120cm<br>Panjang atasan belakang = 130cm<br>Panjang rok bawahan = 120cm</p>\n<p><strong>Price list Ainun mukena:</strong><br>Reguler = 199.000<br>Jumbo = 209.000</p>\n<p><strong>Informasi Produk :</strong> Ready Stok</p>",
                'base_price' => 199000,
                'weight_grams' => 600,
                'type' => Product::TYPE_READY_STOCK,
                'image_folder' => 'mukena-ainun',
                'image_files' => [
                    'photo_2026-10-27_10-15-29.jpg',
                    'photo_2026-10-27_10-16-12.jpg',
                    'photo_2026-10-27_10-16-32.jpg',
                    'photo_2026-10-27_10-16-39.jpg',
                ],
                'variants' => [
                    ['color' => 'Taupe Grey', 'size' => 'Reguler', 'price' => 199000, 'stock' => 14],
                    ['color' => 'Taupe Grey', 'size' => 'Jumbo', 'price' => 209000, 'stock' => 32],
                    ['color' => 'Pink', 'size' => 'Reguler', 'price' => 199000, 'stock' => 0],
                    ['color' => 'Pink', 'size' => 'Jumbo', 'price' => 209000, 'stock' => 28],
                    ['color' => 'Tosca', 'size' => 'Reguler', 'price' => 199000, 'stock' => 0],
                    ['color' => 'Tosca', 'size' => 'Jumbo', 'price' => 209000, 'stock' => 0],
                ],
            ],
            [
                'category_slug' => 'mukena',
                'name' => 'Havia Mukena By Maelani Collection',
                'slug' => 'havia-mukena-by-maelani-collection',
                'description' => "<p><strong>Havia Mukena By Maelani Collection</strong></p>\n<p>Havia terbuat dari bahan katun rayon,<br>Sudah tidak diragukan lagi keademan bahan rayon mukena Maelani Collection.<br>Bahannya terasa nyaman dan adem ketika digunakan, membuat ibadah semakin khusyu.</p>\n<p>Mukena havia menggunakan renda bagian wajahnya, atasan mukena dan bawahan mukena menggunakan warna yang berbeda, membuat mukena havia terkesan semakin manis.</p>\n<p><strong>Pilihan Warna Mukena Havia</strong><br>- Black Mocha<br>- greenlime khaki<br>- Khaki greenlime<br>- Mint Choco<br>- Choco Mint<br>- White Black<br>- Mocha Black<br>- Gray Black<br>- Marron Mocha</p>\n<p><strong>Ukuran mukena havia</strong><br>Panjang atasan depan 117cm<br>Panjang atasan belakang 127cm.<br>Panjang rok bawahan 120cm</p>\n<p>Jadi bagi yang masih tercandu-candu sama haviaa,Harga Havia ini tetep Affordable Hanya di IDR 229.000 saja ❤️</p>\n<p><strong>Informasi:</strong> Ready Stok</p>",
                'base_price' => 229000,
                'weight_grams' => 600,
                'type' => Product::TYPE_READY_STOCK,
                'image_folder' => 'mukena-havia',
                'image_files' => [
                    'photo_2026-10-27_10-09-25.jpg',
                    'photo_2026-10-27_10-10-05.jpg',
                    'photo_2026-10-27_10-10-57.jpg',
                    'photo_2026-10-27_10-11-30.jpg',
                    'photo_2026-10-27_10-12-10.jpg',
                    'photo_2026-10-27_10-12-41.jpg',
                    'photo_2026-10-27_10-13-11.jpg',
                ],
                'variants' => [
                    ['color' => 'Navy Black', 'size' => null, 'price' => null, 'stock' => 1],
                    ['color' => 'Choco Black', 'size' => null, 'price' => null, 'stock' => 0],
                    ['color' => 'Mint Khaky', 'size' => null, 'price' => null, 'stock' => 12],
                    ['color' => 'Greenlime Khaky', 'size' => null, 'price' => null, 'stock' => 6],
                    ['color' => 'Peach Khaky', 'size' => null, 'price' => null, 'stock' => 14],
                    ['color' => 'White Khaky', 'size' => null, 'price' => null, 'stock' => 8],
                ],
            ],
            [
                'category_slug' => 'mukena',
                'name' => 'Mukena Habibah by Maelani Collection',
                'slug' => 'mukena-habibah-by-maelani-collection',
                'description' => "<p>✨<strong>Habibah terbaru ini menggunakan bahan yang sama dengan pendahulunya yakni terbuat dari bahan rayon diamond.</strong></p>\n<p>✨Sudah tidak diragukan lagi keademan bahan rayon mukena Maelani Collection,apalagi bahan rayon diamond.</p>\n<p>✨Bahannya terasa nyaman dan adem ketika digunakan, membuat ibadah semakin khusyu.</p>\n<p>✨Mukena habibah menggunakan renda bagian wajahnya, atasan mukena Dipercantik dengan sentuhan renda, di sekeliling tepi atasannya.</p>\n<p><strong>Ukuran mukena New Habibah</strong><br>Panjang atasan depan 117cm<br>Panjang atasan belakang 127cm.<br>Panjang rok bawahan 120cm</p>\n<p><strong>Ada 2 warna mukena habibah</strong><br>- black<br>- Lily white</p>\n<p><strong>Harga mukena habibah</strong><br>259.000</p>\n<p><strong>Informasi :</strong> Ready Stok</p>",
                'base_price' => 259000,
                'weight_grams' => 600,
                'type' => Product::TYPE_READY_STOCK,
                'image_folder' => 'mukena-habibah',
                'image_files' => [
                    'photo_2026-10-27_10-05-53.jpg',
                    'photo_2026-10-27_10-05-57.jpg',
                    'photo_2026-10-27_10-05-58.jpg',
                    'photo_2026-10-27_10-06-02.jpg',
                    'photo_2026-10-27_10-06-05.jpg',
                ],
                'variants' => [
                    ['color' => 'Lily White', 'size' => null, 'price' => null, 'stock' => 0],
                    ['color' => 'Black', 'size' => null, 'price' => null, 'stock' => 23],
                ],
            ],
        ];
    }
}
