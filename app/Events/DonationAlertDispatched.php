<?php

declare(strict_types=1);

namespace App\Events;

use App\Models\Donation;
use App\Services\Media\VideoLinkService;
use Illuminate\Broadcasting\Channel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

class DonationAlertDispatched implements ShouldBroadcastNow, ShouldDispatchAfterCommit
{
    use Dispatchable;

    public function __construct(public Donation $donation) {}

    public function broadcastOn(): Channel
    {
        return new Channel('overlay.'.$this->donation->creator->overlay_token);
    }

    public function broadcastAs(): string
    {
        return 'alert';
    }

    public function broadcastWith(): array
    {
        return self::payload($this->donation);
    }

    public static function payload(Donation $d): array
    {
        $d->loadMissing('mediaAsset', 'creator', 'overlayQueue');
        $requestedAmount = (int) $d->requested_amount;
        $mediaType = $d->media_type ?: 'text';
        $media = null;

        if ($d->mediaAsset) {
            $media = [
                'url' => $d->mediaAsset->signedUrl(30),
                'mime_type' => $d->mediaAsset->mime_type,
                'kind' => $d->mediaAsset->kind,
            ];
        } elseif (in_array($mediaType, ['video_link', 'music', 'link'], true) && is_string($d->video_url) && $d->video_url !== '') {
            $embedUrl = is_string($d->video_embed_url) && str_starts_with($d->video_embed_url, 'https://')
                ? $d->video_embed_url
                : null;
            if ($embedUrl === null && $d->video_provider === 'tiktok') {
                $embedUrl = app(VideoLinkService::class)->resolveTikTokEmbedFromUrl($d->video_url);
            }
            $media = [
                'url' => $d->video_url,
                'embed_url' => $embedUrl,
                'provider' => $d->video_provider,
                'start_seconds' => $mediaType === 'video_link' ? max(0, (int) ($d->video_start_seconds ?? 0)) : 0,
            ];
            if ($mediaType === 'music' && $d->video_provider === 'youtube') {
                if (preg_match('#(?:v=|/embed/|youtu\.be/)([A-Za-z0-9_-]{11})#', $d->video_url, $ym) === 1) {
                    $media['video_id'] = $ym[1];
                    $media['thumbnail'] = "https://i.ytimg.com/vi/{$ym[1]}/hqdefault.jpg";
                }
                $media['title'] = trim((string) $d->message) !== '' ? trim((string) $d->message) : 'Musik YouTube';
                $media['channel'] = 'YouTube Music';
            }
        }

        $amount = $requestedAmount > 0 ? $requestedAmount : (int) $d->gross_amount;
        $creator = $d->creator;
        $playDuration = null;
        if ($d->play_duration_seconds !== null && (int) $d->play_duration_seconds > 0) {
            $playDuration = (int) $d->play_duration_seconds;
        } elseif ($mediaType === 'music') {
            $playDuration = max(30, min(1200, (int) ($creator->music_max_duration_seconds ?? 360)));
        } elseif (in_array($mediaType, ['video_link', 'voice_note', 'audio', 'image', 'video_upload', 'link'], true)) {
            $rate = max(1, (int) ($creator->mediashare_rate_per_second ?? 56));
            $technicalCeiling = max(60, (int) config('donation.mediashare_technical_max_seconds', 3600));
            $playDuration = max(5, min($technicalCeiling, (int) floor($amount / $rate)));
        }

        return [
            'id' => $d->overlayQueue?->public_id,
            'donation_id' => $d->id,
            'name' => $d->donor_name,
            'amount' => $amount,
            'message' => (string) $d->message,
            'tts' => $creator->tts_enabled,
            'media_type' => $mediaType,
            'play_duration' => $playDuration,
            'video_start_seconds' => $mediaType === 'video_link' ? max(0, (int) ($d->video_start_seconds ?? 0)) : 0,
            'media' => $media,
        ];
    }
}
