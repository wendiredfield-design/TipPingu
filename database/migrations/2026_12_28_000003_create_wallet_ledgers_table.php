<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wallet_ledgers', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('creator_id')->constrained()->restrictOnDelete();
            $table->enum('reference_type', ['donation', 'payout', 'adjustment']);
            $table->unsignedBigInteger('reference_id');
            $table->enum('direction', ['credit', 'debit']);
            $table->decimal('amount', 15, 2);
            $table->decimal('balance_after', 15, 2);
            $table->string('description');
            $table->timestamps();
            $table->unique(['reference_type', 'reference_id', 'direction']);
            $table->index(['creator_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wallet_ledgers');
    }
};
