<?php

declare(strict_types=1);

namespace App\Enums;

enum LedgerReference: string
{
    case Donation = 'donation';
    case Payout = 'payout';
    case Adjustment = 'adjustment';
}
