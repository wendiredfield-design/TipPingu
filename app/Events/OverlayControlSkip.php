<?php

declare(strict_types=1);

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

class OverlayControlSkip implements ShouldBroadcast, ShouldDispatchAfterCommit
{
    use Dispatchable;

    public function __construct(public string $token, public string $id) {}

    public function broadcastOn(): Channel
    {
        return new Channel('overlay.'.$this->token);
    }

    public function broadcastAs(): string
    {
        return 'skip';
    }
}
