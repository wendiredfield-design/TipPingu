<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\LedgerDirection;
use App\Events\CreatorDonationUpdated;
use App\Events\DonationAlertDispatched;
use App\Jobs\ProcessPaidDonation;
use App\Models\Creator;
use App\Models\Donation;
use App\Models\PayoutRequest;
use App\Models\User;
use App\Models\WalletAdjustment;
use App\Services\Payment\PaymentGateway;
use App\Services\Wallet\WalletService;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Mockery;
use Tests\TestCase;

class WalletLedgerTest extends TestCase
{
    use RefreshDatabase;

    private Creator $creator;

    private Donation $donation;

    protected function setUp(): void
    {
        parent::setUp();
        $user = User::factory()->create();
        $this->creator = Creator::create([
            'user_id' => $user->id,
            'username' => 'ledger_creator',
            'display_name' => 'Ledger Creator',
        ]);
        $this->donation = Donation::forceCreate([
            'creator_id' => $this->creator->id,
            'order_id' => '01J00000000000000000000200',
            'midtrans_transaction_id' => 'tx-200',
            'donor_name' => 'Dina',
            'requested_amount' => 100000,
            'gross_amount' => 100000,
            'status' => 'pending',
        ]);
    }

    public function test_job_is_unique_and_credits_ledger_only_once_on_settlement(): void
    {
        Event::fake([DonationAlertDispatched::class, CreatorDonationUpdated::class]);

        $job = new ProcessPaidDonation($this->donation->order_id);
        $this->assertInstanceOf(ShouldBeUnique::class, $job);
        $this->assertSame($this->donation->order_id, $job->uniqueId());

        $gateway = Mockery::mock(PaymentGateway::class);
        $gateway->shouldReceive('status')->twice()->andReturn([
            'order_id' => $this->donation->order_id,
            'transaction_id' => 'tx-200',
            'transaction_status' => 'settlement',
            'fraud_status' => 'accept',
            'payment_type' => 'qris',
            'currency' => 'IDR',
            'gross_amount' => '100000.00',
        ]);

        $wallet = app(WalletService::class);
        $job->handle($gateway, $wallet);
        // Run again to verify strict idempotency
        $job->handle($gateway, $wallet);

        $this->donation->refresh();
        $this->assertSame('paid', $this->donation->status->value);
        $this->assertSame('99300.00', $wallet->getBalance($this->creator));
        $this->assertDatabaseCount('wallet_ledgers', 1);
        $this->assertDatabaseCount('overlay_queues', 1);
        $this->assertTrue($wallet->verifyConsistency($this->creator)['consistent']);

        Event::assertDispatchedTimes(DonationAlertDispatched::class, 1);
        Event::assertDispatchedTimes(CreatorDonationUpdated::class, 1);
    }

    public function test_mismatched_amount_currency_txid_or_fraud_challenge_never_credits(): void
    {
        $wallet = app(WalletService::class);
        $cases = [
            ['gross_amount' => '99999.00'],
            ['currency' => 'USD'],
            ['transaction_id' => 'tx-spoofed'],
            ['order_id' => 'DIFFERENT-ORDER'],
            ['payment_type' => 'unknown_method'],
            ['transaction_status' => 'capture', 'fraud_status' => 'challenge'],
        ];

        foreach ($cases as $override) {
            $gateway = Mockery::mock(PaymentGateway::class);
            $gateway->shouldReceive('status')->once()->andReturn(array_merge([
                'order_id' => $this->donation->order_id,
                'transaction_id' => 'tx-200',
                'transaction_status' => 'settlement',
                'fraud_status' => 'accept',
                'payment_type' => 'qris',
                'currency' => 'IDR',
                'gross_amount' => '100000.00',
            ], $override));

            (new ProcessPaidDonation($this->donation->order_id))->handle($gateway, $wallet);
        }

        $this->assertDatabaseCount('wallet_ledgers', 0);
        $this->assertSame('pending', $this->donation->fresh()->status->value);
        $this->assertSame('0.00', $wallet->getBalance($this->creator));
    }

