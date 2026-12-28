<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $driver = DB::getDriverName();

        // 1. Create append-only liability_ledgers table (Option B — separate liability ledger)
        Schema::create('liability_ledgers', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('creator_id')->constrained()->restrictOnDelete();
            $table->foreignId('donation_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('donation_refund_id')->nullable()->constrained()->restrictOnDelete();
            $table->enum('reference_type', ['refund', 'chargeback', 'settlement_offset', 'adjustment']);
            $table->string('reference_key', 120)->unique();
            $table->enum('direction', ['increase', 'decrease']);
            $table->decimal('amount', 15, 2);
            $table->decimal('liability_after', 15, 2);
            $table->string('description', 255);
            $table->timestamps();
            $table->index(['creator_id', 'id']);
        });

        // 2. Unique nullable FK donation_refunds.wallet_ledger_id -> wallet_ledgers.id (RESTRICT)
        // NOTE: Must run BEFORE creating SQLite triggers because SQLite recreates the table on ALTER FK.
        Schema::table('donation_refunds', function (Blueprint $table): void {
            $table->unique('wallet_ledger_id', 'donation_refunds_wallet_ledger_id_unique');
            $table->foreign('wallet_ledger_id', 'donation_refunds_wallet_ledger_id_foreign')
                ->references('id')
                ->on('wallet_ledgers')
                ->restrictOnDelete();
        });

        // 3. Unique nullable payout_requests.transfer_reference
        Schema::table('payout_requests', function (Blueprint $table): void {
            $table->unique('transfer_reference', 'payout_requests_transfer_reference_unique');
        });

        // 4. Replace non-unique donations.midtrans_transaction_id index with unique nullable index
        Schema::table('donations', function (Blueprint $table): void {
            $table->dropIndex(['midtrans_transaction_id']);
            $table->unique('midtrans_transaction_id', 'donations_midtrans_transaction_id_unique');
        });

        // 5. Append-only triggers on donation_refunds and liability_ledgers (never touch B.5.2 triggers)
        $this->createAppendOnlyTriggers('donation_refunds');
        $this->createAppendOnlyTriggers('liability_ledgers');

        // 6. CHECK constraints (MariaDB/MySQL enforce natively via ALTER TABLE ADD CONSTRAINT)
        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            DB::statement('ALTER TABLE wallet_ledgers ADD CONSTRAINT chk_wallet_ledgers_amount_pos CHECK (amount > 0)');
            DB::statement('ALTER TABLE wallet_ledgers ADD CONSTRAINT chk_wallet_ledgers_balance_non_neg CHECK (balance_after >= 0)');
            DB::statement('ALTER TABLE wallet_adjustments ADD CONSTRAINT chk_wallet_adjustments_amount_pos CHECK (amount > 0)');
            DB::statement('ALTER TABLE donation_refunds ADD CONSTRAINT chk_donation_refunds_amount_pos CHECK (amount > 0)');
            DB::statement('ALTER TABLE donation_refunds ADD CONSTRAINT chk_donation_refunds_cum_ge_amt CHECK (cumulative_amount >= amount)');
            DB::statement('ALTER TABLE payout_requests ADD CONSTRAINT chk_payout_requests_amount_pos CHECK (amount > 0)');
            DB::statement('ALTER TABLE payout_requests ADD CONSTRAINT chk_payout_requests_fee_non_neg CHECK (admin_fee >= 0)');
            DB::statement('ALTER TABLE liability_ledgers ADD CONSTRAINT chk_liability_ledgers_amount_pos CHECK (amount > 0)');
            DB::statement('ALTER TABLE liability_ledgers ADD CONSTRAINT chk_liability_ledgers_after_non_neg CHECK (liability_after >= 0)');
        }
    }

    public function down(): void
    {
        $driver = DB::getDriverName();

        // Drop CHECK constraints added by this migration (MariaDB/MySQL only)
        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            DB::statement('ALTER TABLE liability_ledgers DROP CONSTRAINT chk_liability_ledgers_after_non_neg');
            DB::statement('ALTER TABLE liability_ledgers DROP CONSTRAINT chk_liability_ledgers_amount_pos');
            DB::statement('ALTER TABLE payout_requests DROP CONSTRAINT chk_payout_requests_fee_non_neg');
            DB::statement('ALTER TABLE payout_requests DROP CONSTRAINT chk_payout_requests_amount_pos');
            DB::statement('ALTER TABLE donation_refunds DROP CONSTRAINT chk_donation_refunds_cum_ge_amt');
            DB::statement('ALTER TABLE donation_refunds DROP CONSTRAINT chk_donation_refunds_amount_pos');
            DB::statement('ALTER TABLE wallet_adjustments DROP CONSTRAINT chk_wallet_adjustments_amount_pos');
            DB::statement('ALTER TABLE wallet_ledgers DROP CONSTRAINT chk_wallet_ledgers_balance_non_neg');
            DB::statement('ALTER TABLE wallet_ledgers DROP CONSTRAINT chk_wallet_ledgers_amount_pos');
        }

        // Restore non-unique index on donations.midtrans_transaction_id
        Schema::table('donations', function (Blueprint $table): void {
            $table->dropUnique('donations_midtrans_transaction_id_unique');
            $table->index('midtrans_transaction_id');
        });

        // Drop unique index on payout_requests.transfer_reference
        Schema::table('payout_requests', function (Blueprint $table): void {
            $table->dropUnique('payout_requests_transfer_reference_unique');
        });

        // Drop FK and unique index on donation_refunds.wallet_ledger_id
        Schema::table('donation_refunds', function (Blueprint $table): void {
            $table->dropForeign('donation_refunds_wallet_ledger_id_foreign');
            $table->dropUnique('donation_refunds_wallet_ledger_id_unique');
        });

        // Drop ONLY the triggers created by this migration (never touch B.5.2 triggers)
        $this->dropAppendOnlyTriggers('liability_ledgers');
        $this->dropAppendOnlyTriggers('donation_refunds');

        // Drop liability_ledgers table
        Schema::dropIfExists('liability_ledgers');
    }

    private function createAppendOnlyTriggers(string $table): void
    {
        $driver = DB::getDriverName();
        $updateTrigger = "trg_{$table}_no_update";
        $deleteTrigger = "trg_{$table}_no_delete";

        $this->dropAppendOnlyTriggers($table);

        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            DB::unprepared(
                "CREATE TRIGGER {$updateTrigger} BEFORE UPDATE ON {$table}
                 FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '{$table} is append-only and cannot be updated'"
            );
            DB::unprepared(
                "CREATE TRIGGER {$deleteTrigger} BEFORE DELETE ON {$table}
                 FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '{$table} is append-only and cannot be deleted'"
            );
        } elseif ($driver === 'sqlite') {
            DB::unprepared(
                "CREATE TRIGGER {$updateTrigger} BEFORE UPDATE ON {$table}
                 BEGIN SELECT RAISE(ABORT, '{$table} is append-only and cannot be updated'); END"
            );
            DB::unprepared(
                "CREATE TRIGGER {$deleteTrigger} BEFORE DELETE ON {$table}
                 BEGIN SELECT RAISE(ABORT, '{$table} is append-only and cannot be deleted'); END"
            );
        }
    }

    private function dropAppendOnlyTriggers(string $table): void
    {
        $driver = DB::getDriverName();
        if (in_array($driver, ['mysql', 'mariadb', 'sqlite'], true)) {
            DB::unprepared("DROP TRIGGER IF EXISTS trg_{$table}_no_update");
            DB::unprepared("DROP TRIGGER IF EXISTS trg_{$table}_no_delete");
        }
    }
};
