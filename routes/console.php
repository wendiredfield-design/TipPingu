<?php

declare(strict_types=1);

use App\Jobs\ProcessPaidDonation;
use App\Models\Donation;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('donations:retry', function (): void {
    Donation::where('status', 'pending')
        ->whereNotNull('midtrans_transaction_id')
        ->whereBetween('created_at', [now()->subDay(), now()->subMinutes(2)])
        ->each(fn (Donation $d) => ProcessPaidDonation::dispatch($d->order_id));
})->purpose('Retry processing pending donations that have a Midtrans transaction ID');

Schedule::command('donations:retry')->everyFiveMinutes();
