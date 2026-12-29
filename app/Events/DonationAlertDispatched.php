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
        $d->loadMissing('mediaAsset', 'creator', 'overlayQueue');
        $requestedAmount = (int) $d->requested_amount;

        return [
            'id' => $d->overlayQueue?->public_id,
            'name' => $d->donor_name,
            'amount' => $requestedAmount > 0 ? $requestedAmount : (int) $d->gross_amount,
            'message' => (string) $d->message,
            'tts' => $d->creator->tts_enabled,
            'media_type' => $d->media_type ?: 'text',
            'media' => $d->mediaAsset ? ['url' => $d->mediaAsset->signedUrl(30)] : null,
        ];
    }
}
