<?php

declare(strict_types=1);

namespace App\Enums;

enum FeeBearer: string
{
    case Donor = 'donor';
    case Creator = 'creator';
}
