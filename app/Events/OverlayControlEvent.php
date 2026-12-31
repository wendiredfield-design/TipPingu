<?php

declare(strict_types=1);

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;

class OverlayControlEvent implements ShouldBroadcastNow
{
    use Dispatchable;

    /**
     * @param  array<string, mixed>  $payload
     */
    public function __construct(
        public string $token,
        public string $action,
        public array $payload = [],
    ) {}

    public function broadcastOn(): Channel
    {
        return new Channel('overlay.'.$this->token);
    }

    public function broadcastAs(): string
    {
        return 'control';
    }

    /**
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        return [
            'action' => $this->action,
            'timestamp' => now()->toIso8601String(),
        ] + $this->payload;
    }
}
