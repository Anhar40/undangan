<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\ChatSession;
use App\Services\Chat\ChatService;
use App\Support\ChatSettings;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ChatController extends Controller
{
    public function message(Request $request, ChatService $service): JsonResponse
    {
        abort_unless(ChatSettings::enabled(), 404);

        $data = $request->validate([
            'session' => ['required', 'uuid'],
            'message' => ['required', 'string', 'max:500'],
            // Honeypot: a real visitor never sees or fills this field. A bot
            // that fills it gets a normal-looking reply instead of a hint.
            'website' => ['nullable', 'string', 'max:255'],
        ], [
            'session.required' => 'Sesi chat tidak valid.',
            'session.uuid' => 'Sesi chat tidak valid.',
            'message.required' => 'Tulis pertanyaan Anda terlebih dahulu.',
            'message.max' => 'Pesan maksimal 500 karakter.',
        ]);

        $session = ChatSession::forVisitor(
            (string) $data['session'],
            $this->ipHash($request),
            $request->userAgent(),
        );

        if (trim((string) ($data['website'] ?? '')) !== '') {
            return response()->json(['reply' => $service->limitMessage(), 'session' => $session->uuid]);
        }

        $reply = $service->reply($session, (string) $data['message']);

        return response()->json([
            'reply' => $reply->content,
            'session' => $session->uuid,
        ]);
    }

    /** Raw visitor IPs are never stored, only a keyed hash. */
    private function ipHash(Request $request): string
    {
        return hash('sha256', (string) $request->ip().'|'.(string) config('app.key'));
    }
}
