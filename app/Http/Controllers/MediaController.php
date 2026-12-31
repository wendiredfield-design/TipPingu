<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\MediaAsset;
use App\Models\SupportMessage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class MediaController
{
    private const SAFE_SERVE_MIMES = [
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
        'image/jpeg',
        'image/png',
        'image/webp',
        'image/gif',
        'video/mp4',
        'video/webm',
        'video/quicktime',
        'video/ogg',
    ];

    public function show(Request $request, MediaAsset $media): BinaryFileResponse
    {
        $authorized = $request->hasValidSignature();

        if (! $authorized) {
            $user = $request->user();
            if ($user !== null) {
                $authorized = $this->userCanAccess($user, $media);
            }
        }

        abort_unless($authorized, 403, 'Anda tidak memiliki akses ke file media ini.');

        $disk = Storage::disk($media->disk);
        abort_unless($disk->exists($media->path), 404, 'File media tidak ditemukan.');

        $fullPath = $disk->path($media->path);
        $mime = in_array($media->mime_type, self::SAFE_SERVE_MIMES, true)
            ? $media->mime_type
            : 'application/octet-stream';

        $downloadName = preg_replace('/[^A-Za-z0-9._\- ]+/', '_', (string) $media->original_name) ?: 'audio';

        return response()->file($fullPath, [
            'Content-Type' => $mime,
            'Content-Disposition' => 'inline; filename="'.$downloadName.'"',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=300',
            'Accept-Ranges' => 'bytes',
        ]);
    }

    private function userCanAccess(object $user, MediaAsset $media): bool
    {
        if (! empty($user->is_admin)) {
            return true;
        }

        if ($media->uploaded_by_user_id !== null && (int) $media->uploaded_by_user_id === (int) $user->id) {
            return true;
        }

        if ($media->creator_id !== null && $user->creator !== null && (int) $media->creator_id === (int) $user->creator->id) {
            return true;
        }

        if ($media->owner_type === 'support_message' && $media->owner_id !== null) {
            $msg = SupportMessage::with('ticket:id,user_id')->find($media->owner_id);
            if ($msg?->ticket !== null && (int) $msg->ticket->user_id === (int) $user->id) {
                return true;
            }
        }

        return false;
    }
}
