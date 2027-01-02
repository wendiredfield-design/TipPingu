<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Creator;
use App\Models\Donation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AdminMonitoringTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $regularUser;

    private Creator $creator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create(['email' => 'admin@gmail.com']);
        $this->admin->forceFill(['is_admin' => true])->save();

        $this->regularUser = User::factory()->create(['email' => 'creator@gmail.com']);
        $this->creator = Creator::create([
            'user_id' => $this->regularUser->id,
            'username' => 'mon_creator',
            'display_name' => 'Monitoring Creator',
            'min_amount' => 1000,
        ]);

        Donation::forceCreate([
            'creator_id' => $this->creator->id,
            'order_id' => 'ORD-ADM-PAID-1',
            'payment_type' => 'qris',
            'donor_name' => 'Donor Satu',
            'requested_amount' => 100000,
            'gross_amount' => 100000,
            'fee_amount' => 2500,
            'net_amount' => 97500,
            'mdr_rate' => '0.025',
            'status' => 'paid',
        ]);
        Donation::forceCreate([
            'creator_id' => $this->creator->id,
            'order_id' => 'ORD-ADM-PEND-1',
            'payment_type' => 'qris',
            'donor_name' => 'Donor Dua',
            'requested_amount' => 50000,
            'gross_amount' => 50000,
            'fee_amount' => 1250,
            'net_amount' => 48750,
            'mdr_rate' => '0.025',
            'status' => 'pending',
        ]);
        Donation::forceCreate([
            'creator_id' => $this->creator->id,
            'order_id' => 'ORD-ADM-EXP-1',
            'payment_type' => 'qris',
            'donor_name' => 'Donor Tiga',
            'requested_amount' => 20000,
            'gross_amount' => 20000,
            'fee_amount' => 500,
            'net_amount' => 19500,
            'mdr_rate' => '0.025',
            'status' => 'expired',
        ]);
    }

    public function test_admin_monitoring_endpoints_require_auth_and_admin_role(): void
    {
        foreach (['/api/admin/overview', '/api/admin/transactions', '/api/admin/users'] as $uri) {
            $this->getJson($uri)->assertUnauthorized();
        }

        Sanctum::actingAs($this->regularUser, ['creator:read']);
        foreach (['/api/admin/overview', '/api/admin/transactions', '/api/admin/users'] as $uri) {
            $this->getJson($uri)->assertForbidden();
        }
    }

    public function test_admin_overview_transactions_and_users_return_accurate_data(): void
    {
        Sanctum::actingAs($this->admin, ['admin:payout']);

        $this->getJson('/api/admin/overview')
            ->assertOk()
            ->assertJsonPath('summary.fee_total', '2500.00')
            ->assertJsonPath('summary.volume_total', '100000.00')
            ->assertJsonPath('summary.creators_total', 1)
            ->assertJsonPath('summary.users_total', 2)
            ->assertJsonPath('summary.paid_count', 1)
            ->assertJsonCount(3, 'recent_donations');

        $this->getJson('/api/admin/transactions?status=paid')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.order_id', 'ORD-ADM-PAID-1');

        $this->getJson('/api/admin/transactions?status=expired_failed')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.order_id', 'ORD-ADM-EXP-1');

        $this->getJson('/api/admin/transactions?q=ORD-ADM-PEND-1')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.donor_name', 'Donor Dua');

        $this->getJson('/api/admin/users?q=mon_creator')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.username', 'mon_creator')
            ->assertJsonPath('data.0.paid_donations_count', 1);
    }

    public function test_dashboard_renders_new_admin_sidebar_tabs(): void
    {
        $this->get('/dashboard')
            ->assertOk()
            ->assertSee('Ringkasan')
            ->assertSee('Transaksi Global')
            ->assertSee('Daftar Kreator')
            ->assertSee('Admin Payout')
            ->assertSee('Admin CS')
            ->assertSee('analyticsChartSvg', false)
            ->assertSee('overviewCopyDonateBtn', false)
            ->assertSee('overviewOpenDonateBtn', false)
            ->assertSee('Status Koneksi')
            ->assertSee('Jumlah donasi berhasil.')
            ->assertSee('Payout sedang diproses.')
            ->assertSee('Export CSV')
            ->assertDontSee('Analytics Belum Tersedia');
    }

    public function test_creator_analytics_returns_zero_filled_series_for_7_and_30_days(): void
    {
        Sanctum::actingAs($this->regularUser, ['creator:read']);

        $res7 = $this->getJson('/api/creator/analytics?days=7')
            ->assertOk()
            ->assertJsonPath('days', 7)
            ->assertJsonPath('total_net', '97500.00')
            ->assertJsonPath('total_count', 1)
            ->assertJsonCount(7, 'series');

        $this->assertSame(0, $res7->json('series.0.count'));

        $this->getJson('/api/creator/analytics?days=30')
            ->assertOk()
            ->assertJsonPath('days', 30)
            ->assertJsonPath('total_net', '97500.00')
            ->assertJsonCount(30, 'series');
    }

    public function test_admin_csv_export_endpoints_enforce_admin_and_filter(): void
    {
        Sanctum::actingAs($this->regularUser, ['creator:read']);
        $this->get('/api/admin/transactions/export')->assertForbidden();
        $this->get('/api/admin/payouts/export')->assertForbidden();

        Sanctum::actingAs($this->admin, ['admin:payout']);
        $txCsv = $this->get('/api/admin/transactions/export?status=paid')
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $content = $txCsv->streamedContent();
        $this->assertStringContainsString('ORD-ADM-PAID-1', $content);
        $this->assertStringNotContainsString('ORD-ADM-PEND-1', $content);

        $payoutCsv = $this->get('/api/admin/payouts/export')
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $this->assertStringContainsString('No. Rekening', $payoutCsv->streamedContent());
    }
}
