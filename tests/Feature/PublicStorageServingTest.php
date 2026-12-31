<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PublicStorageServingTest extends TestCase
{
    public function test_public_storage_urls_serve_files_without_a_signature(): void
    {
        $storageRoot = sys_get_temp_dir().'/public-storage-serving-'.getmypid();
        $originalPublicDisk = Storage::disk('public');

        try {
            Storage::set('public', Storage::build([
                'driver' => 'local',
                'root' => $storageRoot,
                'url' => '/storage',
                'visibility' => 'public',
                'throw' => true,
            ]));

            $path = 'product-comparisons/supplier-quote.pdf';
            $contents = '%PDF-1.4 public quote';
            Storage::disk('public')->put($path, $contents);

            $this->get(Storage::disk('public')->url($path))
                ->assertOk()
                ->assertStreamedContent($contents);
        } finally {
            Storage::set('public', $originalPublicDisk);
            File::deleteDirectory($storageRoot);
        }
    }

    public function test_private_temporary_urls_use_a_separate_storage_prefix(): void
    {
        $url = Storage::disk('local')->temporaryUrl(
            'product-comparisons/private-quote.pdf',
            now()->addHour(),
        );

        $this->assertSame(
            '/private-storage/product-comparisons/private-quote.pdf',
            parse_url($url, PHP_URL_PATH),
        );
    }
}
