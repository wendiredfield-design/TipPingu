<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('donations', function (Blueprint $table): void {
            if (! Schema::hasColumn('donations', 'media_type')) {
                $table->string('media_type', 20)->default('text')->after('message');
            }
            if (! Schema::hasColumn('donations', 'video_url')) {
                $table->string('video_url', 500)->nullable()->after('media_type');
            }
            if (! Schema::hasColumn('donations', 'video_provider')) {
                $table->string('video_provider', 30)->nullable()->after('video_url');
            }
            if (! Schema::hasColumn('donations', 'video_embed_url')) {
                $table->string('video_embed_url', 500)->nullable()->after('video_provider');
            }
            if (! Schema::hasColumn('donations', 'media_asset_id')) {
                $table->foreignId('media_asset_id')->nullable()->after('video_embed_url')->constrained('media_assets')->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('donations', function (Blueprint $table): void {
            if (Schema::hasColumn('donations', 'media_asset_id')) {
                $table->dropConstrainedForeignId('media_asset_id');
            }
            foreach (['video_embed_url', 'video_provider', 'video_url', 'media_type'] as $col) {
                if (Schema::hasColumn('donations', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
