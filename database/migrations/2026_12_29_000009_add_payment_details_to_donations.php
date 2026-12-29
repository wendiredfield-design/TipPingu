<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('donations', 'payment_details')) {
            Schema::table('donations', function (Blueprint $table): void {
                $table->json('payment_details')->nullable()->after('payment_url_or_qr');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('donations', 'payment_details')) {
            Schema::table('donations', function (Blueprint $table): void {
                $table->dropColumn('payment_details');
            });
        }
    }
};
