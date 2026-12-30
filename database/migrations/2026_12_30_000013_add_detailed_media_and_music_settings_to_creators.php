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
            if (! Schema::hasColumn('creators', 'mediashare_enabled')) {
                $table->boolean('mediashare_enabled')->default(true)->after('mediashare_rate_per_second');
            }
            if (! Schema::hasColumn('creators', 'mediashare_min_amount')) {
                $table->unsignedInteger('mediashare_min_amount')->default(10000)->after('mediashare_enabled');
            }
            if (! Schema::hasColumn('creators', 'mediashare_max_duration_seconds')) {
                $table->unsignedInteger('mediashare_max_duration_seconds')->default(180)->after('mediashare_min_amount');
            }
            if (! Schema::hasColumn('creators', 'music_enabled')) {
                $table->boolean('music_enabled')->default(true)->after('music_price');
            }
            if (! Schema::hasColumn('creators', 'music_max_duration_seconds')) {
                $table->unsignedInteger('music_max_duration_seconds')->default(360)->after('music_enabled');
            }
        });
    }

    public function down(): void
    {
        Schema::table('creators', function (Blueprint $table): void {
            foreach ([
                'mediashare_enabled',
                'mediashare_min_amount',
                'mediashare_max_duration_seconds',
                'music_enabled',
                'music_max_duration_seconds',
            ] as $column) {
                if (Schema::hasColumn('creators', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
