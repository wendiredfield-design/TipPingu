<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('creators', function (Blueprint $table): void {
            $table->json('overlay_settings')->nullable();
            $table->char('overlay_token_hash', 64)->nullable()->unique();
            $table->text('overlay_token_encrypted')->nullable();
        });

        Schema::table('overlay_queues', function (Blueprint $table): void {
            $table->uuid('public_id')->nullable()->unique();
        });

        DB::table('creators')
            ->select(['id', 'overlay_token'])
            ->orderBy('id')
            ->chunkById(100, function ($creators): void {
                foreach ($creators as $creator) {
                    $token = (string) $creator->overlay_token;
                    DB::table('creators')
                        ->where('id', $creator->id)
                        ->update([
                            'overlay_token' => (string) Str::uuid(),
                            'overlay_token_hash' => hash('sha256', $token),
                            'overlay_token_encrypted' => Crypt::encryptString($token),
                        ]);
                }
            });

        DB::table('overlay_queues')
            ->select(['id'])
            ->orderBy('id')
            ->chunkById(100, function ($queues): void {
                foreach ($queues as $queue) {
                    DB::table('overlay_queues')
                        ->where('id', $queue->id)
                        ->update(['public_id' => (string) Str::uuid()]);
                }
            });
    }

    public function down(): void
    {
        DB::table('creators')
            ->select(['id', 'overlay_token_encrypted'])
            ->whereNotNull('overlay_token_encrypted')
            ->orderBy('id')
            ->chunkById(100, function ($creators): void {
                foreach ($creators as $creator) {
                    $token = Crypt::decryptString((string) $creator->overlay_token_encrypted);
                    if (Str::isUuid($token)) {
                        DB::table('creators')
                            ->where('id', $creator->id)
                            ->update(['overlay_token' => $token]);
                    }
                }
            });

        Schema::table('overlay_queues', function (Blueprint $table): void {
            $table->dropUnique('overlay_queues_public_id_unique');
            $table->dropColumn('public_id');
        });

        Schema::table('creators', function (Blueprint $table): void {
            $table->dropUnique('creators_overlay_token_hash_unique');
            $table->dropColumn(['overlay_settings', 'overlay_token_hash', 'overlay_token_encrypted']);
        });
    }
};
