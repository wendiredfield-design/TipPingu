<?php

declare(strict_types=1);

namespace App\Services\Media;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class CloudinaryService
{
    public function isConfigured(): bool
    {
        $creds = $this->credentials();

        return $creds['cloud_name'] !== ''
            && (
                ($creds['api_key'] !== '' && $creds['api_secret'] !== '')
                || $creds['upload_preset'] !== ''
            );
    }

    /**
     * Upload an image to Cloudinary and return its HTTPS secure_url.
     *
     * @return array{secure_url: string, public_id: string}
     */
    public function uploadImage(UploadedFile $file, string $folder = 'tippingu/avatars'): array
    {
        $creds = $this->credentials();
        if (! $this->isConfigured()) {
            throw new \RuntimeException('Konfigurasi Cloudinary belum lengkap.');
        }

        $endpoint = "https://api.cloudinary.com/v1_1/{$creds['cloud_name']}/image/upload";
        $payload = [
            'folder' => trim($folder, '/'),
        ];

        if ($creds['api_key'] !== '' && $creds['api_secret'] !== '') {
            $timestamp = time();
            $signParams = [
                'folder' => $payload['folder'],
                'timestamp' => (string) $timestamp,
            ];
            ksort($signParams);
            $toSign = collect($signParams)
                ->map(fn (string $v, string $k): string => "{$k}={$v}")
                ->implode('&');
            $payload['api_key'] = $creds['api_key'];
            $payload['timestamp'] = $timestamp;
            $payload['signature'] = sha1($toSign.$creds['api_secret']);
        } else {
            $payload['upload_preset'] = $creds['upload_preset'];
        }

        $realPath = $file->getRealPath();
        $contents = is_string($realPath) && $realPath !== '' ? file_get_contents($realPath) : false;
        if ($contents === false) {
            throw new \RuntimeException('Tidak dapat membaca file gambar yang diunggah.');
        }

        $response = Http::connectTimeout(5)
            ->timeout(20)
            ->attach('file', $contents, $file->getClientOriginalName() ?: 'avatar.png')
            ->post($endpoint, $payload);

        if (! $response->successful()) {
            Log::warning('cloudinary.upload_failed', [
                'status' => $response->status(),
                'error' => (string) $response->json('error.message', ''),
            ]);

            throw new \RuntimeException('Upload gambar ke Cloudinary gagal.');
        }

        $secureUrl = (string) $response->json('secure_url', '');
        $publicId = (string) $response->json('public_id', '');
        if ($secureUrl === '' || ! str_starts_with($secureUrl, 'https://')) {
            throw new \RuntimeException('Cloudinary tidak mengembalikan secure_url yang valid.');
        }

        return [
            'secure_url' => $secureUrl,
            'public_id' => $publicId,
        ];
    }

    /**
     * Delete a previously uploaded Cloudinary image by its full URL or public_id.
     */
    public function deleteByUrl(string $urlOrPublicId): bool
    {
        $creds = $this->credentials();
        if ($creds['cloud_name'] === '' || $creds['api_key'] === '' || $creds['api_secret'] === '') {
            return false;
        }

        $publicId = $this->extractPublicId($urlOrPublicId);
        if ($publicId === null || $publicId === '') {
            return false;
        }

        $timestamp = time();
        $signature = sha1("public_id={$publicId}&timestamp={$timestamp}{$creds['api_secret']}");

        try {
            $response = Http::asForm()
                ->connectTimeout(5)
                ->timeout(10)
                ->post("https://api.cloudinary.com/v1_1/{$creds['cloud_name']}/image/destroy", [
                    'public_id' => $publicId,
                    'api_key' => $creds['api_key'],
                    'timestamp' => $timestamp,
                    'signature' => $signature,
                ]);

            return $response->successful();
        } catch (\Throwable) {
            return false;
        }
    }

    public function extractPublicId(string $urlOrPublicId): ?string
    {
        $value = trim($urlOrPublicId);
        if ($value === '') {
            return null;
        }

        if (! str_starts_with($value, 'http://') && ! str_starts_with($value, 'https://')) {
            return $value;
        }

        $path = (string) parse_url($value, PHP_URL_PATH);
        if (preg_match('#/upload/(?:v\d+/)?(.+?)\.[A-Za-z0-9]+$#', $path, $m) === 1) {
            return $m[1];
        }

        return null;
    }

    /**
     * @return array{cloud_name: string, api_key: string, api_secret: string, upload_preset: string}
     */
    private function credentials(): array
    {
        $cloudName = trim((string) config('cloudinary.cloud_name', ''));
        $apiKey = trim((string) config('cloudinary.api_key', ''));
        $apiSecret = trim((string) config('cloudinary.api_secret', ''));
        $uploadPreset = trim((string) config('cloudinary.upload_preset', ''));

        $url = trim((string) config('cloudinary.url', ''));
        if ($url !== '' && str_starts_with($url, 'cloudinary://')) {
            $parts = parse_url($url);
            if (is_array($parts)) {
                if ($cloudName === '' && isset($parts['host'])) {
                    $cloudName = trim((string) $parts['host']);
                }
                if ($apiKey === '' && isset($parts['user'])) {
                    $apiKey = trim((string) rawurldecode((string) $parts['user']));
                }
                if ($apiSecret === '' && isset($parts['pass'])) {
                    $apiSecret = trim((string) rawurldecode((string) $parts['pass']));
                }
            }
        }

        return [
            'cloud_name' => $cloudName,
            'api_key' => $apiKey,
            'api_secret' => $apiSecret,
            'upload_preset' => $uploadPreset,
        ];
    }
}
