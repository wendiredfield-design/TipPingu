<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('donations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('creator_id')->constrained()->restrictOnDelete();
            $table->ulid('order_id')->unique();
            $table->string('midtrans_transaction_id')->nullable()->index();
            $table->string('payment_type', 30)->default('qris');
            $table->string('donor_name', 50);
            $table->decimal('gross_amount', 15, 2);
            $table->decimal('fee_amount', 15, 2)->default(0);
            $table->decimal('net_amount', 15, 2)->default(0);
            $table->text('message')->nullable();
            $table->enum('status', ['pending', 'paid', 'expired', 'failed', 'refunded'])->default('pending')->index();
            $table->text('payment_url_or_qr')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
            $table->index(['creator_id', 'status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('donations');
    }
};
