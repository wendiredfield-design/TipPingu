<?php

declare(strict_types=1);

namespace App\Events;

use App\Models\Donation;
use Illuminate\Broadcasting\Channel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

class DonationAlertDispatched implements ShouldBroadcast, ShouldDispatchAfterCommit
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
        $d->loadMissing('mediaAsset', 'creator');

        return [
            'id' => $d->id,
            'name' => $d->donor_name,
            'amount' => (int) $d->gross_amount,
            'message' => (string) $d->message,
            'tts' => $d->creator->tts_enabled,
            'media_type' => $d->media_type ?: 'text',
            'video_url' => $d->video_url,
            'video_provider' => $d->video_provider,
            'video_embed_url' => $d->video_embed_url,
            'media' => $d->mediaAsset?->toPublicArray(30),
        ];
    }
}
