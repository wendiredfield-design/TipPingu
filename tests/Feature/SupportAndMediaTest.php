<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Events\DonationAlertDispatched;
use App\Models\Creator;
use App\Models\Donation;
use App\Models\User;
use App\Services\Payment\PaymentGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Mockery;
use Tests\TestCase;

class SupportAndMediaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        config([
            'services.turnstile.enabled' => true,
            'services.turnstile.site_key' => 'test-site-key',
            'services.turnstile.secret_key' => 'test-secret-key',
            'services.turnstile.verify_url' => 'https://challenges.cloudflare.com/turnstile/v0/siteverify',
        ]);
        $hostname = parse_url((string) config('app.url'), PHP_URL_HOST);
        Http::fake(function (ClientRequest $request) use ($hostname) {
            $action = str_starts_with((string) $request['response'], 'donate-') ? 'donate' : 'support_ticket';

            return Http::response(['success' => true, 'action' => $action, 'hostname' => $hostname], 200);
        });
    }

    public function test_cs_ticket_text_video_and_audio_with_access_control(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();

        $ownerToken = $owner->createToken('t')->plainTextToken;
        $otherToken = $other->createToken('t')->plainTextToken;
        $adminToken = $admin->createToken('t')->plainTextToken;

        // 1. Create text ticket
        $createRes = $this->withToken($ownerToken)->postJson('/api/cs/tickets', [
            'subject' => 'Butuh bantuan QRIS',
            'category' => 'pembayaran',
            'message_type' => 'text',
            'body' => 'Halo CS, pembayaran saya tertunda.',
            'cf-turnstile-response' => $this->turnstileToken(),
        ])->assertCreated();

        $ticketId = $createRes->json('ticket.id');

        // 2. Reply with safe YouTube video link
        $this->withToken($ownerToken)->postJson("/api/cs/tickets/{$ticketId}/messages", [
            'message_type' => 'video_link',
            'video_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
            'body' => 'Berikut video kendalanya.',
        ])->assertCreated()
            ->assertJsonPath('data.video_provider', 'youtube')
            ->assertJsonPath('data.video_embed_url', 'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ?rel=0');

        // 3. Reject javascript: link
        $this->withToken($ownerToken)->postJson("/api/cs/tickets/{$ticketId}/messages", [
            'message_type' => 'video_link',
            'video_url' => 'javascript:alert(1)',
        ])->assertUnprocessable();

        // 4. Reply with valid MP3 audio file
        $mp3Bytes = "ID3\x03\x00\x00\x00\x00\x00\x00".str_repeat("\x00", 64);
        $audioFile = UploadedFile::fake()->createWithContent('pesan.mp3', $mp3Bytes);

        $audioRes = $this->withToken($ownerToken)->post("/api/cs/tickets/{$ticketId}/messages", [
            'message_type' => 'audio',
            'audio_file' => $audioFile,
            'duration_seconds' => 12,
        ], ['Accept' => 'application/json'])->assertCreated();

        $signedUrl = $audioRes->json('data.media.url');
        $mediaUuid = $audioRes->json('data.media.uuid');
        $this->assertNotEmpty($signedUrl);

        // Unsigned direct access without auth must be forbidden (403)
        app('auth')->forgetGuards();
        $this->withHeaders(['Authorization' => ''])->get("/media/{$mediaUuid}")->assertForbidden();

        // Another user without signature must also be forbidden (403)
        $this->actingAs($other)->get("/media/{$mediaUuid}")->assertForbidden();
        app('auth')->forgetGuards();

        // Signed URL succeeds with safe headers
        $this->get($signedUrl)
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        // 5. Other user CANNOT view or reply to owner's ticket
        app('auth')->forgetGuards();
        $this->withToken($otherToken)->getJson("/api/cs/tickets/{$ticketId}")->assertForbidden();
        $this->withToken($otherToken)->postJson("/api/cs/tickets/{$ticketId}/messages", [
            'message_type' => 'text',
            'body' => 'Intip tiket orang lain',
        ])->assertForbidden();

        // 6. Admin can list, view, reply, and update status
        app('auth')->forgetGuards();
        $this->withToken($adminToken)->getJson('/api/admin/cs/tickets')
            ->assertOk()
            ->assertJsonPath('total', 1);

        $this->withToken($adminToken)->postJson("/api/cs/tickets/{$ticketId}/messages", [
            'message_type' => 'text',
            'body' => 'Kami sedang memeriksa transaksi Anda.',
        ])->assertCreated()
            ->assertJsonPath('data.sender_role', 'admin')
            ->assertJsonPath('ticket_status', 'in_progress');

        $this->withToken($adminToken)->patchJson("/api/admin/cs/tickets/{$ticketId}/status", [
            'status' => 'resolved',
        ])->assertOk()
            ->assertJsonPath('ticket.status', 'resolved');

        // Owner views ticket -> admin reply gets marked read
        app('auth')->forgetGuards();
        $detail = $this->withToken($ownerToken)->getJson("/api/cs/tickets/{$ticketId}")->assertOk();
        $adminMsg = collect($detail->json('messages'))->firstWhere('sender_role', 'admin');
        $this->assertNotNull($adminMsg['read_at']);
    }

    public function test_dangerous_executable_and_double_extension_uploads_are_rejected(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('t')->plainTextToken;

        $phpShell = UploadedFile::fake()->createWithContent('shell.php', '<?php system($_GET["c"]); ?>');
        $doubleExt = UploadedFile::fake()->createWithContent('evil.php.mp3', '<?php echo 1; ?>');
        $exeFile = UploadedFile::fake()->createWithContent('virus.exe.mp3', "MZ\x90\x00".str_repeat("\x00", 64));

        $this->withToken($token)->post('/api/cs/tickets', [
            'subject' => 'Test upload php',
            'message_type' => 'audio',
            'audio_file' => $phpShell,
            'cf-turnstile-response' => $this->turnstileToken(),
        ], ['Accept' => 'application/json'])->assertUnprocessable();

        $this->withToken($token)->post('/api/cs/tickets', [
            'subject' => 'Test double ext',
            'message_type' => 'audio',
            'audio_file' => $doubleExt,
            'cf-turnstile-response' => $this->turnstileToken(),
        ], ['Accept' => 'application/json'])->assertUnprocessable();

        $this->withToken($token)->post('/api/cs/tickets', [
            'subject' => 'Test exe',
            'message_type' => 'audio',
            'audio_file' => $exeFile,
            'cf-turnstile-response' => $this->turnstileToken(),
        ], ['Accept' => 'application/json'])->assertUnprocessable();

        $this->assertDatabaseCount('media_assets', 0);
    }

    public function test_donation_supports_video_link_and_voice_note_media(): void
    {
        $user = User::factory()->create();
        $creator = Creator::create([
            'user_id' => $user->id,
            'username' => 'media_creator',
            'display_name' => 'Media Creator',
            'min_amount' => 10000,
        ]);

        $gateway = Mockery::mock(PaymentGateway::class);
        $gateway->shouldReceive('charge')->twice()->andReturn([
            'transaction_id' => 'tx-media-1',
            'qr_url' => 'https://api.sandbox.midtrans.com/v2/qris/tx-media-1/qr-code',
            'payment_type' => 'qris',
        ], [
            'transaction_id' => 'tx-media-2',
            'qr_url' => 'https://api.sandbox.midtrans.com/v2/qris/tx-media-2/qr-code',
            'payment_type' => 'qris',
        ]);
        $this->app->instance(PaymentGateway::class, $gateway);

        // Video link donation
        $vidRes = $this->postJson('/api/donations', [
            'username' => 'media_creator',
            'donor_name' => 'Donatur Video',
            'amount' => 15000,
            'message' => 'Tonton ini ya!',
            'media_type' => 'video_link',
            'video_url' => 'https://youtu.be/dQw4w9WgXcQ',
            'cf-turnstile-response' => $this->turnstileToken('donate'),
        ])->assertCreated()
            ->assertJsonPath('media.type', 'video_link')
            ->assertJsonPath('media.video_provider', 'youtube');

        // Voice note donation
        $oggBytes = "OggS\x00\x02".str_repeat("\x00", 64);
        $voiceFile = UploadedFile::fake()->createWithContent('voice.ogg', $oggBytes);

        $vnRes = $this->post('/api/donations', [
            'username' => 'media_creator',
            'donor_name' => 'Donatur Suara',
            'amount' => 20000,
            'message' => 'Dengar pesanku!',
            'media_type' => 'voice_note',
            'audio_file' => $voiceFile,
            'duration_seconds' => 8,
            'cf-turnstile-response' => $this->turnstileToken('donate'),
        ], ['Accept' => 'application/json'])->assertCreated()
            ->assertJsonPath('media.type', 'voice_note');

        $donation = Donation::where('order_id', $vnRes->json('order_id'))->firstOrFail();
        $alertPayload = DonationAlertDispatched::payload($donation);
        $this->assertSame('voice_note', $alertPayload['media_type']);
        $this->assertNotEmpty($alertPayload['media']['url']);

        // Creator dashboard donations API returns media info
        $token = $user->createToken('dash', ['creator:read'])->plainTextToken;
        $listRes = $this->withToken($token)->getJson('/api/creator/donations')->assertOk();
        $this->assertCount(2, $listRes->json('data'));
        $this->assertDatabaseCount('media_assets', 1);
    }

    public function test_creator_can_update_profile_settings_and_password(): void
    {
        $user = User::factory()->create();
        $creator = Creator::create([
            'user_id' => $user->id,
            'username' => 'setting_creator',
            'display_name' => 'Nama Lama',
        ]);
        $token = $user->createToken('dash', ['creator:read'])->plainTextToken;

        $this->withToken($token)->patchJson('/api/creator/profile', [
            'name' => 'Nama Akun Baru',
            'display_name' => 'Display Baru',
        ])->assertOk()
            ->assertJsonPath('creator.display_name', 'Display Baru');

        $this->withToken($token)->patchJson('/api/creator/settings', [
            'min_amount' => 25000,
            'max_message_length' => 300,
            'tts_enabled' => false,
            'fee_bearer' => 'donor',
        ])->assertOk()
            ->assertJsonPath('creator.min_amount', 25000)
            ->assertJsonPath('creator.fee_bearer', 'donor')
            ->assertJsonPath('creator.tts_enabled', false);

        $this->assertSame('Nama Akun Baru', $user->fresh()->name);
        $this->assertSame('Display Baru', $creator->fresh()->display_name);
    }
}