    public function test_midtrans_failure_status_marks_pending_donation_as_failed(): void
    {
        Event::fake([CreatorDonationUpdated::class]);
        $gateway = Mockery::mock(PaymentGateway::class);
        $gateway->shouldReceive('status')->once()->andReturn([
            'order_id' => $this->donation->order_id,
            'transaction_id' => 'tx-200',
            'transaction_status' => 'failure',
            'payment_type' => 'qris',
            'currency' => 'IDR',
            'gross_amount' => '100000.00',
        ]);

        (new ProcessPaidDonation($this->donation->order_id))->handle($gateway, app(WalletService::class));

        $this->assertSame('failed', $this->donation->fresh()->status->value);
        $this->assertDatabaseCount('wallet_ledgers', 0);
    }

    public function test_dana_and_ovo_statuses_use_the_existing_settlement_expiry_and_deny_flow(): void
    {
        Event::fake([DonationAlertDispatched::class, CreatorDonationUpdated::class]);
        config([
            'donation.allowed_payment_types' => array_merge(
                config('donation.allowed_payment_types', []),
                ['dana', 'ovo'],
            ),
        ]);
        $wallet = app(WalletService::class);
        $cases = [
            ['dana', 'settlement', 'paid'],
            ['ovo', 'expire', 'expired'],
            ['dana', 'deny', 'failed'],
        ];

        foreach ($cases as $index => [$method, $remoteStatus, $expectedStatus]) {
            $orderId = '01J000000000000000000003'.str_pad((string) ($index + 1), 3, '0', STR_PAD_LEFT);
            $donation = Donation::forceCreate([
                'creator_id' => $this->creator->id,
                'order_id' => $orderId,
                'donor_name' => 'E-Wallet Tester',
                'requested_amount' => 100000,
                'gross_amount' => 100000,
                'payment_type' => $method,
                'status' => 'pending',
            ]);

            $gateway = Mockery::mock(PaymentGateway::class);
            $gateway->shouldReceive('status')->once()->andReturn([
                'order_id' => $orderId,
                'transaction_id' => 'tx-'.$method.'-'.$index,
                'transaction_status' => $remoteStatus,
                'fraud_status' => 'accept',
                'payment_type' => $method,
                'currency' => 'IDR',
                'gross_amount' => '100000.00',
            ]);

            (new ProcessPaidDonation($orderId))->handle($gateway, $wallet);

            $this->assertSame($expectedStatus, $donation->fresh()->status->value);
        }

        $this->assertDatabaseCount('wallet_ledgers', 1);
        $this->assertSame('99300.00', $wallet->getBalance($this->creator));
    }

    public function test_refund_reverses_ledger_once_and_keeps_append_only_integrity(): void
    {
        Event::fake([DonationAlertDispatched::class, CreatorDonationUpdated::class]);
        $wallet = app(WalletService::class);

        $payGateway = Mockery::mock(PaymentGateway::class);
        $payGateway->shouldReceive('status')->once()->andReturn([
            'order_id' => $this->donation->order_id,
            'transaction_id' => 'tx-200',
            'transaction_status' => 'settlement',
            'fraud_status' => 'accept',
            'payment_type' => 'qris',
            'currency' => 'IDR',
            'gross_amount' => '100000.00',
        ]);
        (new ProcessPaidDonation($this->donation->order_id))->handle($payGateway, $wallet);

        $refundGateway = Mockery::mock(PaymentGateway::class);
        $refundGateway->shouldReceive('status')->twice()->andReturn([
            'order_id' => $this->donation->order_id,
            'transaction_id' => 'tx-200',
            'transaction_status' => 'refund',
            'payment_type' => 'qris',
            'currency' => 'IDR',
            'gross_amount' => '100000.00',
        ]);

        // Run refund twice — must only reverse once!
        (new ProcessPaidDonation($this->donation->order_id))->handle($refundGateway, $wallet);
        (new ProcessPaidDonation($this->donation->order_id))->handle($refundGateway, $wallet);

        $this->assertSame('refunded', $this->donation->fresh()->status->value);
        $this->assertSame('0.00', $wallet->getBalance($this->creator));
        $this->assertDatabaseCount('wallet_ledgers', 2);
        $this->assertTrue($wallet->verifyConsistency($this->creator)['consistent']);
    }

