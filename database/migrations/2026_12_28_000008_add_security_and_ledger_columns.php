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
            if (! Schema::hasColumn('users', 'is_admin')) {
                $table->boolean('is_admin')->default(false)->after('password');
            }
        });

        Schema::table('donations', function (Blueprint $table): void {
            if (! Schema::hasColumn('donations', 'idempotency_key')) {
                $table->string('idempotency_key', 64)->nullable()->unique()->after('order_id');
            }
            if (! Schema::hasColumn('donations', 'requested_amount')) {
                $table->decimal('requested_amount', 15, 2)->default(0)->after('donor_name');
            }
            if (! Schema::hasColumn('donations', 'fee_bearer')) {
                $table->string('fee_bearer', 10)->default('creator')->after('net_amount');
            }
            if (! Schema::hasColumn('donations', 'currency')) {
                $table->string('currency', 3)->default('IDR')->after('payment_type');
            }
            if (! Schema::hasColumn('donations', 'fraud_status')) {
                $table->string('fraud_status', 20)->nullable()->after('status');
            }
            if (! Schema::hasColumn('donations', 'refund_amount')) {
                $table->decimal('refund_amount', 15, 2)->default(0)->after('net_amount');
            }
            if (! Schema::hasColumn('donations', 'refunded_at')) {
                $table->timestamp('refunded_at')->nullable()->after('paid_at');
            }
        });

        Schema::table('wallet_ledgers', function (Blueprint $table): void {
            if (! Schema::hasColumn('wallet_ledgers', 'reference_key')) {
                $table->string('reference_key', 100)->nullable()->unique()->after('reference_id');
            }
        });

        Schema::table('payout_requests', function (Blueprint $table): void {
            if (! Schema::hasColumn('payout_requests', 'idempotency_key')) {
                $table->string('idempotency_key', 64)->nullable()->unique()->after('creator_id');
            }
            if (! Schema::hasColumn('payout_requests', 'reviewed_by')) {
                $table->foreignId('reviewed_by')->nullable()->after('status')->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('payout_requests', 'transfer_reference')) {
                $table->string('transfer_reference', 100)->nullable()->after('reviewed_by');
            }
            if (! Schema::hasColumn('payout_requests', 'rejection_reason')) {
                $table->string('rejection_reason', 255)->nullable()->after('transfer_reference');
            }
            if (! Schema::hasColumn('payout_requests', 'processed_at')) {
                $table->timestamp('processed_at')->nullable()->after('rejection_reason');
            }
        });
    }

    public function down(): void
    {
        Schema::table('payout_requests', function (Blueprint $table): void {
            if (Schema::hasColumn('payout_requests', 'reviewed_by')) {
                $table->dropConstrainedForeignId('reviewed_by');
            }
            if (Schema::hasColumn('payout_requests', 'idempotency_key')) {
                $table->dropUnique(['idempotency_key']);
                $table->dropColumn('idempotency_key');
            }
            foreach (['transfer_reference', 'rejection_reason', 'processed_at'] as $col) {
                if (Schema::hasColumn('payout_requests', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::table('wallet_ledgers', function (Blueprint $table): void {
            if (Schema::hasColumn('wallet_ledgers', 'reference_key')) {
                $table->dropUnique(['reference_key']);
                $table->dropColumn('reference_key');
            }
        });

        Schema::table('donations', function (Blueprint $table): void {
            if (Schema::hasColumn('donations', 'idempotency_key')) {
                $table->dropUnique(['idempotency_key']);
                $table->dropColumn('idempotency_key');
            }
            foreach (['requested_amount', 'fee_bearer', 'currency', 'fraud_status', 'refund_amount', 'refunded_at'] as $col) {
                if (Schema::hasColumn('donations', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::table('users', function (Blueprint $table): void {
            if (Schema::hasColumn('users', 'is_admin')) {
                $table->dropColumn('is_admin');
            }
        });
    }
};
