<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\SupportMessage;
use App\Models\SupportTicket;
use App\Rules\TurnstileRule;
use App\Services\Media\MediaUploadService;
use App\Services\Media\VideoLinkService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SupportController
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $status = $request->validate([
            'status' => ['nullable', 'in:open,in_progress,resolved,closed'],
        ])['status'] ?? null;

        $tickets = SupportTicket::with([
            'latestMessage.mediaAsset',
            'latestMessage.sender:id,name',
        ])
            ->where('user_id', $user->id)
            ->when($status, fn ($q, $s) => $q->where('status', $s))
            ->withCount([
                'messages as unread_count' => fn ($q) => $q
                    ->where('sender_role', 'admin')
                    ->whereNull('read_at'),
            ])
            ->orderByDesc('last_message_at')
            ->orderByDesc('id')
            ->paginate(20);

        return response()->json($tickets)->header('Cache-Control', 'no-store, private');
    }

    public function store(
        Request $request,
        VideoLinkService $videoLinks,
        MediaUploadService $mediaUploads,
    ): JsonResponse {
        $maxMediaKb = $mediaUploads->maxKilobytes();
        $data = $request->validate([
            'subject' => ['required', 'string', 'min:3', 'max:150'],
            'category' => ['nullable', 'in:'.implode(',', SupportTicket::CATEGORIES)],
            'priority' => ['nullable', 'in:'.implode(',', SupportTicket::PRIORITIES)],
            'message_type' => ['required', 'in:text,video_link,voice_note,audio'],
            'body' => ['nullable', 'string', 'max:2000', 'required_if:message_type,text'],
            'video_url' => ['nullable', 'string', 'max:500', 'required_if:message_type,video_link'],
            'audio_file' => ['nullable', 'file', "max:{$maxMediaKb}", 'required_if:message_type,voice_note,audio'],
            'duration_seconds' => ['nullable', 'integer', 'min:0', 'max:3600'],
            'cf-turnstile-response' => [new TurnstileRule($request->ip(), 'support_ticket')],
        ], [
            'body.required_if' => 'Tuliskan pesan Anda terlebih dahulu.',
            'video_url.required_if' => 'Masukkan link video terlebih dahulu.',
            'audio_file.required_if' => 'Pilih atau rekam file audio/voice note terlebih dahulu.',
        ]);

        $user = $request->user();
        $prepared = $this->prepareMessagePayload($request, $data, $videoLinks, $mediaUploads, (int) $user->id);

        [$ticket, $message] = DB::transaction(function () use ($user, $data, $prepared): array {
            $ticket = SupportTicket::create([
                'user_id' => $user->id,
                'subject' => trim(strip_tags($data['subject'])),
                'category' => $data['category'] ?? 'umum',
                'priority' => $data['priority'] ?? 'normal',
                'status' => 'open',
                'last_message_at' => now(),
            ]);

            $message = $ticket->messages()->create([
                'sender_user_id' => $user->id,
                'sender_role' => 'user',
                'message_type' => $prepared['message_type'],
                'body' => $prepared['body'],
                'video_url' => $prepared['video_url'],
                'video_provider' => $prepared['video_provider'],
                'video_embed_url' => $prepared['video_embed_url'],
                'media_asset_id' => $prepared['media_asset']?->id,
            ]);

            if ($prepared['media_asset'] !== null) {
                $prepared['media_asset']->update([
                    'owner_type' => 'support_message',
                    'owner_id' => $message->id,
                ]);
            }

            return [$ticket, $message];
        });

        return response()->json([
            'message' => 'Tiket Customer Service berhasil dibuat.',
            'ticket' => $ticket->load('latestMessage'),
            'initial_message' => $message->load(['mediaAsset', 'sender:id,name'])->toFormattedArray(),
        ], 201);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        $ticket = SupportTicket::with([
            'user:id,name,email',
            'messages.sender:id,name',
            'messages.mediaAsset',
        ])->findOrFail($id);

        $isOwner = (int) $ticket->user_id === (int) $user->id;
        $isAdmin = (bool) $user->is_admin;
        abort_unless($isOwner || $isAdmin, 403, 'Anda tidak memiliki akses ke tiket ini.');

        // Mark opposite party messages as read
        $otherRole = ($isAdmin && ! $isOwner) ? 'user' : 'admin';
        $ticket->messages()
            ->where('sender_role', $otherRole)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        $ticket->load(['messages.sender:id,name', 'messages.mediaAsset']);

        return response()->json([
            'ticket' => [
                'id' => $ticket->id,
                'ticket_code' => $ticket->ticket_code,
                'user_id' => $ticket->user_id,
                'user_name' => $ticket->user?->name,
                'user_email' => $isAdmin ? $ticket->user?->email : null,
                'subject' => $ticket->subject,
                'category' => $ticket->category,
                'status' => $ticket->status,
                'priority' => $ticket->priority,
                'last_message_at' => $ticket->last_message_at?->toIso8601String(),
                'created_at' => $ticket->created_at?->toIso8601String(),
            ],
            'messages' => $ticket->messages->map(fn (SupportMessage $m) => $m->toFormattedArray())->values(),
        ])->header('Cache-Control', 'no-store, private');
    }

    public function reply(
        Request $request,
        int $id,
        VideoLinkService $videoLinks,
        MediaUploadService $mediaUploads,
    ): JsonResponse {
        $user = $request->user();
        $ticket = SupportTicket::findOrFail($id);

        $isOwner = (int) $ticket->user_id === (int) $user->id;
        $isAdmin = (bool) $user->is_admin;
        abort_unless($isOwner || $isAdmin, 403, 'Anda tidak memiliki akses untuk membalas tiket ini.');

        if ($ticket->status === 'closed' && ! $isAdmin) {
            return response()->json(['message' => 'Tiket ini sudah ditutup. Silakan buat tiket baru jika masih butuh bantuan.'], 409);
        }

        $maxMediaKb = $mediaUploads->maxKilobytes();
        $data = $request->validate([
            'message_type' => ['required', 'in:text,video_link,voice_note,audio'],
            'body' => ['nullable', 'string', 'max:2000', 'required_if:message_type,text'],
            'video_url' => ['nullable', 'string', 'max:500', 'required_if:message_type,video_link'],
            'audio_file' => ['nullable', 'file', "max:{$maxMediaKb}", 'required_if:message_type,voice_note,audio'],
            'duration_seconds' => ['nullable', 'integer', 'min:0', 'max:3600'],
        ], [
            'body.required_if' => 'Tuliskan pesan Anda terlebih dahulu.',
            'video_url.required_if' => 'Masukkan link video terlebih dahulu.',
            'audio_file.required_if' => 'Pilih atau rekam file audio/voice note terlebih dahulu.',
        ]);

        $senderRole = ($isAdmin && ! $isOwner) ? 'admin' : 'user';
        $prepared = $this->prepareMessagePayload($request, $data, $videoLinks, $mediaUploads, (int) $user->id);

        $message = DB::transaction(function () use ($ticket, $user, $senderRole, $prepared): SupportMessage {
            $message = $ticket->messages()->create([
                'sender_user_id' => $user->id,
                'sender_role' => $senderRole,
                'message_type' => $prepared['message_type'],
                'body' => $prepared['body'],
                'video_url' => $prepared['video_url'],
                'video_provider' => $prepared['video_provider'],
                'video_embed_url' => $prepared['video_embed_url'],
                'media_asset_id' => $prepared['media_asset']?->id,
            ]);

            if ($prepared['media_asset'] !== null) {
                $prepared['media_asset']->update([
                    'owner_type' => 'support_message',
                    'owner_id' => $message->id,
                ]);
            }

            $updates = ['last_message_at' => now()];
            if ($senderRole === 'admin' && $ticket->status === 'open') {
                $updates['status'] = 'in_progress';
                $updates['assigned_admin_id'] = $user->id;
            } elseif ($senderRole === 'user' && $ticket->status === 'resolved') {
                $updates['status'] = 'open';
            }
            $ticket->update($updates);

            return $message;
        });

        return response()->json([
            'message' => 'Pesan berhasil dikirim.',
            'data' => $message->load(['mediaAsset', 'sender:id,name'])->toFormattedArray(),
            'ticket_status' => $ticket->fresh()->status,
        ], 201);
    }

    public function adminIndex(Request $request): JsonResponse
    {
        abort_unless((bool) $request->user()?->is_admin, 403, 'Akses khusus admin.');

        $f = $request->validate([
            'status' => ['nullable', 'in:open,in_progress,resolved,closed'],
            'category' => ['nullable', 'in:'.implode(',', SupportTicket::CATEGORIES)],
        ]);

        $tickets = SupportTicket::with([
            'user:id,name,email',
            'latestMessage.mediaAsset',
        ])
            ->when($f['status'] ?? null, fn ($q, $s) => $q->where('status', $s))
            ->when($f['category'] ?? null, fn ($q, $c) => $q->where('category', $c))
            ->withCount([
                'messages as unread_count' => fn ($q) => $q
                    ->where('sender_role', 'user')
                    ->whereNull('read_at'),
            ])
            ->orderByDesc('last_message_at')
            ->orderByDesc('id')
            ->paginate(25);

        return response()->json($tickets)->header('Cache-Control', 'no-store, private');
    }

    public function adminUpdateStatus(Request $request, int $id): JsonResponse
    {
        abort_unless((bool) $request->user()?->is_admin, 403, 'Akses khusus admin.');

        $data = $request->validate([
            'status' => ['required', 'in:'.implode(',', SupportTicket::STATUSES)],
            'priority' => ['nullable', 'in:'.implode(',', SupportTicket::PRIORITIES)],
        ]);

        $ticket = SupportTicket::findOrFail($id);
        $ticket->update([
            'status' => $data['status'],
            'priority' => $data['priority'] ?? $ticket->priority,
            'assigned_admin_id' => $ticket->assigned_admin_id ?? $request->user()->id,
            'closed_at' => $data['status'] === 'closed' ? now() : null,
        ]);

        return response()->json([
            'message' => 'Status tiket berhasil diperbarui.',
            'ticket' => $ticket->fresh(),
        ]);
    }

    /**
     * @return array{message_type: string, body: ?string, video_url: ?string, video_provider: ?string, video_embed_url: ?string, media_asset: ?\App\Models\MediaAsset}
     */
    private function prepareMessagePayload(
        Request $request,
        array $data,
        VideoLinkService $videoLinks,
        MediaUploadService $mediaUploads,
        int $userId,
    ): array {
        $type = $data['message_type'];
        $body = isset($data['body']) ? trim(strip_tags((string) $data['body'])) : null;
        if ($body === '') {
            $body = null;
        }

        $videoInfo = null;
        if ($type === 'video_link') {
            try {
                $videoInfo = $videoLinks->parse((string) ($data['video_url'] ?? ''));
            } catch (\InvalidArgumentException $e) {
                abort(422, $e->getMessage());
            }
        }

        $mediaAsset = null;
        if (in_array($type, ['voice_note', 'audio'], true)) {
            $file = $request->file('audio_file');
            if ($file === null) {
                abort(422, 'File audio atau rekaman suara wajib dilampirkan.');
            }
            try {
                $duration = isset($data['duration_seconds']) ? (int) $data['duration_seconds'] : null;
                $mediaAsset = $mediaUploads->storeAudio(
                    file: $file,
                    kind: $type,
                    uploadedByUserId: $userId,
                    creatorId: null,
                    durationSeconds: $duration,
                );
            } catch (\InvalidArgumentException $e) {
                abort(422, $e->getMessage());
            }
        }

        return [
            'message_type' => $type,
            'body' => $body,
            'video_url' => $videoInfo['url'] ?? null,
            'video_provider' => $videoInfo['provider'] ?? null,
            'video_embed_url' => $videoInfo['embed_url'] ?? null,
            'media_asset' => $mediaAsset,
        ];
    }
}
