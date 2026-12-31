<?php

declare(strict_types=1);

namespace App\Services\Media;

use App\Models\MediaAsset;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;

class MediaUploadService
{
    /**
     * Explicitly allowed audio extensions (lowercase, no leading dot).
     */
    public const ALLOWED_EXTENSIONS = [
        'mp3', 'wav', 'ogg', 'oga', 'opus', 'm4a', 'aac', 'flac', 'webm', 'mp4', '3gp',
    ];

    /**
     * Explicitly blocked dangerous extensions (checked against ALL dot segments to defeat double extensions).
     */
    public const BLOCKED_EXTENSIONS = [
        'php', 'php3', 'php4', 'php5', 'php7', 'php8', 'phtml', 'phar', 'inc',
        'exe', 'dll', 'msi', 'bat', 'cmd', 'com', 'ps1', 'vbs', 'scr', 'sh', 'bash', 'zsh',
        'js', 'mjs', 'cjs', 'jsx', 'ts', 'html', 'htm', 'xhtml', 'svg', 'xml', 'xslt',
        'py', 'pyc', 'rb', 'pl', 'cgi', 'jsp', 'asp', 'aspx', 'htaccess', 'env',
        'zip', 'rar', '7z', 'tar', 'gz', 'apk', 'dmg', 'iso', 'jar', 'sql',
    ];

    /**
     * Whitelisted MIME types verified from real file content (finfo).
     * Note: video/webm and video/mp4 are allowed ONLY when extension is webm/m4a/mp4/3gp
     * because browser MediaRecorder commonly outputs webm/mp4 containers for audio voice notes.
     */
    public const ALLOWED_MIMES = [
        'audio/mpeg',
        'audio/mp3',
        'audio/x-mpeg',
        'audio/wav',
        'audio/x-wav',
        'audio/wave',
        'audio/vnd.wave',
        'audio/ogg',
        'application/ogg',
        'audio/opus',
        'audio/webm',
        'audio/mp4',
        'audio/x-m4a',
        'audio/m4a',
        'audio/aac',
        'audio/x-aac',
        'audio/flac',
        'audio/x-flac',
        'audio/3gpp',
        'audio/3gpp2',
        'video/webm', // MediaRecorder audio-only webm container
        'video/mp4',  // iOS Safari MediaRecorder audio-only mp4 container
        'application/octet-stream', // fallback checked against strict header magic below
    ];

    public const ALLOWED_IMAGE_EXTENSIONS = [
        'jpg', 'jpeg', 'png', 'webp', 'gif',
    ];

    public const ALLOWED_VIDEO_EXTENSIONS = [
        'mp4', 'webm', 'mov', 'ogv',
    ];

    public const ALLOWED_IMAGE_MIMES = [
        'image/jpeg',
        'image/png',
        'image/webp',
        'image/gif',
    ];

    public const ALLOWED_VIDEO_MIMES = [
        'video/mp4',
        'video/webm',
        'video/quicktime',
        'video/ogg',
    ];

    public function maxKilobytes(): int
    {
        return max(512, (int) config('donation.media_max_kb', 10240));
    }

    public function disk(): string
    {
        return (string) config('donation.media_disk', 'local');
    }

