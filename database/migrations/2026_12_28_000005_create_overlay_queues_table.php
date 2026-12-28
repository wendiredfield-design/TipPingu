<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('overlay_queues', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('creator_id')->constrained()->restrictOnDelete();
            $table->foreignId('donation_id')->unique()->constrained()->restrictOnDelete();
            $table->enum('state', ['queued', 'playing', 'played', 'skipped'])->default('queued');
            $table->timestamp('played_at')->nullable();
            $table->timestamps();
            $table->index(['creator_id', 'state', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('overlay_queues');
    }
};
