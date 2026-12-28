<?php

declare(strict_types=1);

use App\Jobs\ProcessPaidDonation;
use App\Models\Creator;
use App\Models\Donation;
use App\Services\Wallet\WalletService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Schema;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('donations:retry', function (): void {
    Donation::where('status', 'pending')
        ->whereNotNull('midtrans_transaction_id')
        ->whereBetween('created_at', [now()->subDay(), now()->subMinutes(2)])
        ->each(fn (Donation $d) => ProcessPaidDonation::dispatch($d->order_id));
})->purpose('Retry processing pending donations that have a Midtrans transaction ID');

Artisan::command('donations:reconcile', function (WalletService $wallet): void {
    $this->info('Checking pending donations and wallet ledger consistency...');

    $pending = Donation::where('status', 'pending')
        ->whereNotNull('midtrans_transaction_id')
        ->where('created_at', '>=', now()->subDays(3))
        ->count();
    $this->line("Pending donations (last 3 days): {$pending}");

    Donation::where('status', 'pending')
        ->whereNotNull('midtrans_transaction_id')
        ->where('created_at', '>=', now()->subDays(3))
        ->each(fn (Donation $d) => ProcessPaidDonation::dispatch($d->order_id));

    $inconsistent = 0;
    Creator::chunk(100, function ($creators) use ($wallet, &$inconsistent): void {
        foreach ($creators as $creator) {
            $check = $wallet->verifyConsistency($creator);
            if (! $check['consistent']) {
                $inconsistent++;
                $this->error("LEDGER MISMATCH creator #{$creator->id} ({$creator->username}): computed={$check['computed_balance']} ledger={$check['ledger_balance']}");
            }

            $liab = $wallet->verifyLiabilityConsistency($creator);
            if (! $liab['consistent']) {
                $inconsistent++;
                $this->error("LIABILITY MISMATCH creator #{$creator->id} ({$creator->username}): computed={$liab['computed_liability']} ledger={$liab['ledger_liability']}");
            }
        }
    });

    if ($inconsistent === 0) {
        $this->info('All creator wallet and liability ledgers are consistent.');
    }
})->purpose('Reconcile recent donations with Midtrans and verify wallet ledger integrity');

Artisan::command('donations:queue-health', function (): void {
    $failed = Schema::hasTable('failed_jobs') ? DB::table('failed_jobs')->count() : 0;
    $queued = Schema::hasTable('jobs') ? DB::table('jobs')->count() : 0;
    $stuck = Schema::hasTable('donations')
        ? Donation::where('status', 'pending')->where('created_at', '<', now()->subHours(2))->count()
        : 0;

    $this->info("Queue jobs (db table): {$queued}");
    $this->info("Failed jobs: {$failed}");
    $this->info("Stuck pending donations (>2h): {$stuck}");

    if ($failed > 0) {
        $this->warn('Review failed jobs with: php artisan queue:failed');
    }
})->purpose('Display queue and stuck-donation monitoring metrics');

Schedule::command('donations:retry')->everyFiveMinutes();
Schedule::command('donations:reconcile')->hourly();
