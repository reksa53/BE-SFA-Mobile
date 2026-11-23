<?php

namespace Tests\Feature;

use App\Services\Cloudinary;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CloudinaryTest extends TestCase
{
    public function test_signature_sorts_params_and_appends_secret(): void
    {
        config(['services.cloudinary.secret' => 's']);

        $this->assertSame(
            sha1('folder=products&timestamp=123s'),
            Cloudinary::sign(['timestamp' => 123, 'folder' => 'products'])
        );
    }

    public function test_upload_returns_public_id_and_url_is_built_from_it(): void
    {
        config(['services.cloudinary' => ['cloud_name' => 'demo', 'key' => 'k', 'secret' => 's']]);
        Http::fake(['api.cloudinary.com/*' => Http::response(['public_id' => 'products/abc'])]);

        $id = Cloudinary::upload(UploadedFile::fake()->create('a.jpg', 10, 'image/jpeg'), 'products');

        $this->assertSame('products/abc', $id);
        Http::assertSent(fn ($r) => str_contains($r->url(), '/v1_1/demo/image/upload'));
        $this->assertStringContainsString('/demo/image/upload/', Cloudinary::url($id));
        $this->assertNull(Cloudinary::url(null));
    }
}