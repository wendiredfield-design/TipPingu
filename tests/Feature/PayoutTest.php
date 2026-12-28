<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\LedgerDirection;
use App\Models\Creator;
use App\Models\PayoutRequest;
use App\Models\User;
use App\Services\Payout\PayoutService;
use App\Services\Wallet\WalletService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PayoutTest extends TestCase
{
    use RefreshDatabase;

    private User $creatorUser;

    private Creator $creator;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->creatorUser = User::factory()->create();
        $this->creator = Creator::create([
            'user_id' => $this->creatorUser->id,
            'username' => 'payout_creator',
            'display_name' => 'Payout Creator',
        ]);

        $this->admin = User::factory()->create();
        $this->admin->forceFill(['is_admin' => true])->save();

        // Seed 150,000 balance via append-only ledger
        app(WalletService::class)->recordAdjustment(
            $this->creator,
            LedgerDirection::Credit,
            '150000.00',
            'seed:payout-test',
            'Saldo awal pengujian',
        );
    }

    public function test_payout_request_reserves_balance_atomically_and_prevents_double_spending(): void
    {
        Sanctum::actingAs($this->creatorUser, ['creator:payout', 'creator:read']);

        $payload = [
            'bank_code' => 'bca',
            'account_number' => '1234567890',
            'account_holder' => 'Budi Santoso',
            'amount' => 100000,
        ];

        // First payout succeeds (100000 + 2500 fee = 102500 debited, 47500 left)
        $first = $this->withHeaders(['Idempotency-Key' => 'payout-idem-0001'])
            ->postJson('/api/creator/payouts', $payload)
            ->assertCreated();

        // Same idempotency key returns same payout without double debit
        $dup = $this->withHeaders(['Idempotency-Key' => 'payout-idem-0001'])
            ->postJson('/api/creator/payouts', $payload)
            ->assertCreated();

        $this->assertSame($first->json('payout.id'), $dup->json('payout.id'));
        $this->assertSame('47500.00', app(WalletService::class)->getBalance($this->creator));

        // Reusing same Idempotency-Key with different amount is rejected with 409
        $this->withHeaders(['Idempotency-Key' => 'payout-idem-0001'])
            ->postJson('/api/creator/payouts', [
                'bank_code' => 'bca',
                'account_number' => '1234567890',
                'account_holder' => 'Budi Santoso',
                'amount' => 50000,
            ])->assertConflict();

        // New Idempotency-Key attempting to spend remaining balance fails with 409 (insufficient balance)
        $this->withHeaders(['Idempotency-Key' => 'payout-idem-0002'])
            ->postJson('/api/creator/payouts', [
                'bank_code' => 'bca',
                'account_number' => '1234567890',
                'account_holder' => 'Budi Santoso',
                'amount' => 50000,
            ])->assertConflict();

        $this->assertDatabaseCount('payout_requests', 1);
    }

    public function test_payout_validation_rejects_invalid_bank_and_account(): void
    {
        Sanctum::actingAs($this->creatorUser, ['creator:payout']);

        $this->postJson('/api/creator/payouts', [
            'bank_code' => 'bank_fiktif',
            'account_number' => '1234567890',
            'account_holder' => 'Budi',
            'amount' => 50000,
        ])->assertUnprocessable();

        $this->postJson('/api/creator/payouts', [
            'bank_code' => 'bca',
            'account_number' => 'abc123',
            'account_holder' => 'Budi',
            'amount' => 50000,
        ])->assertUnprocessable();
    }

    public function test_admin_payout_approval_and_mark_paid_lifecycle(): void
    {
        Sanctum::actingAs($this->creatorUser, ['creator:payout']);
        $payoutId = $this->postJson('/api/creator/payouts', [
            'bank_code' => 'mandiri',
            'account_number' => '1122334455',
            'account_holder' => 'Kreator Test',
            'amount' => 50000,
        ])->assertCreated()->json('payout.id');

        // Non-admin is blocked even if trying to access admin routes
        $this->postJson("/api/admin/payouts/{$payoutId}/approve")->assertForbidden();

        // Admin approves and marks paid
        Sanctum::actingAs($this->admin, ['admin:payout']);
        $this->postJson("/api/admin/payouts/{$payoutId}/approve")
            ->assertOk()
            ->assertJsonPath('payout.status', 'approved');

        // Double approve blocked
        $this->postJson("/api/admin/payouts/{$payoutId}/approve")->assertConflict();

        $this->postJson("/api/admin/payouts/{$payoutId}/pay", [
            'transfer_reference' => 'TRX-BANK-998877',
        ])->assertOk()->assertJsonPath('payout.status', 'paid');

        // Double pay / reject after paid blocked
        $this->postJson("/api/admin/payouts/{$payoutId}/pay", [
            'transfer_reference' => 'TRX-BANK-DUP',
        ])->assertConflict();
        $this->postJson("/api/admin/payouts/{$payoutId}/reject", [
            'reason' => 'Late reject',
        ])->assertConflict();
    }

    public function test_rejected_payout_refunds_wallet_ledger_once(): void
    {
        Sanctum::actingAs($this->creatorUser, ['creator:payout']);
        $payoutId = $this->postJson('/api/creator/payouts', [
            'bank_code' => 'bni',
            'account_number' => '9988776655',
            'account_holder' => 'Kreator Test',
            'amount' => 100000,
        ])->assertCreated()->json('payout.id');

        $wallet = app(WalletService::class);
        $this->assertSame('47500.00', $wallet->getBalance($this->creator));

        Sanctum::actingAs($this->admin, ['admin:payout']);
        $this->postJson("/api/admin/payouts/{$payoutId}/reject", [
            'reason' => 'Nomor rekening tidak cocok',
        ])->assertOk()->assertJsonPath('payout.status', 'rejected');

        // Balance fully restored (100000 + 2500 fee refunded)
        $this->assertSame('150000.00', $wallet->getBalance($this->creator));
        $this->assertTrue($wallet->verifyConsistency($this->creator)['consistent']);

        // Double reject blocked
        $this->postJson("/api/admin/payouts/{$payoutId}/reject", [
            'reason' => 'Second reject',
        ])->assertConflict();
    }

    public function test_admin_cannot_approve_pay_or_reject_own_payout(): void
    {
        // Make creatorUser also an admin with admin:payout ability
        $this->creatorUser->forceFill(['is_admin' => true])->save();
        Sanctum::actingAs($this->creatorUser, ['creator:payout', 'admin:payout']);

        $payoutId = $this->postJson('/api/creator/payouts', [
            'bank_code' => 'bca',
            'account_number' => '1234567890',
            'account_holder' => 'Self Admin',
            'amount' => 50000,
        ])->assertCreated()->json('payout.id');

        // Self approve / reject / pay MUST be forbidden (403)
        $this->postJson("/api/admin/payouts/{$payoutId}/approve")->assertForbidden();
        $this->postJson("/api/admin/payouts/{$payoutId}/reject", [
            'reason' => 'Self reject attempt',
        ])->assertForbidden();
        $this->postJson("/api/admin/payouts/{$payoutId}/pay", [
            'transfer_reference' => 'SELF-TRX-123',
        ])->assertForbidden();

        // A DIFFERENT admin CAN still approve and mark paid
        Sanctum::actingAs($this->admin, ['admin:payout']);
        $this->postJson("/api/admin/payouts/{$payoutId}/approve")
            ->assertOk()
            ->assertJsonPath('payout.status', 'approved');
        $this->postJson("/api/admin/payouts/{$payoutId}/pay", [
            'transfer_reference' => 'OTHER-ADMIN-TRX-456',
        ])->assertOk()->assertJsonPath('payout.status', 'paid');
    }

    public function test_different_creators_can_use_same_payout_idempotency_key(): void
    {
        $otherUser = User::factory()->create();
        $otherCreator = Creator::create([
            'user_id' => $otherUser->id,
            'username' => 'other_payout',
            'display_name' => 'Other Payout',
        ]);
        app(WalletService::class)->recordAdjustment(
            $otherCreator,
            LedgerDirection::Credit,
            '100000.00',
            'seed:other-payout',
            'Saldo awal kreator kedua',
        );

        $payload = [
            'bank_code' => 'bca',
            'account_number' => '1234567890',
            'account_holder' => 'Pemilik Sama',
            'amount' => 50000,
        ];

        Sanctum::actingAs($this->creatorUser, ['creator:payout']);
        $first = $this->withHeaders(['Idempotency-Key' => 'shared-key-0001'])
            ->postJson('/api/creator/payouts', $payload)
            ->assertCreated();

        Sanctum::actingAs($otherUser, ['creator:payout']);
        $second = $this->withHeaders(['Idempotency-Key' => 'shared-key-0001'])
            ->postJson('/api/creator/payouts', $payload)
            ->assertCreated();

        $this->assertNotSame($first->json('payout.id'), $second->json('payout.id'));
        $this->assertDatabaseCount('payout_requests', 2);
    }

    public function test_payout_sensitive_admin_fields_are_guarded_from_mass_assignment(): void
    {
        $payout = new PayoutRequest;
        $payout->fill([
            'creator_id' => $this->creator->id,
            'amount' => 50000,
            'admin_fee' => 2500,
            'bank_code' => 'bca',
            'account_number' => '1234567890',
            'account_holder' => 'Safe Name',
            'reviewed_by' => $this->admin->id,
            'status' => 'paid',
            'transfer_reference' => 'SPOOFED',
            'rejection_reason' => 'SPOOFED',
            'processed_at' => now(),
        ]);

        $this->assertNull($payout->status);
        $this->assertNull($payout->reviewed_by);
        $this->assertNull($payout->transfer_reference);
        $this->assertNull($payout->rejection_reason);
        $this->assertNull($payout->processed_at);
    }

    public function test_payout_service_blocks_admin_self_action_when_called_directly(): void
    {
        $this->creatorUser->forceFill(['is_admin' => true])->save();
        $service = app(PayoutService::class);
        $wallet = app(WalletService::class);

        $payout = $service->request($this->creator, [
            'bank_code' => 'bca',
            'account_number' => '1234567890',
            'account_holder' => 'Self Admin',
            'amount' => 50000,
        ]);
        $balanceAfterRequest = $wallet->getBalance($this->creator);

        // Self approve blocked directly on service
        try {
            $service->approve($payout, $this->creatorUser);
            $this->fail('Expected DomainException on direct self approve.');
        } catch (\DomainException) {
            $this->assertSame('requested', $payout->fresh()->status->value);
        }

        // Self reject blocked directly on service (and balance must NOT be refunded)
        try {
            $service->reject($payout, $this->creatorUser, 'Self reject');
            $this->fail('Expected DomainException on direct self reject.');
        } catch (\DomainException) {
            $this->assertSame('requested', $payout->fresh()->status->value);
            $this->assertSame($balanceAfterRequest, $wallet->getBalance($this->creator));
        }

        // Other admin approves; self markPaid MUST still be blocked directly on service
        $approved = $service->approve($payout, $this->admin);
        try {
            $service->markPaid($approved, $this->creatorUser, 'SELF-REF-999');
            $this->fail('Expected DomainException on direct self markPaid.');
        } catch (\DomainException) {
            $this->assertSame('approved', $payout->fresh()->status->value);
            $this->assertNull($payout->fresh()->transfer_reference);
        }
    }
}
