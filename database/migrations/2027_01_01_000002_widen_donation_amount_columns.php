<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('donations', function (Blueprint $table): void {
            $table->decimal('requested_amount', 20, 2)->change();
            $table->decimal('gross_amount', 20, 2)->change();
            $table->decimal('fee_amount', 20, 2)->default(0)->change();
            $table->decimal('net_amount', 20, 2)->default(0)->change();
        });
    }

    public function down(): void
    {
        Schema::table('donations', function (Blueprint $table): void {
            $table->decimal('requested_amount', 15, 2)->change();
            $table->decimal('gross_amount', 15, 2)->change();
            $table->decimal('fee_amount', 15, 2)->default(0)->change();
            $table->decimal('net_amount', 15, 2)->default(0)->change();
        });
    }
};
