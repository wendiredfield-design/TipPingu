<?php

declare(strict_types=1);

namespace App\Enums;

enum DonationStatus: string
{
    case Pending = 'pending';
    case Paid = 'paid';
    case Expired = 'expired';
    case Failed = 'failed';
    case Refunded = 'refunded';
}
