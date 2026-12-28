<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('creators', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->restrictOnDelete();
            $table->string('username', 30)->unique();
            $table->string('display_name', 60);
            $table->uuid('overlay_token')->unique();
            $table->decimal('min_amount', 15, 2)->default(10000);
            $table->unsignedInteger('max_message_length')->default(200);
            $table->boolean('tts_enabled')->default(true);
            $table->enum('fee_bearer', ['donor', 'creator'])->default('creator');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('creators');
    }
};
