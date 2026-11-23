<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;

// Unggah dan hapus gambar lewat REST API Cloudinary (tanpa SDK).
// Yang disimpan di database adalah public_id, bukan URL.
class Cloudinary
{
    public static function upload(UploadedFile $file, string $folder): string
    {
        $p = ['folder' => $folder, 'timestamp' => time()];

        return Http::attach('file', $file->get(), $file->getClientOriginalName())
            ->post(self::api('image/upload'), $p + self::auth($p))
            ->throw()
            ->json('public_id');
    }

    public static function delete(string $publicId): void
    {
        $p = ['public_id' => $publicId, 'timestamp' => time()];
        Http::asForm()->post(self::api('image/destroy'), $p + self::auth($p));
    }

    // alamat gambar untuk Flutter: format dan kualitas otomatis, lebar maksimal 600
    public static function url(?string $publicId): ?string
    {
        if (! $publicId) {
            return null;
        }

        return 'https://res.cloudinary.com/'.config('services.cloudinary.cloud_name')
            .'/image/upload/f_auto,q_auto,w_600,c_limit/'.$publicId;
    }

    // tanda tangan Cloudinary: parameter diurutkan, digabung k=v&k=v, ditambah secret, lalu sha1
    public static function sign(array $params): string
    {
        ksort($params);

        return sha1(urldecode(http_build_query($params)).config('services.cloudinary.secret'));
    }

    private static function auth(array $p): array
    {
        return ['api_key' => config('services.cloudinary.key'), 'signature' => self::sign($p)];
    }

    private static function api(string $path): string
    {
        return 'https://api.cloudinary.com/v1_1/'.config('services.cloudinary.cloud_name').'/'.$path;
    }
}