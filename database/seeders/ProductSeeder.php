<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class ProductSeeder extends Seeder
{
    /**
     * Seed the application's database with products.
     *
     * Call this seeder manually: php artisan db:seed --class=ProductSeeder
     */
    public function run(): void
    {
        // Add your products here
        // Example structure:
        // [
        //     'category_slug' => 'kerudung',
        //     'name' => 'Nama Produk',
        //     'description' => 'Deskripsi produk',
        //     'base_price' => 150000,
        //     'weight_grams' => 150,
        //     'type' => Product::TYPE_READY_STOCK, // or Product::TYPE_PRE_ORDER
        //     'pre_order_close_at' => null, // required for pre_order if needed
        //     'minimum_dp_percentage' => 50.00,
        //     'is_active' => true,
        //     'images' => [
        //         ['image_path' => 'products/filename.jpg', 'is_primary' => true, 'sort_order' => 0],
        //     ],
        //     'variants' => [
        //         ['color' => 'Hitam', 'size' => 'Standar', 'price' => null, 'stock' => 10],
        //     ],
        // ]

        $products = [
            [
                'category_slug' => 'gamis-dress',
                'name' => 'Erina Dress',
                'description' => "<p><strong>ERINA DRESS</strong></p>\n<p>Dress dengan Material shakilla premium yang memiliki karakteristik kain yang lembut dan nyaman, daya serap yang baik, ringan, membuat dress ini terlihat Anggun dan elegan ketika dipakai 😎</p>\n<p>Dress ini Busui Friendly serta wudhu friendly.</p>\n<p>Desain saku yang tersembunyi menjaga looksnya tetap elegan meski mempunyai saku pada bagian samping dress.</p>\n<p><strong>Terdapat 5 pilihan warna cantik</strong><br>• Army<br>• Mocha<br>• Brown Sugar<br>• Marron<br>• Purple<br>• Mahogany</p>\n<p><strong>PRICE LIST DRESS ONLY:</strong><br>XS S M = Rp. 139.000<br>L XL XXL = Rp. 149.000<br>SCRAFT ONLY = Rp. 60.000</p>\n<p>Bisa dress set scrft nya juga lohh 🎉🥳</p>\n<p><strong>SIZE CHART</strong><br>XS = LD 90 // PB 130<br>S = LD 95 // PB 135<br>M = LD 100 // PB 138<br>L = LD 104 // PB 140<br>XL = LD 110 // PB 140<br>XXL = LD 120 // PB 140</p>\n<p><strong>Status:</strong> Pre-Order<br><strong>PO Close:</strong> 27 Oktober</p>",
                'base_price' => 139000,
                'weight_grams' => 350,
                'type' => Product::TYPE_PRE_ORDER,
                'pre_order_close_at' => '2026-10-27 23:59:59',
                'minimum_dp_percentage' => 50.00,
                'is_active' => true,
                'images' => SyncProductFolderImagesSeeder::imagesForSlug('erina-dress'),
                'variants' => [
                    // Army
                    ['color' => 'Army', 'size' => 'XS', 'price' => 139000, 'stock' => 0],
                    ['color' => 'Army', 'size' => 'S', 'price' => 139000, 'stock' => 0],
                    ['color' => 'Army', 'size' => 'M', 'price' => 139000, 'stock' => 0],
                    ['color' => 'Army', 'size' => 'L', 'price' => 149000, 'stock' => 0],
                    ['color' => 'Army', 'size' => 'XL', 'price' => 149000, 'stock' => 0],
                    ['color' => 'Army', 'size' => 'XXL', 'price' => 149000, 'stock' => 0],
                    ['color' => 'Army', 'size' => 'Scrift Only', 'price' => 60000, 'stock' => 0],
                    // Mocha
                    ['color' => 'Mocha', 'size' => 'XS', 'price' => 139000, 'stock' => 0],
                    ['color' => 'Mocha', 'size' => 'S', 'price' => 139000, 'stock' => 0],
                    ['color' => 'Mocha', 'size' => 'M', 'price' => 139000, 'stock' => 0],
                    ['color' => 'Mocha', 'size' => 'L', 'price' => 149000, 'stock' => 0],
                    ['color' => 'Mocha', 'size' => 'XL', 'price' => 149000, 'stock' => 0],
                    ['color' => 'Mocha', 'size' => 'XXL', 'price' => 149000, 'stock' => 0],
                    ['color' => 'Mocha', 'size' => 'Scrift Only', 'price' => 60000, 'stock' => 0],
                    // Brown Sugar
                    ['color' => 'Brown Sugar', 'size' => 'XS', 'price' => 139000, 'stock' => 0],
                    ['color' => 'Brown Sugar', 'size' => 'S', 'price' => 139000, 'stock' => 0],
                    ['color' => 'Brown Sugar', 'size' => 'M', 'price' => 139000, 'stock' => 0],
                    ['color' => 'Brown Sugar', 'size' => 'L', 'price' => 149000, 'stock' => 0],
                    ['color' => 'Brown Sugar', 'size' => 'XL', 'price' => 149000, 'stock' => 0],
                    ['color' => 'Brown Sugar', 'size' => 'XXL', 'price' => 149000, 'stock' => 0],
                    ['color' => 'Brown Sugar', 'size' => 'Scrift Only', 'price' => 60000, 'stock' => 0],
                    // Marron
                    ['color' => 'Marron', 'size' => 'XS', 'price' => 139000, 'stock' => 0],
                    ['color' => 'Marron', 'size' => 'S', 'price' => 139000, 'stock' => 0],
                    ['color' => 'Marron', 'size' => 'M', 'price' => 139000, 'stock' => 0],
                    ['color' => 'Marron', 'size' => 'L', 'price' => 149000, 'stock' => 0],
                    ['color' => 'Marron', 'size' => 'XL', 'price' => 149000, 'stock' => 0],
                    ['color' => 'Marron', 'size' => 'XXL', 'price' => 149000, 'stock' => 0],
                    ['color' => 'Marron', 'size' => 'Scrift Only', 'price' => 60000, 'stock' => 0],
                    // Purple
                    ['color' => 'Purple', 'size' => 'XS', 'price' => 139000, 'stock' => 0],
                    ['color' => 'Purple', 'size' => 'S', 'price' => 139000, 'stock' => 0],
                    ['color' => 'Purple', 'size' => 'M', 'price' => 139000, 'stock' => 0],
                    ['color' => 'Purple', 'size' => 'L', 'price' => 149000, 'stock' => 0],
                    ['color' => 'Purple', 'size' => 'XL', 'price' => 149000, 'stock' => 0],
                    ['color' => 'Purple', 'size' => 'XXL', 'price' => 149000, 'stock' => 0],
                    ['color' => 'Purple', 'size' => 'Scrift Only', 'price' => 60000, 'stock' => 0],
                    // Mahogany
                    ['color' => 'Mahogany', 'size' => 'XS', 'price' => 139000, 'stock' => 0],
                    ['color' => 'Mahogany', 'size' => 'S', 'price' => 139000, 'stock' => 0],
                    ['color' => 'Mahogany', 'size' => 'M', 'price' => 139000, 'stock' => 0],
                    ['color' => 'Mahogany', 'size' => 'L', 'price' => 149000, 'stock' => 0],
                    ['color' => 'Mahogany', 'size' => 'XL', 'price' => 149000, 'stock' => 0],
                    ['color' => 'Mahogany', 'size' => 'XXL', 'price' => 149000, 'stock' => 0],
                    ['color' => 'Mahogany', 'size' => 'Scrift Only', 'price' => 60000, 'stock' => 0],
                ],
            ],
            [
                'category_slug' => 'mukena',
                'name' => 'Saviera Mukena By Maelani Collection',
                'description' => "<p><strong>Saviera Mukena By Maelani Collection</strong></p>\n<p>Saviera Mukena dirancang dengan sentuhan elegan dan estetika timeless, menampilkan motif salur yang klasik, rapi, dan berkelas. Siluetnya anggun, jatuh indah, dan memberikan kesan mewah tanpa berlebihan, sempurna untuk menemani ibadah harian maupun momen istimewa seperti hari raya 🌙✨</p>\n<p><strong>🌿 Material Pilihan Premium</strong></p>\n<p>Atasan menggunakan cotton palgon bermotif salur yang halus, breathable, dan lembut di kulit, menghadirkan kenyamanan sekaligus tampilan eksklusif.</p>\n<p>Bawahan menggunakan rayon premium berkualitas tinggi yang adem, ringan, dan flowy, mendukung kekhusyukan di setiap gerakan sholat.</p>\n<p><strong>🎨 Pilihan Warna Eksklusif</strong><br>- Choco<br>- Coffe<br>- Blue<br>- Lilac</p>\n<p><strong>📏 Size Chart Saviera Mukena</strong></p>\n<p><strong>Size Reguler</strong><br>* Panjang atasan depan: 115 cm<br>* Panjang atasan belakang: 125 cm<br>* Panjang bawahan: 117 cm</p>\n<p><strong>Size Jumbo</strong><br>* Panjang atasan depan: 120 cm<br>* Panjang atasan belakang: 130 cm<br>* Panjang bawahan: 120 cm</p>\n<p><strong>💰 Price List</strong><br>* Reguler: IDR 199.000<br>* Jumbo: IDR 209.000</p>\n<p><strong>Status:</strong> Ready Stok</p>",
                'base_price' => 199000,
                'weight_grams' => 600,
                'type' => Product::TYPE_READY_STOCK,
                'pre_order_close_at' => null,
                'minimum_dp_percentage' => 50.00,
                'is_active' => true,
                'images' => SyncProductFolderImagesSeeder::imagesForSlug('saviera-mukena-by-ragella'),
                'variants' => [
                    ['color' => 'Choco', 'size' => 'Reguler', 'price' => 199000, 'stock' => 12],
                    ['color' => 'Choco', 'size' => 'Jumbo', 'price' => 209000, 'stock' => 8],
                    ['color' => 'Coffe', 'size' => 'Reguler', 'price' => 199000, 'stock' => 3],
                    ['color' => 'Coffe', 'size' => 'Jumbo', 'price' => 209000, 'stock' => 5],
                    ['color' => 'Blue', 'size' => 'Reguler', 'price' => 199000, 'stock' => 6],
                    ['color' => 'Blue', 'size' => 'Jumbo', 'price' => 209000, 'stock' => 3],
                    ['color' => 'Lilac', 'size' => 'Reguler', 'price' => 199000, 'stock' => 2],
                    ['color' => 'Lilac', 'size' => 'Jumbo', 'price' => 209000, 'stock' => 5],
                ],
            ],
            [
                'category_slug' => 'mukena',
                'name' => 'MARWAH MUKENA by RAGELA HIJAB',
                'description' => "<p><strong>MARWAH MUKENA by RAGELA HIJAB</strong></p>\n<p>Mukena Marwah hadir dengan desain elegan dan anggun, motif berkelas dengan siluet jatuh indah. Nyaman dipakai untuk ibadah harian hingga momen spesial, menghadirkan ketenangan sekaligus tampilan eksklusif.</p>\n<p><strong>🌿 Material Premium</strong><br>Cotton Palgon, halus, breathable, lembut di kulit, adem, dan nyaman dipakai lebih lama saat beribadah.</p>\n<p><strong>🎨 Pilihan Warna</strong><br>* Army<br>* Royal Blue</p>\n<p><strong>📏 Size Chart</strong></p>\n<p><strong>Size Reguler</strong><br>* Atasan depan 115 cm<br>* Atasan belakang 125 cm<br>* Bawahan 117 cm</p>\n<p><strong>Size Jumbo</strong><br>* Atasan depan 120 cm<br>* Atasan belakang 130 cm<br>* Bawahan 120 cm</p>\n<p><strong>💰 Price List</strong><br>Reguler: IDR 219.000<br>Jumbo: IDR 229.000</p>\n<p><strong>Status:</strong> Ready Stok</p>",
                'base_price' => 219000,
                'weight_grams' => 600,
                'type' => Product::TYPE_READY_STOCK,
                'pre_order_close_at' => null,
                'minimum_dp_percentage' => 50.00,
                'is_active' => true,
                'images' => SyncProductFolderImagesSeeder::imagesForSlug('marwah-mukena-by-ragela-hijab'),
                'variants' => [
                    ['color' => 'Army', 'size' => 'Reguler', 'price' => 219000, 'stock' => 3],
                    ['color' => 'Army', 'size' => 'Jumbo', 'price' => 229000, 'stock' => 8],
                    ['color' => 'Royal Blue', 'size' => 'Reguler', 'price' => 219000, 'stock' => 3],
                    ['color' => 'Royal Blue', 'size' => 'Jumbo', 'price' => 229000, 'stock' => 5],
                ],
            ],
            [
                'category_slug' => 'mukena',
                'name' => 'Nayya Mukena By Maelani Collection',
                'description' => "<p><strong>Nayya Mukena By Maelani Collection</strong></p>\n<p>Mukena baru dengan tampilan yang fresh siap menemani bunda bunda beribadah dengan Khusyu' 😇</p>\n<p>Motif bunga bunga kecil pada mukena ini dibalut dengan warna yang lembut membuat tampilan gemess ketika dipakai 😍</p>\n<p>Menggunakan material MangoYoryu Premium mempunyai tekstur yang kuat, lembut dan tidak menerawang, dan pastinya syupeeer adeem, serta ironless ga mesti ribet disetrika.</p>\n<p>Dilengkapi ikat kepala dan rubber pada bagian wajah sehingga pasti pas dipakai.<br>Disertai tas mukena.</p>\n<p><strong>Memiliki 4 pilihan warna cantik</strong><br>- Black<br>- Light Blue<br>- Lilac</p>\n<p><strong>Size Nayya mukena</strong><br>Panjang atasan depan 117cm<br>Panjang atasan belakang 127cm.<br>Panjang rok bawahan 120cm</p>\n<p><strong>Harga Special!!</strong><br>Dari Rp 229.000 jadi cuma Rp 219.000,- ✨</p>\n<p><strong>Status:</strong> Ready Stok</p>",
                'base_price' => 219000,
                'weight_grams' => 600,
                'type' => Product::TYPE_READY_STOCK,
                'pre_order_close_at' => null,
                'minimum_dp_percentage' => 50.00,
                'is_active' => true,
                'images' => SyncProductFolderImagesSeeder::imagesForSlug('nayya-mukena-by-ragella'),
                'variants' => [
                    ['color' => 'Black', 'size' => null, 'price' => 219000, 'stock' => 26],
                    ['color' => 'Light Blue', 'size' => null, 'price' => 219000, 'stock' => 47],
                    ['color' => 'Lilac', 'size' => null, 'price' => 219000, 'stock' => 23],
                ],
            ],
            [
                'category_slug' => 'aksesoris',
                'name' => 'CRYSTAL BROSS BY ZANUNI',
                'description' => "<p><strong>CRYSTAL BROSS BY ZANUNI</strong></p>\n<p>Hadir untuk kamu yang ingin tampil lebih anggun, lebih berkelas, dan lebih berkilau.<br>Crystal Bross by Zanuni adalah aksesori premium yang memadukan seni detail dengan estetika glam yang tak lekang waktu.<br>Meski harganya sangat terjangkau, kualitas dan tampilannya terasa seperti aksesori high-end yang mewah.</p>\n<p>Setiap bross dibuat dengan ketelitian tinggi, memadukan kilau kristal, sentuhan mutiara, dan finishing rose gold yang menawan, menjadikannya aksen sempurna untuk hijab, blazer, gaun, hingga tas favoritmu.</p>\n<p><strong>✨ Material Premium dan Import, yang Elegan</strong></p>\n<p>🔹 Zinc Alloy / Brass Berlapis Rose Gold atau Light Gold<br>Memberikan struktur kuat dan finishing berkelas, menciptakan pancaran warna hangat yang elegan.<br>🔹 Kristal Rhinestone & Kristal Ceko<br>Setiap potongan kristal dipasang rapi, menghasilkan kilau seperti berlian kecil yang memantulkan cahaya dari setiap sudut.<br>🔹 Mutiara Sintetis / Pearl Imitation<br>Berwarna krem-putih gading dengan kilau lembut (lustrous), menambah kesan feminin dan berkelas.<br>🔹 Enamel Glossy<br>Lapisan cat kaca berwarna off-white/beige memberikan efek halus, bersih, dan premium.<br>🔹 Detail Bunga Resin 3D<br>Kelopak mini yang cantik, tampak hidup dengan tekstur lembut matte atau glossy.<br>🔹 Glass Beads & Batu Akrilik Premium<br>Menambah variasi tekstur sekaligus memperkaya tampilan keseluruhan bross.<br>🔹 Pin Pengunci Berkualitas<br>Dilengkapi safety pin mechanism yang kuat, aman, dan mudah dipasang.</p>\n<p><strong>✨ Pilihan Bentuk yang Mewah & Eksklusif</strong><br>- Aurora<br>- Bag Charm<br>- Butterfly<br>- Cravate<br>- Diamond<br>- Glam Bow<br>- Maple<br>- Teddy Bear</p>\n<p><strong>💗 Harga Istimewa Hanya Rp12.500 / pcs</strong></p>\n<p><strong>PO Close tanggal 31 Oktober</strong><br><strong>Status:</strong> Pre-Order<br><strong>Berat:</strong> 25 gr</p>",
                'base_price' => 12500,
                'weight_grams' => 25,
                'type' => Product::TYPE_PRE_ORDER,
                'pre_order_close_at' => '2026-10-31 23:59:59',
                'minimum_dp_percentage' => 50.00,
                'is_active' => true,
                'images' => SyncProductFolderImagesSeeder::imagesForSlug('crystal-bross-by-zanuni'),
                'variants' => [
                    ['color' => 'Aurora', 'size' => null, 'price' => 12500, 'stock' => 0],
                    ['color' => 'Bag Charm', 'size' => null, 'price' => 12500, 'stock' => 0],
                    ['color' => 'Butterfly', 'size' => null, 'price' => 12500, 'stock' => 0],
                    ['color' => 'Cravate', 'size' => null, 'price' => 12500, 'stock' => 0],
                    ['color' => 'Diamond', 'size' => null, 'price' => 12500, 'stock' => 0],
                    ['color' => 'Glam Bow', 'size' => null, 'price' => 12500, 'stock' => 0],
                    ['color' => 'Maple', 'size' => null, 'price' => 12500, 'stock' => 0],
                    ['color' => 'Teddy Bear', 'size' => null, 'price' => 12500, 'stock' => 0],
                ],
            ],
            [
                'category_slug' => 'gamis-dress',
                'name' => 'WANDA ONESET BY ZANUNI',
                'description' => "<p><strong>WANDA ONESET BY ZANUNI</strong></p>\n<p>Wanda Oneset hadir dengan perpaduan desain yang elegan, feminine, dan stylish. Mengusung atasan bermotif garis yang manis dengan pilihan bawahan rok maupun pants, Wanda Oneset siap menemani berbagai aktivitasmu dengan tampilan yang anggun dan effortless. 😍✨</p>\n<p><strong>Spesifikasi:</strong><br>* Atasan berbahan Cotton Polin dengan motif garis yang memberikan kesan chic dan modern<br>* Bawahan berbahan Shakilla Premium yang elegan dan flowy<br>* Model atasan dengan kerah berdiri yang memberikan kesan rapi dan elegan<br>* Dilengkapi kancing bukaan depan<br>* Detail manset dengan warna kontras yang mempermanis tampilan<br>* Tersedia dalam 2 pilihan bawahan: Rok & Pants<br>* Bisa dipilih sesuai gaya dan kebutuhan, cocok untuk aktivitas harian, hangout, hingga acara semi-formal ✨</p>\n<p><strong>🎨 PILIHAN WARNA:</strong><br>* Blue Denim<br>* Choco<br>* Lilac</p>\n<p><strong>📏 SIZE CHART ATASAN:</strong><br>* S = LD 94 | PB 85<br>* M = LD 100 | PB 85<br>* L = LD 104 | PB 90<br>* XL = LD 110 | PB 90<br>* XXL = LD 120 | PB 90</p>\n<p><strong>🌷 SIZE CHART ROK</strong><br>* S = PJ.R 95 | LP.R 120<br>* M = PJ.R 95 | LP.R 120<br>* L = PJ.R 95 | LP.R 125<br>* XL = PJ.R 98 | LP.R 125<br>* XXL = PJ.R 98 | LP.R 125</p>\n<p><strong>💰 HARGA VERSI ROK:</strong><br>* S–M = Rp169.000<br>* L–XXL = Rp179.000</p>\n<p><strong>👖 SIZE CHART CELANA (PANTS)</strong><br>* S = PC 95 | LP 108<br>* M = PC 95 | LP 110<br>* L = PC 96 | LP 116<br>* XL = PC 97 | LP 118<br>* XXL = PC 100 | LP 120</p>\n<p><strong>💰 HARGA VERSI PANTS:</strong><br>* S–M = Rp159.000<br>* L–XXL = Rp169.000</p>\n<p><strong>PO Close tanggal 31 Oktober</strong><br><strong>Pilihan Set Rok & Set Pants</strong> | <strong>Size S - XXL</strong><br><strong>Status:</strong> Pre-Order<br><strong>Berat:</strong> 25 gr</p>",
                'base_price' => 159000,
                'weight_grams' => 25,
                'type' => Product::TYPE_PRE_ORDER,
                'pre_order_close_at' => '2026-10-31 23:59:59',
                'minimum_dp_percentage' => 50.00,
                'is_active' => true,
                'images' => SyncProductFolderImagesSeeder::imagesForSlug('wanda-oneset-by-zanuni'),
                'variants' => [
                    ['color' => 'Blue Denim', 'size' => 'S - Rok', 'price' => 169000, 'stock' => 0],
                    ['color' => 'Blue Denim', 'size' => 'M - Rok', 'price' => 169000, 'stock' => 0],
                    ['color' => 'Blue Denim', 'size' => 'L - Rok', 'price' => 179000, 'stock' => 0],
                    ['color' => 'Blue Denim', 'size' => 'XL - Rok', 'price' => 179000, 'stock' => 0],
                    ['color' => 'Blue Denim', 'size' => 'XXL - Rok', 'price' => 179000, 'stock' => 0],
                    ['color' => 'Blue Denim', 'size' => 'S - Pants', 'price' => 159000, 'stock' => 0],
                    ['color' => 'Blue Denim', 'size' => 'M - Pants', 'price' => 159000, 'stock' => 0],
                    ['color' => 'Blue Denim', 'size' => 'L - Pants', 'price' => 169000, 'stock' => 0],
                    ['color' => 'Blue Denim', 'size' => 'XL - Pants', 'price' => 169000, 'stock' => 0],
                    ['color' => 'Blue Denim', 'size' => 'XXL - Pants', 'price' => 169000, 'stock' => 0],
                    ['color' => 'Choco', 'size' => 'S - Rok', 'price' => 169000, 'stock' => 0],
                    ['color' => 'Choco', 'size' => 'M - Rok', 'price' => 169000, 'stock' => 0],
                    ['color' => 'Choco', 'size' => 'L - Rok', 'price' => 179000, 'stock' => 0],
                    ['color' => 'Choco', 'size' => 'XL - Rok', 'price' => 179000, 'stock' => 0],
                    ['color' => 'Choco', 'size' => 'XXL - Rok', 'price' => 179000, 'stock' => 0],
                    ['color' => 'Choco', 'size' => 'S - Pants', 'price' => 159000, 'stock' => 0],
                    ['color' => 'Choco', 'size' => 'M - Pants', 'price' => 159000, 'stock' => 0],
                    ['color' => 'Choco', 'size' => 'L - Pants', 'price' => 169000, 'stock' => 0],
                    ['color' => 'Choco', 'size' => 'XL - Pants', 'price' => 169000, 'stock' => 0],
                    ['color' => 'Choco', 'size' => 'XXL - Pants', 'price' => 169000, 'stock' => 0],
                    ['color' => 'Lilac', 'size' => 'S - Rok', 'price' => 169000, 'stock' => 0],
                    ['color' => 'Lilac', 'size' => 'M - Rok', 'price' => 169000, 'stock' => 0],
                    ['color' => 'Lilac', 'size' => 'L - Rok', 'price' => 179000, 'stock' => 0],
                    ['color' => 'Lilac', 'size' => 'XL - Rok', 'price' => 179000, 'stock' => 0],
                    ['color' => 'Lilac', 'size' => 'XXL - Rok', 'price' => 179000, 'stock' => 0],
                    ['color' => 'Lilac', 'size' => 'S - Pants', 'price' => 159000, 'stock' => 0],
                    ['color' => 'Lilac', 'size' => 'M - Pants', 'price' => 159000, 'stock' => 0],
                    ['color' => 'Lilac', 'size' => 'L - Pants', 'price' => 169000, 'stock' => 0],
                    ['color' => 'Lilac', 'size' => 'XL - Pants', 'price' => 169000, 'stock' => 0],
                    ['color' => 'Lilac', 'size' => 'XXL - Pants', 'price' => 169000, 'stock' => 0],
                ],
            ],
            [
                'category_slug' => 'mukena',
                'name' => 'Zaiya Mukena By Ragela',
                'description' => "<p>Bismillah</p>\n<p>Siapa yang ga sabar nunggu mukena mewah ini hadir kembali 😍</p>\n<p>Taraaaa.... Hadir kembali nih buat bunda sekalian<br>Zaiya Mukena By Ragela</p>\n<p>Mukena model setelan atas-bawah, dibalut dengan motif mewah ala ala timur tengah<br>yang kainnya bertekstur lembut.</p>\n<p>Zaiya mukena ini berbahan Yukata Dobby (matching motif) Merupakan jenis kain yang bermotif dengan melalui proses tenun dobby, dibuat dari campuran serat katun dan polyester, bahan kain adem, flowy, halus dan tidak nerawang.</p>\n<p>tekstur kainnya itu sangaat cantik, terdapat tenunan yang mewah dan berkelas.</p>\n<p>Harga spesial menyambut bulan suci Ramadhan,Mukena cantik ini dari harga Rp.279.000<br>Zaiya dilengkapi tas simple</p>\n<p><strong>Warna Zaiya Mukena</strong><br>1. Light Mauve<br>2. Cloud Grey<br>3. Casmere</p>\n<p><strong>Ukuran Mukena Zaiya</strong><br>Panjang atasan depan 113cm<br>Panjang atasan belakang 129cm.<br>Panjang rok bawahan 118cm</p>",
                'base_price' => 279000,
                'weight_grams' => 700,
                'type' => Product::TYPE_READY_STOCK,
                'pre_order_close_at' => null,
                'minimum_dp_percentage' => 50.00,
                'is_active' => true,
                'variants' => [
                    ['color' => 'Light Mauve', 'size' => null, 'price' => null, 'stock' => 132],
                    ['color' => 'Cloud Grey', 'size' => null, 'price' => null, 'stock' => 84],
                    ['color' => 'Casmere', 'size' => null, 'price' => null, 'stock' => 158],
                ],
            ],
            [
                'category_slug' => 'mukena',
                'name' => 'Dania Mukena By Maelani Collection',
                'description' => "<p><strong>DANIA MUKENA ✨</strong></p>\n<p>Mukena Dania tampil dengan Elegant dan Berkharisma 🤩<br>Cocok banget buat dipakai sholat Ied nanti<br>Perpaduan bawahan polosan dengan Atasan motif membuat tampilan mukena ini terlihat anggun dan berkelas, cocok juga loh di jadikan hampers hari raya.</p>\n<p>Dania menggunakan material yang unggul, terbuat dari bahan rayon premium,<br>Sudah tidak diragukan lagi keademan bahan rayon mukena Ragela</p>\n<p><strong>🧩Size Chart Mukena Dania</strong></p>\n<p><strong>Size Reguler</strong><br>Panjang atasan depan : 115 cm<br>Panjang atasan belakang : 125 cm<br>Panjang bawahan : 117cm</p>\n<p><strong>Size jumbo</strong><br>Panjang atasan depan : 120 cm<br>Panjang atasan belakang : 130 cm<br>Panjang bawahan : 120 cm</p>\n<p><strong>PRICE LIST</strong><br>Regular = IDR 199.000<br>Jumbo = IDR 209.000</p>\n<p><strong>Informasi produk:</strong> Ready Stok</p>",
                'base_price' => 199000,
                'weight_grams' => 600,
                'type' => Product::TYPE_READY_STOCK,
                'pre_order_close_at' => null,
                'minimum_dp_percentage' => 50.00,
                'is_active' => true,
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
                'description' => "<p>✨ <strong>AINUN MUKENA</strong></p>\n<p>Dibalut dengan material rayon premium berkualitas dengan suguhan motif yang mewah serta warna yang harmoni.<br>Membuat mukena ini kenyamanan nya sampai ke dalam lubuk hatii ❤️</p>\n<p><strong>Detail mukena</strong><br>- Rubber elastis dibagian wajah<br>- Tali ikat kepala<br>- Brukat kecil bagian muka<br>- Bagian Pinggang elastis<br>- Dilengkapi dengan tas praktis untuk membawa mukena</p>\n<p>Kali ini hadir dengan dua pilihan size yang pastinya tambah praktis dan nyaman dipakai untuk beribadah.</p>\n<p><strong>Size Ainun Mukena Reguler :</strong><br>Panjang Atasan Depan = 115 cm<br>Panjang Atasan Belakang = 125 cm<br>Panjang rok Bawahan = 117 cm</p>\n<p><strong>Size Ainun Mukena Jumbo:</strong><br>Panjang atasan depan = 120cm<br>Panjang atasan belakang = 130cm<br>Panjang rok bawahan = 120cm</p>\n<p><strong>Price list Ainun mukena:</strong><br>Reguler = 199.000<br>Jumbo = 209.000</p>\n<p><strong>Informasi Produk :</strong> Ready Stok</p>",
                'base_price' => 199000,
                'weight_grams' => 600,
                'type' => Product::TYPE_READY_STOCK,
                'pre_order_close_at' => null,
                'minimum_dp_percentage' => 50.00,
                'is_active' => true,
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
                'description' => "<p><strong>Havia Mukena By Maelani Collection</strong></p>\n<p>Havia terbuat dari bahan katun rayon,<br>Sudah tidak diragukan lagi keademan bahan rayon mukena Ragela.<br>Bahannya terasa nyaman dan adem ketika digunakan, membuat ibadah semakin khusyu.</p>\n<p>Mukena havia menggunakan renda bagian wajahnya, atasan mukena dan bawahan mukena menggunakan warna yang berbeda, membuat mukena havia terkesan semakin manis.</p>\n<p><strong>Pilihan Warna Mukena Havia</strong><br>- Black Mocha<br>- greenlime khaki<br>- Khaki greenlime<br>- Mint Choco<br>- Choco Mint<br>- White Black<br>- Mocha Black<br>- Gray Black<br>- Marron Mocha</p>\n<p><strong>Ukuran mukena havia</strong><br>Panjang atasan depan 117cm<br>Panjang atasan belakang 127cm.<br>Panjang rok bawahan 120cm</p>\n<p>Jadi bagi yang masih tercandu-candu sama haviaa,Harga Havia ini tetep Affordable Hanya di IDR 229.000 saja ❤️</p>\n<p><strong>Informasi:</strong> Ready Stok</p>",
                'base_price' => 229000,
                'weight_grams' => 600,
                'type' => Product::TYPE_READY_STOCK,
                'pre_order_close_at' => null,
                'minimum_dp_percentage' => 50.00,
                'is_active' => true,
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
                'name' => 'Mukena Habibah by Ragela Hijab',
                'description' => "<p>✨<strong>Habibah terbaru ini menggunakan bahan yang sama dengan pendahulunya yakni terbuat dari bahan rayon diamond.</strong></p>\n<p>✨Sudah tidak diragukan lagi keademan bahan rayon mukena Ragela,apalagi bahan rayon diamond.</p>\n<p>✨Bahannya terasa nyaman dan adem ketika digunakan, membuat ibadah semakin khusyu.</p>\n<p>✨Mukena habibah menggunakan renda bagian wajahnya, atasan mukena Dipercantik dengan sentuhan renda, di sekeliling tepi atasannya.</p>\n<p><strong>Ukuran mukena New Habibah</strong><br>Panjang atasan depan 117cm<br>Panjang atasan belakang 127cm.<br>Panjang rok bawahan 120cm</p>\n<p><strong>Ada 2 warna mukena habibah</strong><br>- black<br>- Lily white</p>\n<p><strong>Harga mukena habibah</strong><br>259.000</p>\n<p><strong>Informasi :</strong> Ready Stok</p>",
                'base_price' => 259000,
                'weight_grams' => 600,
                'type' => Product::TYPE_READY_STOCK,
                'pre_order_close_at' => null,
                'minimum_dp_percentage' => 50.00,
                'is_active' => true,
                'variants' => [
                    ['color' => 'Lily White', 'size' => null, 'price' => null, 'stock' => 0],
                    ['color' => 'Black', 'size' => null, 'price' => null, 'stock' => 23],
                ],
            ],
            [
                'category_slug' => 'gamis-dress',
                'name' => 'Ayrin Dress by Ragela',
                'description' => "<p><strong>Ayrin Dress by Ragela</strong></p>\n<p>Ayrin Dress hadir dengan desain yang memberikan kesan elegan dan mewah tanpa terlihat berlebihan. Potongan dress yang flowy dipadukan dengan detail dekoratif pada bagian depan dan lengan, membuat tampilannya semakin berkelas dan feminin.</p>\n<p>Menggunakan material Shakilla Premium yang memberikan kesan jatuh dan cantik saat dikenakan. Siluetnya dibuat panjang dan flowy sehingga nyaman digunakan untuk berbagai momen, mulai dari acara formal, kajian, gathering, hingga outfit spesial untuk hangout.</p>\n<p><strong>✨ Hugs Details & Aksen Payet</strong><br>Salah satu daya tarik Ayrin Dress terletak pada detail ornamen dekoratif yang memanjang di bagian tengah dress, memberikan efek visual yang lebih slim dan elegan. Detail serupa juga diaplikasikan pada bagian lengan/cuff sehingga tampilan terlihat lebih refined.</p>\n<p><strong>✨ Size Chart Ayrin Dress:</strong><br>XS = LD 90 // PB 130<br>S = LD 95 // PB 135<br>M = LD 100 // PB 138<br>L = LD 104 // PB 140<br>XL = LD 110 // PB 140<br>XXL = LD 120 // PB 140</p>\n<p><strong>💰 Price List:</strong><br>XS–S = Rp139.000<br>M–L = Rp149.000<br>XL–XXL = Rp159.000<br>Pashmina = Rp60.000</p>\n<p><strong>🎨 6 Pilihan Warna:</strong><br>* Thistle<br>* Mauve<br>* Burgundy<br>* Mahogany<br>* Purple<br>* Gray Wolf</p>\n<p><strong>PO Close tanggal 31 Oktober</strong><br>Ayrin Dress | Pashmina Allsize 170x70 | Size XS - XXL<br><strong>Status:</strong> Pre-Order<br><strong>Berat:</strong> 350 gr</p>",
                'base_price' => 139000,
                'weight_grams' => 350,
                'type' => Product::TYPE_PRE_ORDER,
                'pre_order_close_at' => '2026-10-31 23:59:59',
                'minimum_dp_percentage' => 50.00,
                'is_active' => true,
                'images' => SyncProductFolderImagesSeeder::imagesForSlug('ayrin-dress-by-ragela'),
                'variants' => [
                    ['color' => 'Thistle', 'size' => 'XS', 'price' => 139000, 'stock' => 0],
                    ['color' => 'Thistle', 'size' => 'S', 'price' => 139000, 'stock' => 0],
                    ['color' => 'Thistle', 'size' => 'M', 'price' => 149000, 'stock' => 0],
                    ['color' => 'Thistle', 'size' => 'L', 'price' => 149000, 'stock' => 0],
                    ['color' => 'Thistle', 'size' => 'XL', 'price' => 159000, 'stock' => 0],
                    ['color' => 'Thistle', 'size' => 'XXL', 'price' => 159000, 'stock' => 0],
                    ['color' => 'Thistle', 'size' => 'Pashmina', 'price' => 60000, 'stock' => 0],
                    ['color' => 'Mauve', 'size' => 'XS', 'price' => 139000, 'stock' => 0],
                    ['color' => 'Mauve', 'size' => 'S', 'price' => 139000, 'stock' => 0],
                    ['color' => 'Mauve', 'size' => 'M', 'price' => 149000, 'stock' => 0],
                    ['color' => 'Mauve', 'size' => 'L', 'price' => 149000, 'stock' => 0],
                    ['color' => 'Mauve', 'size' => 'XL', 'price' => 159000, 'stock' => 0],
                    ['color' => 'Mauve', 'size' => 'XXL', 'price' => 159000, 'stock' => 0],
                    ['color' => 'Mauve', 'size' => 'Pashmina', 'price' => 60000, 'stock' => 0],
                    ['color' => 'Burgundy', 'size' => 'XS', 'price' => 139000, 'stock' => 0],
                    ['color' => 'Burgundy', 'size' => 'S', 'price' => 139000, 'stock' => 0],
                    ['color' => 'Burgundy', 'size' => 'M', 'price' => 149000, 'stock' => 0],
                    ['color' => 'Burgundy', 'size' => 'L', 'price' => 149000, 'stock' => 0],
                    ['color' => 'Burgundy', 'size' => 'XL', 'price' => 159000, 'stock' => 0],
                    ['color' => 'Burgundy', 'size' => 'XXL', 'price' => 159000, 'stock' => 0],
                    ['color' => 'Burgundy', 'size' => 'Pashmina', 'price' => 60000, 'stock' => 0],
                    ['color' => 'Mahogany', 'size' => 'XS', 'price' => 139000, 'stock' => 0],
                    ['color' => 'Mahogany', 'size' => 'S', 'price' => 139000, 'stock' => 0],
                    ['color' => 'Mahogany', 'size' => 'M', 'price' => 149000, 'stock' => 0],
                    ['color' => 'Mahogany', 'size' => 'L', 'price' => 149000, 'stock' => 0],
                    ['color' => 'Mahogany', 'size' => 'XL', 'price' => 159000, 'stock' => 0],
                    ['color' => 'Mahogany', 'size' => 'XXL', 'price' => 159000, 'stock' => 0],
                    ['color' => 'Mahogany', 'size' => 'Pashmina', 'price' => 60000, 'stock' => 0],
                    ['color' => 'Purple', 'size' => 'XS', 'price' => 139000, 'stock' => 0],
                    ['color' => 'Purple', 'size' => 'S', 'price' => 139000, 'stock' => 0],
                    ['color' => 'Purple', 'size' => 'M', 'price' => 149000, 'stock' => 0],
                    ['color' => 'Purple', 'size' => 'L', 'price' => 149000, 'stock' => 0],
                    ['color' => 'Purple', 'size' => 'XL', 'price' => 159000, 'stock' => 0],
                    ['color' => 'Purple', 'size' => 'XXL', 'price' => 159000, 'stock' => 0],
                    ['color' => 'Purple', 'size' => 'Pashmina', 'price' => 60000, 'stock' => 0],
                    ['color' => 'Gray Wolf', 'size' => 'XS', 'price' => 139000, 'stock' => 0],
                    ['color' => 'Gray Wolf', 'size' => 'S', 'price' => 139000, 'stock' => 0],
                    ['color' => 'Gray Wolf', 'size' => 'M', 'price' => 149000, 'stock' => 0],
                    ['color' => 'Gray Wolf', 'size' => 'L', 'price' => 149000, 'stock' => 0],
                    ['color' => 'Gray Wolf', 'size' => 'XL', 'price' => 159000, 'stock' => 0],
                    ['color' => 'Gray Wolf', 'size' => 'XXL', 'price' => 159000, 'stock' => 0],
                    ['color' => 'Gray Wolf', 'size' => 'Pashmina', 'price' => 60000, 'stock' => 0],
                ],
            ],
            [
                'category_slug' => 'gamis-dress',
                'name' => 'Fadila Abaya by Ragela',
                'description' => "<p><strong>Fadila Abaya by Ragela</strong></p>\n<p>Abaya dengan desain simple, elegan, dan berkelas yang siap menemani setiap aktivitasmu. Cocok dipakai untuk daily wear maupun acara spesial agar tetap tampil syar'i dan menawan. 🤍</p>\n<p><strong>✨ Material ZET Black Premium</strong><br>* Lembut & nyaman di kulit<br>* Adem dipakai sepanjang hari<br>* Jatuh dengan indah, memberikan siluet yang elegan<br>* Tidak mudah kusut, praktis untuk aktivitas sehari-hari</p>\n<p><strong>🤍 Keunggulan Fadila Abaya</strong><br>✨ Desain minimalis dengan aksen garis yang elegan<br>✨ Cutting longgar, flowy & nyaman dipakai<br>✨ Detail kantong fungsional yang stylish<br>✨ Cocok untuk daily outfit hingga acara spesial</p>\n<p><strong>📏 Size Chart</strong><br>XS : LD 90 | PB 130 cm<br>S : LD 95 | PB 135 cm<br>M : LD 100 | PB 138 cm<br>L : LD 104 | PB 140 cm<br>XL : LD 110 | PB 140 cm<br>XXL : LD 120 | PB 140 cm</p>\n<p><strong>💰 Price List</strong><br>Abaya 209K All Size<br>Pasmina : 60K</p>\n<p><strong>PO Close tanggal 31 Oktober</strong><br>Fadila Abaya | Pashmina Allsize 170x70 | Size XS - XXL<br><strong>🎨 PILIHAN WARNA:</strong><br>- Black White<br>- Black Gold</p>\n<p><strong>Status:</strong> Pre-Order<br><strong>Berat:</strong> 400 gr</p>",
                'base_price' => 209000,
                'weight_grams' => 400,
                'type' => Product::TYPE_PRE_ORDER,
                'pre_order_close_at' => '2026-10-31 23:59:59',
                'minimum_dp_percentage' => 50.00,
                'is_active' => true,
                'images' => SyncProductFolderImagesSeeder::imagesForSlug('fadila-abaya-by-ragela'),
                'variants' => [
                    ['color' => 'Black White', 'size' => 'XS', 'price' => 209000, 'stock' => 0],
                    ['color' => 'Black White', 'size' => 'S', 'price' => 209000, 'stock' => 0],
                    ['color' => 'Black White', 'size' => 'M', 'price' => 209000, 'stock' => 0],
                    ['color' => 'Black White', 'size' => 'L', 'price' => 209000, 'stock' => 0],
                    ['color' => 'Black White', 'size' => 'XL', 'price' => 209000, 'stock' => 0],
                    ['color' => 'Black White', 'size' => 'XXL', 'price' => 209000, 'stock' => 0],
                    ['color' => 'Black White', 'size' => 'Pashmina', 'price' => 60000, 'stock' => 0],
                    ['color' => 'Black Gold', 'size' => 'XS', 'price' => 209000, 'stock' => 0],
                    ['color' => 'Black Gold', 'size' => 'S', 'price' => 209000, 'stock' => 0],
                    ['color' => 'Black Gold', 'size' => 'M', 'price' => 209000, 'stock' => 0],
                    ['color' => 'Black Gold', 'size' => 'L', 'price' => 209000, 'stock' => 0],
                    ['color' => 'Black Gold', 'size' => 'XL', 'price' => 209000, 'stock' => 0],
                    ['color' => 'Black Gold', 'size' => 'XXL', 'price' => 209000, 'stock' => 0],
                    ['color' => 'Black Gold', 'size' => 'Pashmina', 'price' => 60000, 'stock' => 0],
                ],
            ],
            ZulaikaMukenaBatch02Seeder::productData(),
        ];

        foreach ($products as $productData) {
            $productData['name'] = str_ireplace(
                ['Ragela Hijab', 'Ragella', 'Ragela'],
                'Maelani Collection',
                $productData['name'],
            );
            $productData['description'] = str_ireplace(
                ['Ragela Hijab', 'Ragella', 'Ragela'],
                'Maelani Collection',
                $productData['description'] ?? '',
            );

            $category = Category::where('slug', $productData['category_slug'])->first();

            if (! $category) {
                $this->command->warn("Kategori {$productData['category_slug']} tidak ditemukan. Lewati produk {$productData['name']}.");

                continue;
            }

            $product = Product::updateOrCreate(
                ['slug' => $productData['slug'] ?? Str::slug($productData['name'])],
                [
                    'category_id' => $category->id,
                    'name' => $productData['name'],
                    'slug' => $productData['slug'] ?? Str::slug($productData['name']),
                    'description' => $productData['description'] ?? null,
                    'base_price' => $productData['base_price'],
                    'weight_grams' => $productData['weight_grams'] ?? 300,
                    'type' => $productData['type'] ?? Product::TYPE_READY_STOCK,
                    'pre_order_close_at' => $productData['pre_order_close_at'] ?? null,
                    'minimum_dp_percentage' => $productData['minimum_dp_percentage'] ?? 50.00,
                    'is_active' => $productData['is_active'] ?? true,
                ]
            );

            if (! empty($productData['images'])) {
                foreach ($productData['images'] as $index => $imageData) {
                    ProductImage::updateOrCreate(
                        [
                            'product_id' => $product->id,
                            'image_path' => $imageData['image_path'],
                        ],
                        [
                            'product_id' => $product->id,
                            'image_path' => $imageData['image_path'],
                            'sort_order' => $imageData['sort_order'] ?? $index,
                            'is_primary' => $imageData['is_primary'] ?? ($index === 0),
                        ]
                    );
                }
            }

            if (! empty($productData['variants'])) {
                foreach ($productData['variants'] as $variantData) {
                    ProductVariant::updateOrCreate(
                        [
                            'product_id' => $product->id,
                            'color' => $variantData['color'] ?? null,
                            'size' => $variantData['size'] ?? null,
                        ],
                        [
                            'product_id' => $product->id,
                            'color' => $variantData['color'] ?? null,
                            'size' => $variantData['size'] ?? null,
                            'sku' => $variantData['sku'] ?? Str::upper(Str::random(8)),
                            'price' => $variantData['price'] ?? null,
                            'stock' => $variantData['stock'] ?? 0,
                            'is_active' => $variantData['is_active'] ?? true,
                        ]
                    );
                }
            }

            $this->command->info("Produk {$product->name} berhasil ditambahkan/diperbarui.");
        }
    }
}
