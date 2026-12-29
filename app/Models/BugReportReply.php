<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BugReportReply extends Model
{
    protected $fillable = [
        'bug_report_id',
        'user_id',
        'author_name',
        'author_role',
        'body',
    ];

    public function report(): BelongsTo
    {
        return $this->belongsTo(BugReport::class, 'bug_report_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
