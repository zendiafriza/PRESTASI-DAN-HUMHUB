<?php

namespace App\Http\Controllers;

use App\Services\AiChatbotService;
use App\Services\AppSite;
use App\Services\DatabaseOrganizerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class AiAssistantController extends Controller
{
    public function __construct(
        private AiChatbotService $chatbot,
        private DatabaseOrganizerService $dbOrganizer
    ) {
    }

    private function isSiteAdmin(Request $request): bool
    {
        $user = SparkApiController::currentUser($request);
        $site = AppSite::current($request);
        return $site === 'humhub' ? $user->canManageHumhub() : $user->canManagePrestasi();
    }

    public function history(Request $request): JsonResponse
    {
        $user = SparkApiController::currentUser($request);
        $site = AppSite::current($request);
        $isAdmin = $this->isSiteAdmin($request);

        $messages = [];
        if (Schema::hasTable('ai_chat_messages')) {
            $messages = DB::table('ai_chat_messages')
                ->where('user_id', $user->id)
                ->where('site', $site)
                ->orderByDesc('id')
                ->limit(40)
                ->get()
                ->reverse()
                ->values()
                ->map(fn ($m) => [
                    'id' => $m->id,
                    'role' => $m->role,
                    'message' => $m->message,
                    'intent' => $m->intent,
                    'actions' => $m->actions_json ? (json_decode($m->actions_json, true) ?? []) : [],
                    'at' => $m->created_at ? date('H:i', strtotime($m->created_at)) : '',
                ])
                ->all();
        }

        return response()->json([
            'site' => $site,
            'isAdmin' => $isAdmin,
            'roleLabel' => $user->roleLabel(),
            'userName' => $user->name,
            'geminiEnabled' => filled(config('services.gemini.api_key')),
            'messages' => $messages,
            'suggestions' => $this->chatbot->defaultSuggestions($site, $user),
        ]);
    }

    public function chat(Request $request): JsonResponse
    {
        $user = SparkApiController::currentUser($request);
        $site = AppSite::current($request);
        $data = $request->validate([
            'message' => 'required|string|min:1|max:600',
        ]);

        $msgText = trim($data['message']);
        $locale = $request->session()->get('locale', $user->preferred_lang ?? 'id');

        if (Schema::hasTable('ai_chat_messages')) {
            DB::table('ai_chat_messages')->insert([
                'user_id' => $user->id,
                'site' => $site,
                'role' => 'user',
                'message' => $msgText,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $response = $this->chatbot->reply($msgText, $site, $user, $locale);

        $botId = null;
        if (Schema::hasTable('ai_chat_messages')) {
            $botId = DB::table('ai_chat_messages')->insertGetId([
                'user_id' => $user->id,
                'site' => $site,
                'role' => 'assistant',
                'message' => $response['reply'],
                'intent' => $response['intent'] ?? null,
                'actions_json' => json_encode($response['actions'] ?? []),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        return response()->json([
            'ok' => true,
            'id' => $botId,
            'role' => 'assistant',
            'message' => $response['reply'],
            'intent' => $response['intent'] ?? null,
            'actions' => $response['actions'] ?? [],
            'suggestions' => $response['suggestions'] ?? [],
            'at' => now()->format('H:i'),
        ]);
    }

    public function clearHistory(Request $request): JsonResponse
    {
        $user = SparkApiController::currentUser($request);
        $site = AppSite::current($request);
        if (Schema::hasTable('ai_chat_messages')) {
            DB::table('ai_chat_messages')
                ->where('user_id', $user->id)
                ->where('site', $site)
                ->delete();
        }
        return response()->json(['ok' => true]);
    }

    public function dbHealth(Request $request): JsonResponse
    {
        if (! $this->isSiteAdmin($request)) {
            return response()->json([
                'message' => 'Akses ditolak. Fitur perapihan database hanya untuk Administrator.',
            ], 403);
        }
        return response()->json($this->dbOrganizer->healthReport());
    }

    public function dbCleanup(Request $request): JsonResponse
    {
        if (! $this->isSiteAdmin($request)) {
            return response()->json([
                'message' => 'Akses ditolak. Fitur pembersihan database hanya untuk Administrator.',
            ], 403);
        }

        $data = $request->validate([
            'action' => ['required', 'string', Rule::in(DatabaseOrganizerService::ALLOWED_ACTIONS)],
            'days' => 'nullable|integer|min:7|max:365',
        ]);

        $user = SparkApiController::currentUser($request);
        $site = AppSite::current($request);
        $result = $this->dbOrganizer->executeCleanup($data['action'], $user, $site, [
            'days' => $data['days'] ?? 30,
        ]);

        // Also record the cleanup summary inside the admin's chat timeline
        if (Schema::hasTable('ai_chat_messages')) {
            $health = $result['health'];
            $chatText = "✅ **Database Berhasil Dirapikan!**\n{$result['summary']}\n• **Skor Kerapihan Sekarang:** `{$health['score']}/100` ({$health['status']})";
            DB::table('ai_chat_messages')->insert([
                'user_id' => $user->id,
                'site' => $site,
                'role' => 'assistant',
                'message' => $chatText,
                'intent' => 'db_cleanup_done',
                'actions_json' => json_encode([['type' => 'db_panel', 'label' => '🛠️ Lihat Laporan DB', 'target' => 'db']]),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        return response()->json($result);
    }
}
