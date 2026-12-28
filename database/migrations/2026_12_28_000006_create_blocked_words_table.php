<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('blocked_words', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('creator_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('word', 100);
            $table->timestamps();
            $table->unique(['creator_id', 'word']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('blocked_words');
    }
};
