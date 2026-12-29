<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Events\DonationAlertDispatched;
use App\Events\OverlayControlSkip;
use App\Models\Creator;
use App\Models\Donation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CreatorTest extends TestCase
{
    use RefreshDatabase;

    private function makeCreator(string $username): array
    {
        $user = User::factory()->create();
        $creator = Creator::create([
            'user_id' => $user->id,
            'username' => $username,
            'display_name' => ucfirst($username),
        ]);

        return [$user, $creator];
    }

    public function test_creator_can_filter_donations_and_cannot_replay_other_creators_donation(): void
    {
        Event::fake([DonationAlertDispatched::class]);

        [$userA, $creatorA] = $this->makeCreator('creator_a');
        [$userB, $creatorB] = $this->makeCreator('creator_b');

        $paidA = $creatorA->donations()->make([
            'order_id' => '01J00000000000000000000001',
            'donor_name' => 'Donatur A',
            'requested_amount' => 10000,
            'gross_amount' => 10000,
        ]);
        $paidA->forceFill([
            'fee_amount' => 70,
            'net_amount' => 9930,
            'status' => 'paid',
            'paid_at' => now(),
        ])->save();
        $paidA->overlayQueue()->create(['creator_id' => $creatorA->id, 'state' => 'played']);

        $pendingA = $creatorA->donations()->make([
            'order_id' => '01J00000000000000000000002',
            'donor_name' => 'Donatur Pending',
            'requested_amount' => 15000,
            'gross_amount' => 15000,
        ]);
        $pendingA->forceFill(['status' => 'pending'])->save();

        $paidB = $creatorB->donations()->make([
            'order_id' => '01J00000000000000000000003',
            'donor_name' => 'Donatur B',
            'requested_amount' => 20000,
            'gross_amount' => 20000,
        ]);
        $paidB->forceFill([
            'fee_amount' => 140,
            'net_amount' => 19860,
            'status' => 'paid',
            'paid_at' => now(),
        ])->save();

        Sanctum::actingAs($userA, ['creator:read', 'creator:overlay']);

        $this->getJson('/api/creator/donations?status=paid&date='.now()->toDateString())
            ->assertOk()
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.order_id', $paidA->order_id)
            ->assertJsonPath('summary.paid_count', 1);

        // IDOR check: Creator A cannot replay Creator B's donation
        $this->postJson("/api/creator/overlay/replay/{$paidB->id}")->assertNotFound();

        // Creator A can replay own paid donation with a new public alert id
        $originalPublicId = $paidA->overlayQueue()->first()->public_id;
        $this->postJson("/api/creator/overlay/replay/{$paidA->id}")->assertOk();
        $this->assertNotSame($originalPublicId, $paidA->overlayQueue()->first()->public_id);
        Event::assertDispatched(DonationAlertDispatched::class);
    }

    public function test_creator_can_regenerate_overlay_token_and_skip_alert(): void
    {
        Event::fake([OverlayControlSkip::class]);

        [$user, $creator] = $this->makeCreator('streamer');
        $oldToken = $creator->overlay_token;

        $donation = Donation::forceCreate([
            'creator_id' => $creator->id,
            'order_id' => '01J00000000000000000000010',
            'donor_name' => 'Budi',
            'requested_amount' => 10000,
            'gross_amount' => 10000,
            'status' => 'paid',
            'paid_at' => now(),
        ]);
        $donation->overlayQueue()->create(['creator_id' => $creator->id, 'state' => 'playing']);

        Sanctum::actingAs($user, ['creator:overlay']);

        $this->postJson('/api/creator/overlay/skip')->assertOk();
        $this->assertDatabaseHas('overlay_queues', ['donation_id' => $donation->id, 'state' => 'skipped']);
        Event::assertDispatched(OverlayControlSkip::class);

        $res = $this->postJson('/api/creator/overlay/regenerate-token')->assertOk();
        $creator->refresh();
        $this->assertNotSame($oldToken, $creator->overlay_token);
        $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/', $creator->overlay_token);
        $storedCreator = DB::table('creators')->where('id', $creator->id)->first();
        $this->assertSame(hash('sha256', $creator->overlay_token), $storedCreator->overlay_token_hash);
        $this->assertNotSame($creator->overlay_token, $storedCreator->overlay_token);
        $this->assertNotSame($creator->overlay_token, $storedCreator->overlay_token_encrypted);
        $this->assertStringContainsString($creator->overlay_token, $res->json('overlay_url'));
        $this->get("/overlay/{$oldToken}")->assertNotFound();
        $this->getJson("/api/overlay/{$oldToken}/pending")->assertNotFound();
    }

    public function test_token_without_overlay_ability_is_forbidden(): void
    {
        [$user] = $this->makeCreator('limited');
        Sanctum::actingAs($user, ['creator:read']);

        $this->postJson('/api/creator/overlay/skip')->assertForbidden();
    }
}