    public function storeAudio(
        UploadedFile $file,
        string $kind,
        ?int $uploadedByUserId = null,
        ?int $creatorId = null,
        ?int $durationSeconds = null,
        ?string $ownerType = null,
        ?int $ownerId = null,
    ): MediaAsset {
        if (! in_array($kind, ['voice_note', 'audio'], true)) {
            throw new InvalidArgumentException('Jenis media audio tidak valid.');
        }

        if (! $file->isValid()) {
            throw new InvalidArgumentException('File audio gagal diunggah atau rusak.');
        }

        $sizeBytes = (int) $file->getSize();
        $maxBytes = $this->maxKilobytes() * 1024;
        if ($sizeBytes <= 0) {
            throw new InvalidArgumentException('File audio kosong.');
        }
        if ($sizeBytes > $maxBytes) {
            $maxMb = round($this->maxKilobytes() / 1024, 1);
            throw new InvalidArgumentException("Ukuran file audio melebihi batas maksimal ({$maxMb} MB).");
        }

        $rawOriginal = (string) $file->getClientOriginalName();
        $sanitizedName = $this->sanitizeDisplayName($rawOriginal);
        $ext = strtolower((string) $file->getClientOriginalExtension());

        // Reject double dangerous extensions (e.g., payload.php.mp3)
        $segments = explode('.', strtolower(basename($rawOriginal)));
        foreach ($segments as $segment) {
            $cleanSeg = trim($segment);
            if ($cleanSeg !== '' && in_array($cleanSeg, self::BLOCKED_EXTENSIONS, true)) {
                throw new InvalidArgumentException('Tipe file berbahaya tidak diizinkan.');
            }
        }

        if ($ext === '' || ! in_array($ext, self::ALLOWED_EXTENSIONS, true)) {
            throw new InvalidArgumentException('Format file tidak didukung. Gunakan MP3, WAV, OGG, M4A, AAC, FLAC, OPUS, atau WEBM.');
        }

        // Inspect real MIME type from file contents (magic bytes)
        $realPath = $file->getRealPath();
        $detectedMime = strtolower((string) ($file->getMimeType() ?: ''));

        if ($realPath !== false && is_file($realPath)) {
            $header = (string) file_get_contents($realPath, false, null, 0, 64);
            $this->rejectDangerousMagicBytes($header);

            if ($detectedMime === '' || $detectedMime === 'application/octet-stream') {
                if (! $this->hasRecognizedAudioMagic($header)) {
                    throw new InvalidArgumentException('Isi file tidak dikenali sebagai audio yang valid.');
                }
                $detectedMime = $this->fallbackMimeForExtension($ext);
            }
        }

        if (! in_array($detectedMime, self::ALLOWED_MIMES, true)) {
            throw new InvalidArgumentException("Tipe konten file ({$detectedMime}) tidak diizinkan. Hanya file audio yang diperbolehkan.");
        }

        // Only allow video/webm or video/mp4 containers for audio/voice recording extensions
        if (in_array($detectedMime, ['video/webm', 'video/mp4'], true) && ! in_array($ext, ['webm', 'mp4', 'm4a', '3gp'], true)) {
            throw new InvalidArgumentException('Ekstensi dan isi file tidak cocok.');
        }

        $safeMime = $detectedMime === 'video/webm'
            ? 'audio/webm'
            : ($detectedMime === 'video/mp4' ? 'audio/mp4' : $detectedMime);

        $uuid = (string) Str::uuid();
        $safeExt = $ext;
        $folder = 'media/'.now()->format('Y/m');
        $storagePath = "{$folder}/{$uuid}.{$safeExt}";
        $disk = $this->disk();

        $stored = Storage::disk($disk)->putFileAs($folder, $file, "{$uuid}.{$safeExt}");
        if (! is_string($stored) || $stored === '') {
            throw new \RuntimeException('Gagal menyimpan file media dengan aman.');
        }

        $sha256 = $realPath !== false && is_file($realPath) ? hash_file('sha256', $realPath) : null;
        $safeDuration = $durationSeconds !== null ? max(0, min(3600, $durationSeconds)) : null;

        return MediaAsset::create([
            'uuid' => $uuid,
            'owner_type' => $ownerType,
            'owner_id' => $ownerId,
            'uploaded_by_user_id' => $uploadedByUserId,
            'creator_id' => $creatorId,
            'kind' => $kind,
            'disk' => $disk,
            'path' => $stored,
            'original_name' => $sanitizedName,
            'mime_type' => $safeMime,
            'extension' => $safeExt,
            'size_bytes' => $sizeBytes,
            'duration_seconds' => $safeDuration,
            'sha256' => is_string($sha256) ? $sha256 : null,
        ]);
    }