    public function test_wallet_ledger_model_is_strictly_append_only(): void
    {
        $wallet = app(WalletService::class);
        $entry = $wallet->creditDonation($this->donation, '10000.00');

        try {
            $entry->update(['amount' => 999999]);
            $this->fail('Expected LogicException when updating ledger entry.');
        } catch (\LogicException) {
            $this->assertTrue(true);
        }

        try {
            $entry->delete();
            $this->fail('Expected LogicException when deleting ledger entry.');
        } catch (\LogicException) {
            $this->assertTrue(true);
        }

        $this->assertDatabaseHas('wallet_ledgers', ['id' => $entry->id, 'amount' => 10000]);
    }

    public function test_wallet_rejects_zero_or_negative_amounts(): void
    {
        $wallet = app(WalletService::class);

        $this->expectException(\InvalidArgumentException::class);
        $wallet->creditDonation($this->donation, '-500.00');
    }

    public function test_multiple_wallet_adjustments_use_unique_reference_ids_and_prevent_negative_balance(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();
        $wallet = app(WalletService::class);

        $adj1 = $wallet->recordAdjustment(
            $this->creator,
            LedgerDirection::Credit,
            '50000.00',
            'adj:credit:001',
            'Bonus event pertama',
            $admin,
        );
        $adj2 = $wallet->recordAdjustment(
            $this->creator,
            LedgerDirection::Credit,
            '25000.00',
            'adj:credit:002',
            'Bonus event kedua',
            $admin,
        );
        $adj3 = $wallet->recordAdjustment(
            $this->creator,
            LedgerDirection::Debit,
            '15000.00',
            'adj:debit:001',
            'Koreksi selisih pertama',
            $admin,
        );
        $adj4 = $wallet->recordAdjustment(
            $this->creator,
            LedgerDirection::Debit,
            '10000.00',
            'adj:debit:002',
            'Koreksi selisih kedua',
            $admin,
        );

        // Idempotent replay returns exact same ledger row
        $dup = $wallet->recordAdjustment(
            $this->creator,
            LedgerDirection::Credit,
            '50000.00',
            'adj:credit:001',
            'Bonus event pertama',
            $admin,
        );

        $this->assertSame($adj1->id, $dup->id);
        $this->assertNotSame($adj1->reference_id, $adj2->reference_id);
        $this->assertNotSame($adj3->reference_id, $adj4->reference_id);
        $this->assertDatabaseCount('wallet_adjustments', 4);
        $this->assertDatabaseCount('wallet_ledgers', 4);
        $this->assertSame('50000.00', $wallet->getBalance($this->creator));
        $this->assertTrue($wallet->verifyConsistency($this->creator)['consistent']);

        // Mismatched payload with same reference_key rejected
        try {
            $wallet->recordAdjustment(
                $this->creator,
                LedgerDirection::Credit,
                '99999.00',
                'adj:credit:001',
                'Payload beda',
                $admin,
            );
            $this->fail('Expected DomainException on mismatched reference_key.');
        } catch (\DomainException) {
            $this->assertTrue(true);
        }

        // Debit exceeding balance rejected
        try {
            $wallet->recordAdjustment(
                $this->creator,
                LedgerDirection::Debit,
                '60000.00',
                'adj:debit:over',
                'Melebihi saldo',
                $admin,
            );
            $this->fail('Expected DomainException on negative balance.');
        } catch (\DomainException) {
            $this->assertTrue(true);
        }

        // WalletAdjustment model is append-only
        $record = WalletAdjustment::firstOrFail();
        $this->assertSame($admin->id, $record->created_by);
        try {
            $record->update(['amount' => 1]);
            $this->fail('Expected LogicException when updating WalletAdjustment.');
        } catch (\LogicException) {
            $this->assertTrue(true);
        }
        try {
            $record->delete();
            $this->fail('Expected LogicException when deleting WalletAdjustment.');
        } catch (\LogicException) {
            $this->assertTrue(true);
        }
    }

