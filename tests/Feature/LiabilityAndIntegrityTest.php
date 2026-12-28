<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\LedgerDirection;
use App\Events\CreatorDonationUpdated;
use App\Events\DonationAlertDispatched;
use App\Jobs\ProcessPaidDonation;
use App\Models\Creator;
use App\Models\Donation;
use App\Models\DonationRefund;
use App\Models\LiabilityLedger;
use App\Models\PayoutRequest;
use App\Models\User;
use App\Services\Payment\PaymentGateway;
use App\Services\Payout\PayoutService;
use App\Services\Wallet\WalletService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Mockery;
use Tests\TestCase;

class LiabilityAndIntegrityTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Creator $creator;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Event::fake([DonationAlertDispatched::class, CreatorDonationUpdated::class]);

        $this->user = User::factory()->create();
        $this->creator = Creator::create([
            'user_id' => $this->user->id,
            'username' => 'liab_creator',
            'display_name' => 'Liability Creator',
        ]);

        $this->admin = User::factory()->create();
        $this->admin->forceFill(['is_admin' => true])->save();
    }

    private function makeDonation(int $gross, string $txId, string $mdrRate = '0.000000'): Donation
    {
        return Donation::forceCreate([
            'creator_id' => $this->creator->id,
            'order_id' => (string) Str::ulid(),
            'midtrans_transaction_id' => $txId,
            'donor_name' => 'Donatur',
            'requested_amount' => $gross,
            'gross_amount' => $gross,
            'mdr_rate' => $mdrRate,
            'status' => 'pending',
        ]);
    }

    private function settleDonation(Donation $donation): void
    {
        $gateway = Mockery::mock(PaymentGateway::class);
        $gateway->shouldReceive('status')->once()->andReturn([
            'order_id' => $donation->order_id,
            'transaction_id' => $donation->midtrans_transaction_id,
            'transaction_status' => 'settlement',
            'fraud_status' => 'accept',
            'payment_type' => 'qris',
            'currency' => 'IDR',
            'gross_amount' => number_format((float) $donation->gross_amount, 2, '.', ''),
        ]);

        (new ProcessPaidDonation($donation->order_id))->handle($gateway, app(WalletService::class));
    }

    private function runReversal(Donation $donation, string $status, ?string $refundAmount = null): void
    {
        $payload = [
            'order_id' => $donation->order_id,
            'transaction_id' => $donation->midtrans_transaction_id,
            'transaction_status' => $status,
            'payment_type' => 'qris',
            'currency' => 'IDR',
            'gross_amount' => number_format((float) $donation->gross_amount, 2, '.', ''),
        ];
        if ($refundAmount !== null) {
            $payload['refund_amount'] = $refundAmount;
        }

        $gateway = Mockery::mock(PaymentGateway::class);
        $gateway->shouldReceive('status')->once()->andReturn($payload);

        (new ProcessPaidDonation($donation->order_id))->handle($gateway, app(WalletService::class));
    }

    // 1. Creator wallet kosong lalu menerima refund
    public function test_refund_on_empty_wallet_records_full_liability_without_negative_balance(): void
    {
        $wallet = app(WalletService::class);
        $donation = $this->makeDonation(100000, 'tx-empty-ref');
        $donation->forceFill([
            'status' => 'paid',
            'fee_amount' => 0,
            'net_amount' => 100000,
            'paid_at' => now(),
        ])->save();

        $this->runReversal($donation, 'refund');

        $this->assertSame('0.00', $wallet->getBalance($this->creator));
        $this->assertSame('100000.00', $wallet->getLiabilityBalance($this->creator));
        $this->assertSame('refunded', $donation->fresh()->status->value);
        $this->assertDatabaseHas('donation_refunds', [
            'donation_id' => $donation->id,
            'amount' => 100000,
            'cumulative_amount' => 100000,
            'wallet_ledger_id' => null,
        ]);
        $this->assertTrue($wallet->verifyConsistency($this->creator)['consistent']);
        $this->assertTrue($wallet->verifyLiabilityConsistency($this->creator)['consistent']);
    }

    // 2 & 3. Refund pertama dan refund kedua setelah payout
    public function test_first_and_second_partial_refunds_after_full_payout_accumulate_liability(): void
    {
        $wallet = app(WalletService::class);
        $payouts = app(PayoutService::class);

        $donation = $this->makeDonation(100000, 'tx-post-payout');
        $this->settleDonation($donation);
        $this->assertSame('100000.00', $wallet->getBalance($this->creator));

        // Payout 97,500 + 2,500 admin fee = 100,000 drained
        $payouts->request($this->creator, [
            'bank_code' => 'bca',
            'account_number' => '1234567890',
            'account_holder' => 'Creator',
            'amount' => 97500,
        ]);
        $this->assertSame('0.00', $wallet->getBalance($this->creator));

        // Refund #1: 60,000 -> wallet stays 0, liability becomes 60,000
        $this->runReversal($donation->fresh(), 'partial_refund', '60000.00');
        $this->assertSame('0.00', $wallet->getBalance($this->creator));
        $this->assertSame('60000.00', $wallet->getLiabilityBalance($this->creator));
        $this->assertSame('paid', $donation->fresh()->status->value);

        // Refund #2: cumulative 100,000 (delta 40,000) -> wallet stays 0, liability becomes 100,000
        $this->runReversal($donation->fresh(), 'partial_refund', '100000.00');
        $this->assertSame('0.00', $wallet->getBalance($this->creator));
        $this->assertSame('100000.00', $wallet->getLiabilityBalance($this->creator));
        $this->assertSame('refunded', $donation->fresh()->status->value);
        $this->assertDatabaseCount('donation_refunds', 2);
        $this->assertDatabaseCount('liability_ledgers', 2);
        $this->assertTrue($wallet->verifyLiabilityConsistency($this->creator)['consistent']);
    }

    // 4. Beberapa partial refund berturut-turut saat sebagian saldo masih tersedia
    public function test_sequential_partial_refunds_drain_wallet_first_then_liability(): void
    {
        $wallet = app(WalletService::class);
        $donation = $this->makeDonation(100000, 'tx-seq-pr');
        $this->settleDonation($donation);

        // Spend 50,000 + 2,500 fee = 52,500 (wallet remaining: 47,500)
        app(PayoutService::class)->request($this->creator, [
            'bank_code' => 'bca',
            'account_number' => '1234567890',
            'account_holder' => 'Creator',
            'amount' => 50000,
        ]);
        $this->assertSame('47500.00', $wallet->getBalance($this->creator));

        // Partial refund #1: 30,000 -> entirely from wallet (wallet: 17,500, liability: 0)
        $this->runReversal($donation->fresh(), 'partial_refund', '30000.00');
        $this->assertSame('17500.00', $wallet->getBalance($this->creator));
        $this->assertSame('0.00', $wallet->getLiabilityBalance($this->creator));

        // Partial refund #2: cumulative 70,000 (delta 40,000) -> 17,500 wallet + 22,500 liability
        $this->runReversal($donation->fresh(), 'partial_refund', '70000.00');
        $this->assertSame('0.00', $wallet->getBalance($this->creator));
        $this->assertSame('22500.00', $wallet->getLiabilityBalance($this->creator));

        // Partial refund #3: cumulative 100,000 (delta 30,000) -> 0 wallet + 30,000 liability (total 52,500)
        $this->runReversal($donation->fresh(), 'partial_refund', '100000.00');
        $this->assertSame('0.00', $wallet->getBalance($this->creator));
        $this->assertSame('52500.00', $wallet->getLiabilityBalance($this->creator));
        $this->assertSame('refunded', $donation->fresh()->status->value);
        $this->assertTrue($wallet->verifyConsistency($this->creator)['consistent']);
        $this->assertTrue($wallet->verifyLiabilityConsistency($this->creator)['consistent']);
    }

    // 5. Chargeback ketika wallet tidak memiliki saldo
    public function test_chargeback_on_zero_wallet_records_chargeback_liability(): void
    {
        $wallet = app(WalletService::class);
        $donation = $this->makeDonation(80000, 'tx-cb-zero');
        $donation->forceFill([
            'status' => 'paid',
            'fee_amount' => 0,
            'net_amount' => 80000,
            'paid_at' => now(),
        ])->save();

        $this->runReversal($donation, 'chargeback');

        $this->assertSame('0.00', $wallet->getBalance($this->creator));
        $this->assertSame('80000.00', $wallet->getLiabilityBalance($this->creator));
        $this->assertDatabaseHas('liability_ledgers', [
            'creator_id' => $this->creator->id,
            'donation_id' => $donation->id,
            'reference_type' => 'chargeback',
            'direction' => 'increase',
            'amount' => 80000,
        ]);
    }

    // 6, 7, 8. Auto-offset: sebagian, seluruhnya, dan melebihi liability
    public function test_new_income_auto_offsets_liability_partially_fully_and_with_surplus(): void
    {
        $wallet = app(WalletService::class);

        // Create initial liability of 150,000 via empty-wallet chargeback
        $badDonation = $this->makeDonation(150000, 'tx-liab-seed');
        $badDonation->forceFill([
            'status' => 'paid',
            'fee_amount' => 0,
            'net_amount' => 150000,
            'paid_at' => now(),
        ])->save();
        $this->runReversal($badDonation, 'chargeback');
        $this->assertSame('150000.00', $wallet->getLiabilityBalance($this->creator));

        // 6) Partial offset: income 100,000 -> liability 50,000, wallet 0
        $d1 = $this->makeDonation(100000, 'tx-offset-1');
        $this->settleDonation($d1);
        $this->assertSame('50000.00', $wallet->getLiabilityBalance($this->creator));
        $this->assertSame('0.00', $wallet->getBalance($this->creator));
        $this->assertDatabaseCount('wallet_ledgers', 0);

        // 7) Exact offset: income 50,000 -> liability 0, wallet 0
        $d2 = $this->makeDonation(50000, 'tx-offset-2');
        $this->settleDonation($d2);
        $this->assertSame('0.00', $wallet->getLiabilityBalance($this->creator));
        $this->assertSame('0.00', $wallet->getBalance($this->creator));
        $this->assertDatabaseCount('wallet_ledgers', 0);

        // Recreate liability 150,000 then test surplus income 200,000 -> liability 0, wallet 50,000
        $bad2 = $this->makeDonation(150000, 'tx-liab-seed-2');
        $bad2->forceFill([
            'status' => 'paid',
            'fee_amount' => 0,
            'net_amount' => 150000,
            'paid_at' => now(),
        ])->save();
        $this->runReversal($bad2, 'refund');
        $this->assertSame('150000.00', $wallet->getLiabilityBalance($this->creator));

        // 8) Surplus: income 200,000 -> offset 150,000, wallet credit 50,000
        $d3 = $this->makeDonation(200000, 'tx-offset-3');
        $this->settleDonation($d3);
        $this->assertSame('0.00', $wallet->getLiabilityBalance($this->creator));
        $this->assertSame('50000.00', $wallet->getBalance($this->creator));
        $this->assertTrue($wallet->verifyConsistency($this->creator)['consistent']);
        $this->assertTrue($wallet->verifyLiabilityConsistency($this->creator)['consistent']);
    }

    // 9 & 10. Duplicate/retry reversal & settlement calls do not double liability or refund
    public function test_retry_and_duplicate_reversals_do_not_double_liability_or_refund(): void
    {
        $wallet = app(WalletService::class);
        $donation = $this->makeDonation(100000, 'tx-dup-liab');
        $donation->forceFill([
            'status' => 'paid',
            'fee_amount' => 0,
            'net_amount' => 100000,
            'paid_at' => now(),
        ])->save();

        // Call reverseDonationWithLiability twice with exact same external_key
        $r1 = $wallet->reverseDonationWithLiability($donation, '100000.00', '100000.00', 'chargeback', "donation:{$donation->id}:chargeback:cum:100000.00");
        $r2 = $wallet->reverseDonationWithLiability($donation, '100000.00', '100000.00', 'chargeback', "donation:{$donation->id}:chargeback:cum:100000.00");

        $this->assertNotNull($r1);
        $this->assertNull($r2);
        $this->assertSame('100000.00', $wallet->getLiabilityBalance($this->creator));
        $this->assertDatabaseCount('donation_refunds', 1);
        $this->assertDatabaseCount('liability_ledgers', 1);

        // Retry auto-offset creditDonation twice with same donation
        $dNew = $this->makeDonation(60000, 'tx-dup-offset');
        $this->assertNull($wallet->creditDonation($dNew, '60000.00'));
        $this->assertNull($wallet->creditDonation($dNew, '60000.00'));
        $this->assertSame('40000.00', $wallet->getLiabilityBalance($this->creator));
        $this->assertSame('0.00', $wallet->getBalance($this->creator));
        $this->assertDatabaseCount('liability_ledgers', 2);
    }

    // 11 & 12. Payout cannot use liability funds, and payout rejection never reduces liability
    public function test_payout_cannot_draw_liability_and_rejection_preserves_liability(): void
    {
        $wallet = app(WalletService::class);
        $payouts = app(PayoutService::class);

        // Give creator 60,000 in wallet FIRST
        $d1 = $this->makeDonation(60000, 'tx-pay-ok');
        $this->settleDonation($d1);

        // Request payout of 50,000 (+2,500 fee = 52,500 reserved; wallet left 7,500)
        $payout = $payouts->request($this->creator, [
            'bank_code' => 'bca',
            'account_number' => '1234567890',
            'account_holder' => 'Creator',
            'amount' => 50000,
        ]);
        $this->assertSame('7500.00', $wallet->getBalance($this->creator));

        // Chargeback arrives on a 100,000 empty-wallet donation -> drains 7,500, liability 92,500
        $d2 = $this->makeDonation(100000, 'tx-pay-cb');
        $d2->forceFill([
            'status' => 'paid',
            'fee_amount' => 0,
            'net_amount' => 100000,
            'paid_at' => now(),
        ])->save();
        $this->runReversal($d2, 'chargeback');
        $this->assertSame('0.00', $wallet->getBalance($this->creator));
        $this->assertSame('92500.00', $wallet->getLiabilityBalance($this->creator));

        // 11) Cannot request another payout while wallet is 0 even though liability exists
        try {
            $payouts->request($this->creator, [
                'bank_code' => 'bca',
                'account_number' => '1234567890',
                'account_holder' => 'Creator',
                'amount' => 50000,
            ]);
            $this->fail('Expected DomainException when wallet is empty.');
        } catch (\DomainException) {
            $this->assertTrue(true);
        }

        // 12) Rejecting the earlier payout refunds wallet (52,500) and MUST NOT reduce liability (still 92,500)
        $payouts->reject($payout, $this->admin, 'Rekening tidak aktif');
        $this->assertSame('52500.00', $wallet->getBalance($this->creator));
        $this->assertSame('92500.00', $wallet->getLiabilityBalance($this->creator));
    }

    // 13 & 14. DB triggers reject UPDATE/DELETE on donation_refunds and liability_ledgers
    public function test_database_triggers_block_update_and_delete_on_refunds_and_liability(): void
    {
        $donation = $this->makeDonation(50000, 'tx-trg-b55');
        $donation->forceFill([
            'status' => 'paid',
            'fee_amount' => 0,
            'net_amount' => 50000,
            'paid_at' => now(),
        ])->save();
        $this->runReversal($donation, 'refund');

        $refund = DonationRefund::firstOrFail();
        $liability = LiabilityLedger::firstOrFail();

        foreach ([['donation_refunds', $refund->id], ['liability_ledgers', $liability->id]] as [$table, $id]) {
            try {
                DB::table($table)->where('id', $id)->update(['amount' => 1]);
                $this->fail("Expected QueryException when updating {$table}.");
            } catch (QueryException $e) {
                $this->assertStringContainsString('append-only', $e->getMessage());
            }

            try {
                DB::table($table)->where('id', $id)->delete();
                $this->fail("Expected QueryException when deleting {$table}.");
            } catch (QueryException $e) {
                $this->assertStringContainsString('append-only', $e->getMessage());
            }
        }
    }

    // 15, 16, 17. Unique constraints: wallet_ledger_id, transfer_reference, midtrans_transaction_id
    public function test_unique_constraints_block_duplicates_on_refund_payout_and_donation(): void
    {
        $wallet = app(WalletService::class);
        $d1 = $this->makeDonation(50000, 'tx-uniq-001');
        $this->settleDonation($d1);

        // 17) Duplicate midtrans_transaction_id rejected
        try {
            $this->makeDonation(50000, 'tx-uniq-001');
            $this->fail('Expected QueryException for duplicate midtrans_transaction_id.');
        } catch (QueryException) {
            $this->assertTrue(true);
        }

        // 15) Duplicate wallet_ledger_id in donation_refunds rejected
        $ledgerId = DB::table('wallet_ledgers')->value('id');
        DonationRefund::create([
            'donation_id' => $d1->id,
            'creator_id' => $this->creator->id,
            'event_type' => 'partial_refund',
            'external_key' => 'ext:uniq:1',
            'amount' => 1000,
            'cumulative_amount' => 1000,
            'wallet_ledger_id' => $ledgerId,
        ]);
        try {
            DonationRefund::create([
                'donation_id' => $d1->id,
                'creator_id' => $this->creator->id,
                'event_type' => 'partial_refund',
                'external_key' => 'ext:uniq:2',
                'amount' => 1000,
                'cumulative_amount' => 2000,
                'wallet_ledger_id' => $ledgerId,
            ]);
            $this->fail('Expected QueryException for duplicate wallet_ledger_id.');
        } catch (QueryException) {
            $this->assertTrue(true);
        }

        // 16) Duplicate transfer_reference on payout_requests rejected
        PayoutRequest::forceCreate([
            'creator_id' => $this->creator->id,
            'amount' => 50000,
            'admin_fee' => 2500,
            'bank_code' => 'bca',
            'account_number' => '1234567890',
            'account_holder' => 'A',
            'status' => 'paid',
            'transfer_reference' => 'TRX-UNIQUE-REF-1',
        ]);
        try {
            PayoutRequest::forceCreate([
                'creator_id' => $this->creator->id,
                'amount' => 50000,
                'admin_fee' => 2500,
                'bank_code' => 'bni',
                'account_number' => '9876543210',
                'account_holder' => 'B',
                'status' => 'paid',
                'transfer_reference' => 'TRX-UNIQUE-REF-1',
            ]);
            $this->fail('Expected QueryException for duplicate transfer_reference.');
        } catch (QueryException) {
            $this->assertTrue(true);
        }

        $this->assertTrue($wallet->verifyConsistency($this->creator)['consistent']);
    }

    // 19 & 20. Reconciliation & atomic rollback on failed transaction + audit log emission
    public function test_failed_transaction_rolls_back_atomically_and_reconciliation_matches(): void
    {
        $wallet = app(WalletService::class);
        $donation = $this->makeDonation(100000, 'tx-atomic-01');
        $donation->forceFill([
            'status' => 'paid',
            'fee_amount' => 0,
            'net_amount' => 100000,
            'paid_at' => now(),
        ])->save();

        try {
            DB::transaction(function () use ($wallet, $donation): void {
                $wallet->reverseDonationWithLiability($donation, '50000.00', '50000.00', 'partial_refund', "donation:{$donation->id}:partial_refund:cum:50000.00");
                throw new \RuntimeException('Simulated crash mid-transaction');
            });
            $this->fail('Expected RuntimeException.');
        } catch (\RuntimeException) {
            $this->assertTrue(true);
        }

        // Everything must be rolled back atomically
        $this->assertDatabaseCount('donation_refunds', 0);
        $this->assertDatabaseCount('liability_ledgers', 0);
        $this->assertSame('0.00', $wallet->getLiabilityBalance($this->creator));

        // Verify structured audit logs fire on expired donation & payout request (without full account number)
        Log::spy();
        $expDonation = $this->makeDonation(10000, 'tx-exp-log');
        $gw = Mockery::mock(PaymentGateway::class);
        $gw->shouldReceive('status')->once()->andReturn([
            'order_id' => $expDonation->order_id,
            'transaction_id' => 'tx-exp-log',
            'transaction_status' => 'expire',
            'payment_type' => 'qris',
            'currency' => 'IDR',
            'gross_amount' => '10000.00',
        ]);
        (new ProcessPaidDonation($expDonation->order_id))->handle($gw, $wallet);
        Log::shouldHaveReceived('info')->withArgs(fn ($event, $ctx) => $event === 'donation.expired' && ($ctx['order_id'] ?? null) === $expDonation->order_id)->once();

        $wallet->recordAdjustment($this->creator, LedgerDirection::Credit, '100000.00', 'audit:adj:1', 'Seed');
        app(PayoutService::class)->request($this->creator, [
            'bank_code' => 'bca',
            'account_number' => '123456789012',
            'account_holder' => 'Audit Creator',
            'amount' => 50000,
        ]);
        Log::shouldHaveReceived('info')->withArgs(fn ($event, $ctx) => $event === 'payout.requested' && ($ctx['account_last4'] ?? null) === '9012' && ! isset($ctx['account_number']))->once();
        Log::shouldHaveReceived('info')->withArgs(fn ($event, $ctx) => $event === 'wallet.adjustment' && ($ctx['reference_key'] ?? null) === 'audit:adj:1')->once();

        $this->assertTrue($wallet->verifyConsistency($this->creator)['consistent']);
        $this->assertTrue($wallet->verifyLiabilityConsistency($this->creator)['consistent']);
    }
}