    public function storeImage(
        UploadedFile $file,
        ?int $uploadedByUserId = null,
        ?int $creatorId = null,
        ?string $ownerType = null,
        ?int $ownerId = null,
    ): MediaAsset {
        if (! $file->isValid()) {
            throw new InvalidArgumentException('File gambar gagal diunggah atau rusak.');
        }

        $sizeBytes = (int) $file->getSize();
        $maxBytes = min(5 * 1024 * 1024, $this->maxKilobytes() * 1024);
        if ($sizeBytes <= 0 || $sizeBytes > $maxBytes) {
            throw new InvalidArgumentException('Ukuran gambar harus antara 1 byte hingga 5 MB.');
        }

        $rawOriginal = (string) $file->getClientOriginalName();
        $this->rejectBlockedSegments($rawOriginal);
        $ext = strtolower((string) $file->getClientOriginalExtension());
        if ($ext === '' || ! in_array($ext, self::ALLOWED_IMAGE_EXTENSIONS, true)) {
            throw new InvalidArgumentException('Format gambar tidak didukung. Gunakan JPG, JPEG, PNG, WebP, atau GIF.');
        }

        $realPath = $file->getRealPath();
        $detectedMime = strtolower((string) ($file->getMimeType() ?: ''));
        if ($realPath !== false && is_file($realPath)) {
            $header = (string) file_get_contents($realPath, false, null, 0, 64);
            $this->rejectDangerousMagicBytes($header);
        }

        if (! in_array($detectedMime, self::ALLOWED_IMAGE_MIMES, true)) {
            throw new InvalidArgumentException('Isi file bukan gambar yang valid.');
        }

        return $this->persistUploadedFile($file, 'image', $detectedMime, $ext, $sizeBytes, null, $uploadedByUserId, $creatorId, $ownerType, $ownerId);
    }

    public function storeVideo(
        UploadedFile $file,
        ?int $uploadedByUserId = null,
        ?int $creatorId = null,
        ?int $durationSeconds = null,
        ?string $ownerType = null,
        ?int $ownerId = null,
    ): MediaAsset {
        if (! $file->isValid()) {
            throw new InvalidArgumentException('File video gagal diunggah atau rusak.');
        }

        $sizeBytes = (int) $file->getSize();
        $maxBytes = max(10 * 1024 * 1024, $this->maxKilobytes() * 1024);
        if ($sizeBytes <= 0 || $sizeBytes > $maxBytes) {
            $maxMb = round($maxBytes / (1024 * 1024), 1);
            throw new InvalidArgumentException("Ukuran video melebihi batas maksimal ({$maxMb} MB).");
        }

        $rawOriginal = (string) $file->getClientOriginalName();
        $this->rejectBlockedSegments($rawOriginal);
        $ext = strtolower((string) $file->getClientOriginalExtension());
        if ($ext === '' || ! in_array($ext, self::ALLOWED_VIDEO_EXTENSIONS, true)) {
            throw new InvalidArgumentException('Format video tidak didukung. Gunakan MP4, WebM, MOV, atau OGV.');
        }

        $realPath = $file->getRealPath();
        $detectedMime = strtolower((string) ($file->getMimeType() ?: ''));
        if ($realPath !== false && is_file($realPath)) {
            $header = (string) file_get_contents($realPath, false, null, 0, 64);
            $this->rejectDangerousMagicBytes($header);
        }

        if (! in_array($detectedMime, self::ALLOWED_VIDEO_MIMES, true)) {
            throw new InvalidArgumentException('Isi file bukan video yang valid.');
        }

        return $this->persistUploadedFile($file, 'video', $detectedMime, $ext, $sizeBytes, $durationSeconds, $uploadedByUserId, $creatorId, $ownerType, $ownerId);
    }

    private function rejectBlockedSegments(string $rawOriginal): void
    {
        $segments = explode('.', strtolower(basename($rawOriginal)));
        foreach ($segments as $segment) {
            $cleanSeg = trim($segment);
            if ($cleanSeg !== '' && in_array($cleanSeg, self::BLOCKED_EXTENSIONS, true)) {
                throw new InvalidArgumentException('Tipe file berbahaya tidak diizinkan.');
            }
        }
    }

