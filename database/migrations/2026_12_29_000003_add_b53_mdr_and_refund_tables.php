<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // M-8: Snapshot MDR rate on donations at creation time (nullable for backward compatibility)
        Schema::table('donations', function (Blueprint $table): void {
            if (! Schema::hasColumn('donations', 'mdr_rate')) {
                $table->decimal('mdr_rate', 8, 6)->nullable()->after('fee_bearer');
            }
        });

        // M-8: Cumulative refund / partial_refund / chargeback / partial_chargeback audit table
        Schema::create('donation_refunds', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('donation_id')->constrained()->restrictOnDelete();
            $table->foreignId('creator_id')->constrained()->restrictOnDelete();
            $table->enum('event_type', ['refund', 'partial_refund', 'chargeback', 'partial_chargeback']);
            $table->string('external_key', 120)->unique();
            $table->decimal('amount', 15, 2);
            $table->decimal('cumulative_amount', 15, 2);
            $table->unsignedBigInteger('wallet_ledger_id')->nullable();
            $table->timestamps();
            $table->index(['donation_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('donation_refunds');

        Schema::table('donations', function (Blueprint $table): void {
            if (Schema::hasColumn('donations', 'mdr_rate')) {
                $table->dropColumn('mdr_rate');
            }
        });
    }
};
