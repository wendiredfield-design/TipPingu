<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class BugReport extends Model
{
    public const CATEGORIES = [
        'bug' => 'Bug Aplikasi',
        'midtrans' => 'Pembayaran Midtrans',
        'obs' => 'OBS Overlay',
        'saran' => 'Saran & Fitur',
        'akun' => 'Akun & Keamanan',
        'laporan_admin' => 'Laporan ke Admin',
    ];

    public const STATUSES = [
        'open' => 'Terbuka',
        'reviewing' => 'Ditinjau',
        'resolved' => 'Selesai',
        'closed' => 'Ditutup',
    ];

    public const SEVERITIES = [
        'low' => 'Rendah',
        'normal' => 'Normal',
        'high' => 'Tinggi',
        'critical' => 'Kritis',
    ];

    protected $fillable = [
        'report_code',
        'user_id',
        'reporter_name',
        'reporter_email',
        'title',
        'category',
        'severity',
        'status',
        'visibility',
        'description',
        'page_url',
    ];

    protected static function booted(): void
    {
        static::creating(function (BugReport $report): void {
            if (! $report->report_code) {
                $report->report_code = 'TP-'.strtoupper(Str::random(4)).'-'.strtoupper(Str::random(4));
            }
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function replies(): HasMany
    {
        return $this->hasMany(BugReportReply::class)->orderBy('id');
    }
}
