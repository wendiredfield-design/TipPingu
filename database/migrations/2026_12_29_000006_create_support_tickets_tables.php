<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('support_tickets')) {
            Schema::create('support_tickets', function (Blueprint $table): void {
                $table->id();
                $table->string('ticket_code', 32)->unique();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->string('subject', 150);
                $table->string('category', 40)->default('umum'); // umum, pembayaran, payout, teknis, akun
                $table->string('status', 20)->default('open')->index(); // open, in_progress, resolved, closed
                $table->string('priority', 20)->default('normal'); // low, normal, high
                $table->foreignId('assigned_admin_id')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('last_message_at')->nullable()->index();
                $table->timestamp('closed_at')->nullable();
                $table->timestamps();

                $table->index(['user_id', 'status']);
            });
        }

        if (! Schema::hasTable('support_messages')) {
            Schema::create('support_messages', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('support_ticket_id')->constrained('support_tickets')->cascadeOnDelete();
                $table->foreignId('sender_user_id')->constrained('users')->cascadeOnDelete();
                $table->string('sender_role', 20)->default('user'); // user, admin
                $table->string('message_type', 20)->default('text'); // text, video_link, voice_note, audio
                $table->text('body')->nullable();
                $table->string('video_url', 500)->nullable();
                $table->string('video_provider', 30)->nullable();
                $table->string('video_embed_url', 500)->nullable();
                $table->foreignId('media_asset_id')->nullable()->constrained('media_assets')->nullOnDelete();
                $table->timestamp('read_at')->nullable();
                $table->timestamps();

                $table->index(['support_ticket_id', 'id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('support_messages');
        Schema::dropIfExists('support_tickets');
    }
};
