<?php

declare(strict_types=1);

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;

class OverlayTestAlert implements ShouldBroadcastNow
{
    use Dispatchable;

    /**
     * @param  array<string, bool|int|string>  $alert
     */
    public function __construct(
        public string $token,
        public array $alert,
    ) {}

    public function broadcastOn(): Channel
    {
        return new Channel('overlay.'.$this->token);
    }

    public function broadcastAs(): string
    {
        return 'test-alert';
    }

    /**
     * @return array<string, bool|int|string>
     */
    public function broadcastWith(): array
    {
        return $this->alert;
    }
}
