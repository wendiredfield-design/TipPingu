<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('bug_reports')) {
            Schema::create('bug_reports', function (Blueprint $table): void {
                $table->id();
                $table->string('report_code', 32)->unique();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('reporter_name', 80);
                $table->string('reporter_email', 160)->nullable();
                $table->string('title', 160);
                $table->string('category', 40)->default('bug')->index(); // bug, midtrans, obs, saran, laporan_admin, akun
                $table->string('severity', 20)->default('normal'); // low, normal, high, critical
                $table->string('status', 20)->default('open')->index(); // open, reviewing, resolved, closed
                $table->string('visibility', 20)->default('public')->index(); // public (forum), private (laporan admin)
                $table->text('description');
                $table->string('page_url', 255)->nullable();
                $table->timestamps();

                $table->index(['visibility', 'status', 'created_at']);
            });
        }

        if (! Schema::hasTable('bug_report_replies')) {
            Schema::create('bug_report_replies', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('bug_report_id')->constrained('bug_reports')->cascadeOnDelete();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('author_name', 80);
                $table->string('author_role', 20)->default('user'); // user, creator, admin
                $table->text('body');
                $table->timestamps();

                $table->index(['bug_report_id', 'id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('bug_report_replies');
        Schema::dropIfExists('bug_reports');
    }
};