    public function test_wallet_service_methods_work_safely_outside_and_inside_transactions(): void
    {
        $baseLevel = DB::transactionLevel();
        $wallet = app(WalletService::class);

        // Called directly without opening an extra transaction around WalletService
        $wallet->creditDonation($this->donation, '100000.00');
        $this->assertSame('100000.00', $wallet->getBalance($this->creator));

        $payout = PayoutRequest::forceCreate([
            'creator_id' => $this->creator->id,
            'amount' => 40000,
            'admin_fee' => 2500,
            'bank_code' => 'bca',
            'account_number' => '1234567890',
            'account_holder' => 'Tester',
            'status' => 'requested',
        ]);

        $wallet->debitPayout($payout, '42500.00');
        $this->assertSame('57500.00', $wallet->getBalance($this->creator));

        $wallet->refundPayout($payout, '42500.00', 'Testing direct refund');
        $this->assertSame('100000.00', $wallet->getBalance($this->creator));

        $wallet->reverseDonation($this->donation, '25000.00', 'reversal direct check', 'reversal');
        $this->assertSame('75000.00', $wallet->getBalance($this->creator));

        // Called INSIDE an explicit transaction — must not create extra nested level
        $secondDonation = Donation::forceCreate([
            'creator_id' => $this->creator->id,
            'order_id' => '01J00000000000000000000201',
            'donor_name' => 'Nested Check',
            'requested_amount' => 20000,
            'gross_amount' => 20000,
            'status' => 'paid',
            'paid_at' => now(),
        ]);
        $levelInside = null;
        DB::transaction(function () use ($wallet, $secondDonation, &$levelInside): void {
            $levelInside = DB::transactionLevel();
            $wallet->creditDonation($secondDonation, '19860.00');
            $this->assertSame($levelInside, DB::transactionLevel());
        });
        $this->assertSame($baseLevel + 1, $levelInside);
        $this->assertSame('94860.00', $wallet->getBalance($this->creator));
        $this->assertTrue($wallet->verifyConsistency($this->creator)['consistent']);
    }

    public function test_wallet_service_opens_transaction_when_level_is_zero(): void
    {
        $wallet = app(WalletService::class);
        $method = new \ReflectionMethod($wallet, 'inTransaction');

        $invokedInTx = false;
        DB::shouldReceive('transactionLevel')->once()->andReturn(0);
        DB::shouldReceive('transaction')->once()->andReturnUsing(function (callable $cb, int $attempts) use (&$invokedInTx) {
            $invokedInTx = true;
            $this->assertSame(3, $attempts);

            return $cb();
        });

        $result = $method->invoke($wallet, fn () => 'ok');
        $this->assertTrue($invokedInTx);
        $this->assertSame('ok', $result);
    }

    public function test_database_triggers_block_query_builder_updates_and_deletes_on_ledger_and_adjustments(): void
    {
        $wallet = app(WalletService::class);
        $ledger = $wallet->recordAdjustment(
            $this->creator,
            LedgerDirection::Credit,
            '30000.00',
            'trigger:test:001',
            'Uji trigger append-only',
        );

        foreach ([['wallet_ledgers', $ledger->id, ['amount' => 1]], ['wallet_adjustments', $ledger->reference_id, ['amount' => 1]]] as [$table, $id, $update]) {
            try {
                DB::table($table)->where('id', $id)->update($update);
                $this->fail("Expected QueryException when updating {$table} via Query Builder.");
            } catch (QueryException $e) {
                $this->assertStringContainsString('append-only', $e->getMessage());
            }

            try {
                DB::table($table)->where('id', $id)->delete();
                $this->fail("Expected QueryException when deleting {$table} via Query Builder.");
            } catch (QueryException $e) {
                $this->assertStringContainsString('append-only', $e->getMessage());
            }
        }
    }

    public function test_settlement_uses_mdr_rate_snapshot_not_latest_config(): void
    {
        Event::fake([DonationAlertDispatched::class, CreatorDonationUpdated::class]);

        $this->donation->forceFill(['mdr_rate' => '0.007000'])->save();
        // Change runtime MDR config BEFORE settlement
        config(['donation.mdr_rate' => '0.025']);

        $gateway = Mockery::mock(PaymentGateway::class);
        $gateway->shouldReceive('status')->once()->andReturn([
            'order_id' => $this->donation->order_id,
            'transaction_id' => 'tx-200',
            'transaction_status' => 'settlement',
            'fraud_status' => 'accept',
            'payment_type' => 'qris',
            'currency' => 'IDR',
            'gross_amount' => '100000.00',
        ]);

        $wallet = app(WalletService::class);
        (new ProcessPaidDonation($this->donation->order_id))->handle($gateway, $wallet);

        // Must use 0.7% snapshot (fee 700, net 99300), NOT 2.5% (fee 2500, net 97500)
        $this->donation->refresh();
        $this->assertSame('700.00', (string) $this->donation->fee_amount);
        $this->assertSame('99300.00', (string) $this->donation->net_amount);
        $this->assertSame('99300.00', $wallet->getBalance($this->creator));
    }

