<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\BugReport;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class ForumController
{
    public function index(Request $request): View
    {
        $tableReady = $this->hasForumTables();
        $category = (string) $request->query('category', '');
        $status = (string) $request->query('status', '');
        $search = trim((string) $request->query('q', ''));
        $selectedCode = trim((string) $request->query('report', ''));

        $reports = collect();
        $selectedReport = null;
        $counts = [
            'total' => 0,
            'open' => 0,
            'reviewing' => 0,
            'resolved' => 0,
        ];

        if ($tableReady) {
            $base = BugReport::query()->where('visibility', 'public');

            $counts = [
                'total' => (clone $base)->count(),
                'open' => (clone $base)->where('status', 'open')->count(),
                'reviewing' => (clone $base)->where('status', 'reviewing')->count(),
                'resolved' => (clone $base)->where('status', 'resolved')->count(),
            ];

            $reports = BugReport::query()
                ->where('visibility', 'public')
                ->withCount('replies')
                ->when($category !== '' && array_key_exists($category, BugReport::CATEGORIES), fn ($q) => $q->where('category', $category))
                ->when($status !== '' && array_key_exists($status, BugReport::STATUSES), fn ($q) => $q->where('status', $status))
                ->when($search !== '', function ($q) use ($search): void {
                    $q->where(function ($inner) use ($search): void {
                        $inner->where('title', 'like', "%{$search}%")
                            ->orWhere('description', 'like', "%{$search}%")
                            ->orWhere('report_code', 'like', "%{$search}%");
                    });
                })
                ->latest('id')
                ->paginate(15)
                ->withQueryString();

            if ($selectedCode !== '') {
                $selectedReport = BugReport::query()
                    ->where('visibility', 'public')
                    ->where('report_code', $selectedCode)
                    ->with('replies')
                    ->first();
            }
        }

        return view('forum', [
            'tableReady' => $tableReady,
            'reports' => $reports,
            'selectedReport' => $selectedReport,
            'counts' => $counts,
            'filters' => [
                'category' => $category,
                'status' => $status,
                'q' => $search,
            ],
            'categories' => BugReport::CATEGORIES,
            'statuses' => BugReport::STATUSES,
            'severities' => BugReport::SEVERITIES,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        if (! $this->hasForumTables()) {
            return redirect()->route('forum.index')
                ->with('error', 'Tabel forum belum dimigrasi. Jalankan perintah "php artisan migrate" terlebih dahulu.');
        }

        $data = $request->validate([
            'reporter_name' => ['required', 'string', 'min:2', 'max:80'],
            'reporter_email' => ['nullable', 'email', 'max:160'],
            'title' => ['required', 'string', 'min:4', 'max:160'],
            'category' => ['required', 'in:'.implode(',', array_keys(BugReport::CATEGORIES))],
            'severity' => ['nullable', 'in:'.implode(',', array_keys(BugReport::SEVERITIES))],
            'page_url' => ['nullable', 'string', 'max:255'],
            'description' => ['required', 'string', 'min:10', 'max:3000'],
        ]);

        $user = $request->user();
        $report = BugReport::create([
            'user_id' => $user?->id,
            'reporter_name' => trim(strip_tags($data['reporter_name'])),
            'reporter_email' => isset($data['reporter_email']) ? strtolower(trim($data['reporter_email'])) : ($user?->email),
            'title' => trim(strip_tags($data['title'])),
            'category' => $data['category'],
            'severity' => $data['severity'] ?? 'normal',
            'status' => 'open',
            'visibility' => 'public',
            'description' => trim(strip_tags($data['description'])),
            'page_url' => isset($data['page_url']) ? trim($data['page_url']) : null,
        ]);

        return redirect()->route('forum.index', ['report' => $report->report_code])
            ->with('status', "Laporan berhasil dipublikasikan ke forum dengan kode {$report->report_code}.");
    }

    public function contactAdmin(Request $request): RedirectResponse
    {
        if (! $this->hasForumTables()) {
            return back()->with('error', 'Sistem laporan belum siap karena tabel database belum dimigrasi. Jalankan "php artisan migrate" atau gunakan Customer Service di dashboard.');
        }

        $data = $request->validate([
            'reporter_name' => ['required', 'string', 'min:2', 'max:80'],
            'reporter_email' => ['required', 'email', 'max:160'],
            'title' => ['required', 'string', 'min:4', 'max:160'],
            'category' => ['nullable', 'in:'.implode(',', array_keys(BugReport::CATEGORIES))],
            'description' => ['required', 'string', 'min:10', 'max:3000'],
        ]);

        $user = $request->user();
        $report = BugReport::create([
            'user_id' => $user?->id,
            'reporter_name' => trim(strip_tags($data['reporter_name'])),
            'reporter_email' => strtolower(trim($data['reporter_email'])),
            'title' => trim(strip_tags($data['title'])),
            'category' => $data['category'] ?? 'laporan_admin',
            'severity' => 'normal',
            'status' => 'open',
            'visibility' => 'private',
            'description' => trim(strip_tags($data['description'])),
        ]);

        return back()->with('status', "Pesan laporan Anda telah diterima tim Admin TipPingu (Kode: {$report->report_code}).");
    }

    public function reply(Request $request, string $code): RedirectResponse
    {
        if (! $this->hasForumTables()) {
            return redirect()->route('forum.index')
                ->with('error', 'Tabel forum belum dimigrasi.');
        }

        $report = BugReport::query()
            ->where('visibility', 'public')
            ->where('report_code', $code)
            ->firstOrFail();

        $data = $request->validate([
            'author_name' => ['required', 'string', 'min:2', 'max:80'],
            'body' => ['required', 'string', 'min:2', 'max:2000'],
        ]);

        $user = $request->user();
        $role = 'user';
        if ($user) {
            $role = $user->is_admin ? 'admin' : ($user->creator ? 'creator' : 'user');
        }

        $report->replies()->create([
            'user_id' => $user?->id,
            'author_name' => trim(strip_tags($data['author_name'])),
            'author_role' => $role,
            'body' => trim(strip_tags($data['body'])),
        ]);

        return redirect()->route('forum.index', ['report' => $report->report_code])
            ->with('status', 'Balasan Anda berhasil dikirim ke diskusi forum.');
    }

    private function hasForumTables(): bool
    {
        try {
            return Schema::hasTable('bug_reports') && Schema::hasTable('bug_report_replies');
        } catch (\Throwable) {
            return false;
        }
    }
}
