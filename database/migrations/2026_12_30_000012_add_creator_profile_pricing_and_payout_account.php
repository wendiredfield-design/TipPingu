<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('creators', function (Blueprint $table): void {
            if (! Schema::hasColumn('creators', 'avatar_path')) {
                $table->string('avatar_path', 255)->nullable()->after('display_name');
            }
            if (! Schema::hasColumn('creators', 'mediashare_rate_per_second')) {
                $table->unsignedInteger('mediashare_rate_per_second')->default(100)->after('min_amount');
            }
            if (! Schema::hasColumn('creators', 'music_price')) {
                $table->unsignedInteger('music_price')->default(20000)->after('mediashare_rate_per_second');
            }
            if (! Schema::hasColumn('creators', 'default_bank_code')) {
                $table->string('default_bank_code', 32)->nullable()->after('fee_bearer');
            }
            if (! Schema::hasColumn('creators', 'default_account_number')) {
                $table->string('default_account_number', 32)->nullable()->after('default_bank_code');
            }
            if (! Schema::hasColumn('creators', 'default_account_holder')) {
                $table->string('default_account_holder', 100)->nullable()->after('default_account_number');
            }
            if (! Schema::hasColumn('creators', 'auto_payout_enabled')) {
                $table->boolean('auto_payout_enabled')->default(true)->after('default_account_holder');
            }
        });
    }

    public function down(): void
    {
        Schema::table('creators', function (Blueprint $table): void {
            foreach ([
                'avatar_path',
                'mediashare_rate_per_second',
                'music_price',
                'default_bank_code',
                'default_account_number',
                'default_account_holder',
                'auto_payout_enabled',
            ] as $column) {
                if (Schema::hasColumn('creators', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
