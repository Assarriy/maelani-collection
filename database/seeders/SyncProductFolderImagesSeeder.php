<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\ProductImage;
use Illuminate\Database\Seeder;

class SyncProductFolderImagesSeeder extends Seeder
{
    /**
     * @var array<string, list<string>>
     */
    private const IMAGE_FILES_BY_PRODUCT_SLUG = [
        'nayya-mukena-by-ragella' => [
            'photo_2026-10-28_09-21-42.jpg',
            'photo_2026-10-28_09-21-52.jpg',
            'photo_2026-10-28_09-22-03.jpg',
            'photo_2026-10-28_09-22-11.jpg',
            'photo_2026-10-28_09-22-45.jpg',
            'photo_2026-10-28_09-23-08.jpg',
            'photo_2026-10-28_09-24-27.jpg',
        ],
        'marwah-mukena-by-ragela-hijab' => [
            'photo_2026-10-28_09-16-14.jpg',
            'photo_2026-10-28_09-16-24.jpg',
            'photo_2026-10-28_09-16-28.jpg',
            'photo_2026-10-28_09-16-32.jpg',
            'photo_2026-10-28_09-16-36.jpg',
            'photo_2026-10-28_09-16-41.jpg',
            'photo_2026-10-28_09-17-22.jpg',
        ],
        'saviera-mukena-by-ragella' => [
            'photo_2026-10-17_09-02-57.jpg',
            'photo_2026-10-17_09-03-12.jpg',
            'photo_2026-10-17_09-03-20.jpg',
            'photo_2026-10-17_09-03-33.jpg',
            'photo_2026-10-17_09-03-45.jpg',
            'photo_2026-10-17_09-04-31.jpg',
        ],
        'erina-dress' => [
            'photo_2026-10-28_09-10-05.jpg',
            'photo_2026-10-28_09-10-24.jpg',
            'photo_2026-10-28_09-10-47.jpg',
            'photo_2026-10-28_09-11-11.jpg',
            'photo_2026-10-28_09-12-06.jpg',
            'photo_2026-10-28_09-12-29.jpg',
            'photo_2026-10-28_09-12-52.jpg',
        ],
        'crystal-bross-by-zanuni' => [
            'photo_2026-10-28_11-23-40.jpg',
            'photo_2026-10-28_11-23-53.jpg',
            'photo_2026-10-28_11-24-00.jpg',
            'photo_2026-10-28_11-24-06.jpg',
            'photo_2026-10-28_11-24-21.jpg',
            'photo_2026-10-28_11-24-26.jpg',
            'photo_2026-10-28_11-24-30.jpg',
            'photo_2026-10-28_11-24-34.jpg',
            'photo_2026-10-28_11-25-38.jpg',
        ],
        'wanda-oneset-by-zanuni' => [
            'photo_2026-10-12_13-15-57.jpg',
            'photo_2026-10-12_14-07-36.jpg',
            'photo_2026-10-12_14-07-47.jpg',
            'photo_2026-10-12_14-09-00.jpg',
            'photo_2026-10-12_14-09-12.jpg',
            'photo_2026-10-12_14-11-16.jpg',
            'photo_2026-10-12_14-11-25.jpg',
            'photo_2026-10-12_14-12-06.jpg',
        ],
        'ayrin-dress-by-ragela' => [
            'photo_2026-10-05_09-10-27.jpg',
            'photo_2026-10-05_09-13-17.jpg',
            'photo_2026-10-05_09-13-28.jpg',
            'photo_2026-10-05_09-13-45.jpg',
            'photo_2026-10-05_09-13-55.jpg',
            'photo_2026-10-05_09-14-10.jpg',
            'photo_2026-10-05_09-14-29.jpg',
        ],
        'fadila-abaya-by-ragela' => [
            'photo_2026-10-28_14-59-20.jpg',
            'photo_2026-10-28_14-59-22.jpg',
            'photo_2026-10-28_14-59-28.jpg',
            'photo_2026-10-28_14-59-34.jpg',
            'photo_2026-10-28_14-59-44.jpg',
        ],
    ];

    /**
     * @return list<array{image_path: string, is_primary: bool, sort_order: int}>
     */
    public static function imagesForSlug(string $slug): array
    {
        $folder = match ($slug) {
            'nayya-mukena-by-ragella' => 'mukena-nayya',
            'marwah-mukena-by-ragela-hijab' => 'mukena-marwah',
            'saviera-mukena-by-ragella' => 'mukena_saviera',
            'erina-dress' => 'dress-erina',
            'crystal-bross-by-zanuni' => 'aksesoris-crytalbros',
            'wanda-oneset-by-zanuni' => 'dress-wanda',
            'ayrin-dress-by-ragela' => 'dress-ayrin',
            'fadila-abaya-by-ragela' => 'dress-fadila',
            default => null,
        };

        if ($folder === null) {
            return [];
        }

        return array_map(
            static fn (string $filename, int $index): array => [
                'image_path' => "images/product_images/{$folder}/{$filename}",
                'is_primary' => $index === 0,
                'sort_order' => $index,
            ],
            self::IMAGE_FILES_BY_PRODUCT_SLUG[$slug],
            array_keys(self::IMAGE_FILES_BY_PRODUCT_SLUG[$slug]),
        );
    }

    /**
     * Attach the R2 image galleries without changing product details or stock.
     */
    public function run(): void
    {
        foreach (array_keys(self::IMAGE_FILES_BY_PRODUCT_SLUG) as $slug) {
            $product = Product::query()->where('slug', $slug)->first();

            if ($product === null) {
                $this->command?->warn("Produk {$slug} tidak ditemukan; galeri gambar dilewati.");

                continue;
            }

            foreach (self::imagesForSlug($slug) as $image) {
                ProductImage::updateOrCreate(
                    [
                        'product_id' => $product->id,
                        'image_path' => $image['image_path'],
                    ],
                    [
                        'is_primary' => $image['is_primary'],
                        'sort_order' => $image['sort_order'],
                    ],
                );
            }

            $this->command?->info("Galeri gambar {$product->name} berhasil disinkronkan.");
        }
    }
}
