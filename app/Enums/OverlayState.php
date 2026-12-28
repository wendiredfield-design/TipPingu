<?php

declare(strict_types=1);

namespace App\Enums;

enum OverlayState: string
{
    case Queued = 'queued';
    case Playing = 'playing';
    case Played = 'played';
    case Skipped = 'skipped';
}
