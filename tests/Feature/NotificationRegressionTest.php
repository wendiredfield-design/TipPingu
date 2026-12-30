<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Events\CreatorDonationUpdated;
use App\Events\DonationAlertDispatched;
use App\Jobs\ProcessPaidDonation;
use App\Models\Creator;
use App\Models\Donation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class NotificationRegressionTest extends TestCase
{
    use RefreshDatabase;

    private Creator $creator;

    protected function setUp(): void
    {
        parent::setUp();
        $user = User::factory()->create();
        $this->creator = Creator::create([
            'user_id' => $user->id,
            'username' => 'notify_demo',
            'display_name' => 'Notify Demo',
        ]);
    }

    public function test_donate_and_dashboard_implement_all_ten_notification_kinds_without_stacking(): void
    {
        $donate = (string) file_get_contents(resource_path('views/donate.blade.php'));
        $dashboard = (string) file_get_contents(resource_path('views/dashboard/partials/scripts.blade.php'));
        $toastComponent = (string) file_get_contents(resource_path('views/components/toast.blade.php'));

        $this->assertSame(1, substr_count($donate, 'id="toast"'));
        $this->assertSame(1, substr_count($toastComponent, 'id="sk-toast-container"'));
        $this->assertStringContainsString('aria-live="polite"', $toastComponent);

        foreach (['lastToastKey', 'dataset.notificationType', 'status-paid', 'status-pending', 'status-failed',
            'status-expired', 'status-cancel', 'captcha-failed', 'checkout-failed', 'checkout-created',
            'connection-error', 'status-info', 'snap-pending', 'snap-close'] as $contract) {
            $this->assertStringContainsString($contract, $donate, "Missing checkout notification contract: {$contract}");
        }

        foreach (['lastNotification', 'notifyDonationStatus', 'captcha-login', 'captcha-register',
            'Kesalahan koneksi ke server', 'berhasil. Alert dikirim ke overlay', 'menunggu konfirmasi pembayaran',
            'gagal dibayar', 'kedaluwarsa', 'dikembalikan (refund)'] as $contract) {
            $this->assertStringContainsString($contract, $dashboard, "Missing dashboard notification contract: {$contract}");
        }
    }

    public function test_settlement_notification_comes_only_from_backend_verification_and_is_not_duplicated(): void
    {
        config([
            'donation.server_key' => 'SB-Mid-server-test-key',
            'donation.client_key' => 'SB-Mid-client-test-key',
            'donation.base_url' => 'https://api.sandbox.midtrans.com',
            'donation.is_production' => false,
        ]);
        $donation = Donation::forceCreate([
            'creator_id' => $this->creator->id,
            'order_id' => '01J00000000000000000000910',
            'midtrans_transaction_id' => 'tx-notify-1',
            'donor_name' => 'Raka',
            'requested_amount' => 10000,
            'gross_amount' => 10000,
            'status' => 'pending',
        ]);

        Http::fake([
            'api.sandbox.midtrans.com/v2/01J00000000000000000000910/status' => Http::response([
                'status_code' => '200',
                'status_message' => 'Success, transaction is found',
                'transaction_id' => 'tx-notify-1',
                'order_id' => '01J00000000000000000000910',
                'gross_amount' => '10000.00',
                'currency' => 'IDR',
                'payment_type' => 'qris',
                'transaction_status' => 'settlement',
                'fraud_status' => 'accept',
            ], 200),
        ]);

        Event::fake([CreatorDonationUpdated::class, DonationAlertDispatched::class]);

        ProcessPaidDonation::dispatchSync($donation->order_id);
        $this->assertSame('paid', $donation->fresh()->status->value);
        Event::assertDispatchedTimes(CreatorDonationUpdated::class, 1);
        Event::assertDispatchedTimes(DonationAlertDispatched::class, 1);

        // Re-processing the same settled donation does not emit duplicate notifications or credit twice.
        ProcessPaidDonation::dispatchSync($donation->order_id);
        Event::assertDispatchedTimes(CreatorDonationUpdated::class, 1);
        Event::assertDispatchedTimes(DonationAlertDispatched::class, 1);
        $this->assertSame(1, $this->creator->walletLedgers()->where('reference_type', 'donation')->count());
    }

    public function test_broadcast_status_payload_excludes_private_donation_data(): void
    {
        $donation = Donation::forceCreate([
            'creator_id' => $this->creator->id,
            'order_id' => '01J00000000000000000000911',
            'donor_name' => 'Nadia',
            'requested_amount' => 25000,
            'gross_amount' => 25000,
            'status' => 'paid',
        ]);

        $payload = (new CreatorDonationUpdated($donation))->broadcastWith();
        $this->assertSame('paid', $payload['status']);
        $this->assertSame('Nadia', $payload['donor_name']);
        $this->assertArrayNotHasKey('message', $payload);
        $this->assertArrayNotHasKey('email', $payload);
        $this->assertArrayNotHasKey('payment_details', $payload);
        $this->assertStringNotContainsString('SB-Mid-', json_encode($payload));
    }
}
