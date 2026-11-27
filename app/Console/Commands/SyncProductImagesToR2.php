<?php

namespace App\Console\Commands;

use Aws\S3\S3Client;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

#[Signature('products:sync-images-to-r2 {--dry-run : List the image files without uploading them}')]
#[Description('Upload public product images to the configured R2-compatible disk')]
class SyncProductImagesToR2 extends Command
{
    public function handle(): int
    {
        $diskConfiguration = config('filesystems.disks.public');
        $requiredSettings = [
            'key' => 'AWS_ACCESS_KEY_ID or R2_ACCESS_KEY_ID',
            'secret' => 'AWS_SECRET_ACCESS_KEY or R2_SECRET_ACCESS_KEY',
            'bucket' => 'AWS_BUCKET_PUBLIC, R2_PUBLIC_BUCKET, or R2_BUCKET',
            'endpoint' => 'AWS_ENDPOINT or R2_ENDPOINT',
            'url' => 'AWS_URL or R2_PUBLIC_URL',
        ];
        $missingSettings = collect($requiredSettings)
            ->filter(fn (string $setting, string $key) => blank($diskConfiguration[$key] ?? null))
            ->values()
            ->all();

        if (($diskConfiguration['driver'] ?? null) !== 's3' || $missingSettings !== []) {
            $this->error('Configure the public S3/R2 disk and its credentials and public URL before syncing images.');

            if ($missingSettings !== []) {
                $this->line('Missing settings: '.implode(', ', $missingSettings));
            }

            return self::FAILURE;
        }

        $sourceDirectory = public_path('images/product_images');

        if (! File::isDirectory($sourceDirectory)) {
            $this->error('The public/images/product_images directory does not exist.');

            return self::FAILURE;
        }

        $files = array_values(array_filter(
            File::allFiles($sourceDirectory),
            fn ($file) => in_array(strtolower($file->getExtension()), ['avif', 'gif', 'jpeg', 'jpg', 'png', 'webp'], true),
        ));

        usort($files, fn ($first, $second) => strnatcasecmp(
            str_replace(DIRECTORY_SEPARATOR, '/', $first->getRelativePathname()),
            str_replace(DIRECTORY_SEPARATOR, '/', $second->getRelativePathname()),
        ));

        if ($files === []) {
            $this->error('No product image files were found to sync.');

            return self::FAILURE;
        }

        if ($this->option('dry-run')) {
            $this->table(
                ['R2 object key'],
                array_map(
                    fn ($file) => ['images/product_images/'.str_replace(DIRECTORY_SEPARATOR, '/', $file->getRelativePathname())],
                    $files,
                ),
            );
            $this->info('Found '.count($files).' product image files. No files were uploaded.');

            return self::SUCCESS;
        }

        $client = new S3Client([
            'version' => 'latest',
            'region' => $diskConfiguration['region'],
            'endpoint' => $diskConfiguration['endpoint'],
            'use_path_style_endpoint' => $diskConfiguration['use_path_style_endpoint'] ?? true,
            'credentials' => [
                'key' => $diskConfiguration['key'],
                'secret' => $diskConfiguration['secret'],
            ],
        ]);

        foreach ($files as $file) {
            $relativePath = str_replace(DIRECTORY_SEPARATOR, '/', $file->getRelativePathname());
            $objectKey = 'images/product_images/'.$relativePath;
            $stream = fopen($file->getPathname(), 'rb');

            if ($stream === false) {
                $this->error("Unable to read product image: {$file->getRelativePathname()}");

                return self::FAILURE;
            }

            try {
                $client->putObject([
                    'Bucket' => $diskConfiguration['bucket'],
                    'Key' => $objectKey,
                    'Body' => $stream,
                    'ContentType' => File::mimeType($file->getPathname()) ?: 'application/octet-stream',
                ]);
            } finally {
                fclose($stream);
            }
        }

        $this->info('Uploaded '.count($files).' product image files to the public storage disk.');

        return self::SUCCESS;
    }
}
