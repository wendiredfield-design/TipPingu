<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('creators', function (Blueprint $table): void {
            $table->boolean('overlay_enabled')->default(true);
            $table->boolean('video_share_enabled')->default(false);
            $table->boolean('music_share_enabled')->default(false);
            $table->unsignedInteger('video_min_amount')->default(2000);
            $table->unsignedInteger('music_min_amount')->default(2000);
            $table->unsignedTinyInteger('video_volume')->default(100);
            $table->unsignedTinyInteger('music_volume')->default(100);
            $table->unsignedInteger('media_rate_amount')->default(1000);
            $table->unsignedSmallInteger('media_rate_seconds')->default(5);
            $table->unsignedSmallInteger('media_min_seconds')->default(10);
            $table->unsignedSmallInteger('media_max_seconds')->default(180);
            $table->json('media_blacklist_terms')->nullable();
            $table->json('media_blacklist_video_ids')->nullable();
        });

        Schema::table('donations', function (Blueprint $table): void {
            $table->string('media_category', 12)->nullable();
            $table->string('youtube_video_id', 11)->nullable();
            $table->string('youtube_title', 255)->nullable();
            $table->string('youtube_channel', 255)->nullable();
            $table->unsignedInteger('youtube_duration_seconds')->nullable();
            $table->unsignedInteger('youtube_start_seconds')->default(0);
            $table->unsignedSmallInteger('media_play_duration_seconds')->nullable();
        });

        Schema::table('overlay_queues', function (Blueprint $table): void {
            $table->unsignedSmallInteger('media_play_duration_seconds')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('overlay_queues', function (Blueprint $table): void {
            $table->dropColumn('media_play_duration_seconds');
        });

        Schema::table('donations', function (Blueprint $table): void {
            $table->dropColumn([
                'media_category',
                'youtube_video_id',
                'youtube_title',
                'youtube_channel',
                'youtube_duration_seconds',
                'youtube_start_seconds',
                'media_play_duration_seconds',
            ]);
        });

        Schema::table('creators', function (Blueprint $table): void {
            $table->dropColumn([
                'overlay_enabled',
                'video_share_enabled',
                'music_share_enabled',
                'video_min_amount',
                'music_min_amount',
                'video_volume',
                'music_volume',
                'media_rate_amount',
                'media_rate_seconds',
                'media_min_seconds',
                'media_max_seconds',
                'media_blacklist_terms',
                'media_blacklist_video_ids',
            ]);
        });
    }
};
