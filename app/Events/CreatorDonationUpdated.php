<?php

declare(strict_types=1);

namespace App\Events;

use App\Models\Donation;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

class CreatorDonationUpdated implements ShouldBroadcastNow, ShouldDispatchAfterCommit
{
    use Dispatchable;

    public function __construct(public Donation $donation) {}

    public function broadcastOn(): PrivateChannel
    {
        return new PrivateChannel('creator.'.$this->donation->creator_id);
    }

    public function broadcastAs(): string
    {
        return 'donation.updated';
    }

    public function broadcastWith(): array
    {
        return [
            'id' => $this->donation->id,
            'order_id' => $this->donation->order_id,
            'donor_name' => $this->donation->donor_name,
            'gross_amount' => (string) $this->donation->gross_amount,
            'fee_amount' => (string) $this->donation->fee_amount,
            'net_amount' => (string) $this->donation->net_amount,
            'status' => $this->donation->status->value,
            'paid_at' => $this->donation->paid_at?->toIso8601String(),
        ];
    }
}