    private function persistUploadedFile(
        UploadedFile $file,
        string $kind,
        string $safeMime,
        string $safeExt,
        int $sizeBytes,
        ?int $durationSeconds,
        ?int $uploadedByUserId,
        ?int $creatorId,
        ?string $ownerType,
        ?int $ownerId,
    ): MediaAsset {
        $uuid = (string) Str::uuid();
        $folder = 'media/'.now()->format('Y/m');
        $disk = $this->disk();
        $stored = Storage::disk($disk)->putFileAs($folder, $file, "{$uuid}.{$safeExt}");
        if (! is_string($stored) || $stored === '') {
            throw new \RuntimeException('Gagal menyimpan file media dengan aman.');
        }

        $realPath = $file->getRealPath();
        $sha256 = $realPath !== false && is_file($realPath) ? hash_file('sha256', $realPath) : null;
        $safeDuration = $durationSeconds !== null ? max(0, min(3600, $durationSeconds)) : null;

        return MediaAsset::create([
            'uuid' => $uuid,
            'owner_type' => $ownerType,
            'owner_id' => $ownerId,
            'uploaded_by_user_id' => $uploadedByUserId,
            'creator_id' => $creatorId,
            'kind' => $kind,
            'disk' => $disk,
            'path' => $stored,
            'original_name' => $this->sanitizeDisplayName((string) $file->getClientOriginalName()),
            'mime_type' => $safeMime,
            'extension' => $safeExt,
            'size_bytes' => $sizeBytes,
            'duration_seconds' => $safeDuration,
            'sha256' => is_string($sha256) ? $sha256 : null,
        ]);
    }

    public function deleteAsset(?MediaAsset $asset): void
    {
        if (! $asset) {
            return;
        }

        try {
            Storage::disk($asset->disk)->delete($asset->path);
        } catch (\Throwable) {
            // ignore storage errors on cleanup
        }

        $asset->delete();
    }

    private function sanitizeDisplayName(string $raw): string
    {
        $name = basename(str_replace('\\', '/', $raw));
        $name = preg_replace('/[\x00-\x1F\x7F<>:"\/\\\\|?*]+/', '', $name) ?? 'audio';
        $name = trim($name);

        if ($name === '') {
            return 'audio-file';
        }

        return mb_substr($name, 0, 180);
    }

    private function rejectDangerousMagicBytes(string $header): void
    {
        $trimmed = ltrim($header);
        $prefixes = [
            '<?php',
            '<?=',
            '<?xml',
            '#!/',
            'MZ',          // Windows PE executable (.exe, .dll)
            "\x7FELF",     // Linux ELF binary
            "\xCA\xFE\xBA\xBE", // Mach-O / Java class
            '<svg',
            '<html',
            '<script',
            '<!doctype',
        ];

        $lower = strtolower($trimmed);
        foreach ($prefixes as $prefix) {
            $check = in_array($prefix, ['MZ', "\x7FELF", "\xCA\xFE\xBA\xBE"], true)
                ? str_starts_with($header, $prefix)
                : str_starts_with($lower, strtolower($prefix));

            if ($check) {
                throw new InvalidArgumentException('Isi file terdeteksi berbahaya dan ditolak oleh sistem.');
            }
        }
    }

    private function hasRecognizedAudioMagic(string $header): bool
    {
        if (strlen($header) < 4) {
            return false;
        }

        return str_starts_with($header, 'ID3')                        // MP3 ID3v2
            || str_starts_with($header, "\xFF\xFB")                   // MP3 frame
            || str_starts_with($header, "\xFF\xF3")                   // MP3 frame
            || str_starts_with($header, "\xFF\xF2")                   // MP3 frame
            || str_starts_with($header, "\xFF\xF1")                   // AAC ADTS
            || str_starts_with($header, "\xFF\xF9")                   // AAC ADTS
            || str_starts_with($header, 'RIFF')                       // WAV
            || str_starts_with($header, 'OggS')                       // OGG / Opus
            || str_starts_with($header, 'fLaC')                       // FLAC
            || str_starts_with($header, "\x1A\x45\xDF\xA3")           // WEBM / EBML
            || substr($header, 4, 4) === 'ftyp';                      // M4A / MP4 / 3GP
    }

    private function fallbackMimeForExtension(string $ext): string
    {
        return match ($ext) {
            'mp3' => 'audio/mpeg',
            'wav' => 'audio/wav',
            'ogg', 'oga' => 'audio/ogg',
            'opus' => 'audio/opus',
            'm4a', 'mp4' => 'audio/mp4',
            'aac' => 'audio/aac',
            'flac' => 'audio/flac',
            'webm' => 'audio/webm',
            '3gp' => 'audio/3gpp',
            default => 'application/octet-stream',
        };
    }
}