    public function test_cumulative_partial_refund_partial_chargeback_and_duplicate_webhooks(): void
    {
        Event::fake([DonationAlertDispatched::class, CreatorDonationUpdated::class]);
        $wallet = app(WalletService::class);

        $this->donation->forceFill(['mdr_rate' => '0.007000'])->save();

        $settle = Mockery::mock(PaymentGateway::class);
        $settle->shouldReceive('status')->once()->andReturn([
            'order_id' => $this->donation->order_id,
            'transaction_id' => 'tx-200',
            'transaction_status' => 'settlement',
            'fraud_status' => 'accept',
            'payment_type' => 'qris',
            'currency' => 'IDR',
            'gross_amount' => '100000.00',
        ]);
        (new ProcessPaidDonation($this->donation->order_id))->handle($settle, $wallet);
        $this->assertSame('99300.00', $wallet->getBalance($this->creator));

        // 1) Partial refund cumulative gross 20,000 => net delta 19,860.00
        $pr1 = Mockery::mock(PaymentGateway::class);
        $pr1->shouldReceive('status')->twice()->andReturn([
            'order_id' => $this->donation->order_id,
            'transaction_id' => 'tx-200',
            'transaction_status' => 'partial_refund',
            'payment_type' => 'qris',
            'currency' => 'IDR',
            'gross_amount' => '100000.00',
            'refund_amount' => '20000.00',
        ]);
        // Run twice to confirm duplicate webhook does NOT double-reverse
        (new ProcessPaidDonation($this->donation->order_id))->handle($pr1, $wallet);
        (new ProcessPaidDonation($this->donation->order_id))->handle($pr1, $wallet);

        $this->assertSame('paid', $this->donation->fresh()->status->value);
        $this->assertSame('19860.00', (string) $this->donation->fresh()->refund_amount);
        $this->assertSame('79440.00', $wallet->getBalance($this->creator));
        $this->assertDatabaseCount('donation_refunds', 1);

        // 2) Partial chargeback cumulative gross 50,000 => net delta 29,790.00 (cumulative 49,650.00)
        $pc = Mockery::mock(PaymentGateway::class);
        $pc->shouldReceive('status')->once()->andReturn([
            'order_id' => $this->donation->order_id,
            'transaction_id' => 'tx-200',
            'transaction_status' => 'partial_chargeback',
            'payment_type' => 'qris',
            'currency' => 'IDR',
            'gross_amount' => '100000.00',
            'refund_amount' => '50000.00',
        ]);
        (new ProcessPaidDonation($this->donation->order_id))->handle($pc, $wallet);

        $this->assertSame('paid', $this->donation->fresh()->status->value);
        $this->assertSame('49650.00', (string) $this->donation->fresh()->refund_amount);
        $this->assertSame('49650.00', $wallet->getBalance($this->creator));
        $this->assertDatabaseCount('donation_refunds', 2);

        // 3) Full refund => remaining net delta 49,650.00 (cumulative 99,300.00, status refunded)
        $full = Mockery::mock(PaymentGateway::class);
        $full->shouldReceive('status')->twice()->andReturn([
            'order_id' => $this->donation->order_id,
            'transaction_id' => 'tx-200',
            'transaction_status' => 'refund',
            'payment_type' => 'qris',
            'currency' => 'IDR',
            'gross_amount' => '100000.00',
        ]);
        (new ProcessPaidDonation($this->donation->order_id))->handle($full, $wallet);
        (new ProcessPaidDonation($this->donation->order_id))->handle($full, $wallet);

        $this->assertSame('refunded', $this->donation->fresh()->status->value);
        $this->assertSame('99300.00', (string) $this->donation->fresh()->refund_amount);
        $this->assertSame('0.00', $wallet->getBalance($this->creator));
        $this->assertDatabaseCount('donation_refunds', 3);
        $this->assertTrue($wallet->verifyConsistency($this->creator)['consistent']);
    }
}
