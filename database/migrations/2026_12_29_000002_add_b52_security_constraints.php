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
        // M-4: Race-safe global/per-creator scope key for blocked_words (0 = global, >0 = creator_id)
        Schema::table('blocked_words', function (Blueprint $table): void {
            if (! Schema::hasColumn('blocked_words', 'scope_key')) {
                $table->unsignedBigInteger('scope_key')->default(0)->after('creator_id');
            }
        });

        DB::table('blocked_words')->update([
            'scope_key' => DB::raw('COALESCE(creator_id, 0)'),
        ]);

        Schema::table('blocked_words', function (Blueprint $table): void {
            $table->unique(['scope_key', 'word'], 'blocked_words_scope_word_unique');
        });

        // M-5: Scope payout_requests idempotency_key uniqueness to (creator_id, idempotency_key)
        Schema::table('payout_requests', function (Blueprint $table): void {
            $table->dropUnique(['idempotency_key']);
            $table->unique(['creator_id', 'idempotency_key'], 'payout_requests_creator_idempotency_unique');
        });

        // M-3: Database-level append-only triggers for wallet_ledgers and wallet_adjustments
        $this->createAppendOnlyTriggers('wallet_ledgers');
        if (Schema::hasTable('wallet_adjustments')) {
            $this->createAppendOnlyTriggers('wallet_adjustments');
        }
    }

    public function down(): void
    {
        $this->dropAppendOnlyTriggers('wallet_ledgers');
        $this->dropAppendOnlyTriggers('wallet_adjustments');

        Schema::table('payout_requests', function (Blueprint $table): void {
            $table->dropUnique('payout_requests_creator_idempotency_unique');
            $table->unique(['idempotency_key']);
        });

        Schema::table('blocked_words', function (Blueprint $table): void {
            $table->dropUnique('blocked_words_scope_word_unique');
            if (Schema::hasColumn('blocked_words', 'scope_key')) {
                $table->dropColumn('scope_key');
            }
        });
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
