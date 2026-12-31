<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            if (! Schema::hasColumn('users', 'profile_photo_path')) {
                $table->string('profile_photo_path', 255)->nullable()->after('email');
            }
        });

        Schema::table('creators', function (Blueprint $table): void {
            if (! Schema::hasColumn('creators', 'tts_settings')) {
                $table->json('tts_settings')->nullable()->after('tts_enabled');
            }
            if (! Schema::hasColumn('creators', 'alert_control_state')) {
                $table->json('alert_control_state')->nullable()->after('overlay_settings');
            }
        });

        Schema::table('overlay_queues', function (Blueprint $table): void {
            if (! Schema::hasColumn('overlay_queues', 'priority')) {
                $table->unsignedTinyInteger('priority')->default(0)->after('state');
            }
            if (! Schema::hasColumn('overlay_queues', 'is_held')) {
                $table->boolean('is_held')->default(false)->after('priority');
            }
        });
    }

    public function down(): void
    {
        Schema::table('overlay_queues', function (Blueprint $table): void {
            foreach (['is_held', 'priority'] as $column) {
                if (Schema::hasColumn('overlay_queues', $column)) {
                    $table->dropColumn($column);
                }
            }
        });

        Schema::table('creators', function (Blueprint $table): void {
            foreach (['alert_control_state', 'tts_settings'] as $column) {
                if (Schema::hasColumn('creators', $column)) {
                    $table->dropColumn($column);
                }
            }
        });

        Schema::table('users', function (Blueprint $table): void {
            if (Schema::hasColumn('users', 'profile_photo_path')) {
                $table->dropColumn('profile_photo_path');
            }
        });
    }
};
