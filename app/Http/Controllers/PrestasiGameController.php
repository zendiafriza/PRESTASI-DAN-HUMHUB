<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Services\GamificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PrestasiGameController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = SparkApiController::currentUser($request);
        $questionsAll = DB::table('game_questions')->orderBy('sort_order')->get()->groupBy('session_id');
        $attemptsAll = DB::table('game_attempts as ga')
            ->join('users as u', 'u.id', '=', 'ga.user_id')
            ->select('ga.*', 'u.name as user_name', 'u.initials as user_initials', 'u.role as user_role')
            ->orderByDesc('ga.score')
            ->orderBy('ga.time_spent_sec')
            ->get()
            ->groupBy('session_id');

        $sessions = DB::table('game_sessions')
            ->where('is_active', true)
            ->orderBy('id')
            ->get()
            ->map(function ($s) use ($questionsAll, $attemptsAll, $user) {
                $qs = ($questionsAll->get($s->id) ?? collect())->map(fn ($q) => [
                    'id' => $q->id,
                    'sort_order' => (int) $q->sort_order,
                    'question' => $q->question,
                    'options' => json_decode($q->options, true) ?? [],
                    'correct_index' => (int) $q->correct_index,
                    'explanation' => $q->explanation,
                    'points' => (int) $q->points,
                ])->values();

                $atts = $attemptsAll->get($s->id) ?? collect();
                $myAtts = $atts->where('user_id', $user->id);
                $bestScore = (int) ($myAtts->max('score') ?? 0);
                $bestAcc = (int) ($myAtts->max('accuracy_pct') ?? 0);

                // Unique best per user for leaderboard
                $leaderboard = $atts->groupBy('user_id')->map(function ($rows) {
                    $top = $rows->sortByDesc('score')->first();
                    return [
                        'user_id' => $top->user_id,
                        'name' => $top->user_name,
                        'initials' => $top->user_initials ?: 'PR',
                        'score' => (int) $top->score,
                        'accuracy_pct' => (int) $top->accuracy_pct,
                        'max_streak' => (int) $top->max_streak,
                        'time_spent_sec' => (int) $top->time_spent_sec,
                    ];
                })->sortByDesc('score')->values()->take(8)->map(function ($row, $idx) use ($user) {
                    $row['rank'] = $idx + 1;
                    $row['isMe'] = (int) $row['user_id'] === (int) $user->id;
                    return $row;
                })->values();

                return [
                    'id' => $s->id,
                    'code' => $s->code,
                    'title' => $s->title,
                    'category' => $s->category,
                    'difficulty' => $s->difficulty,
                    'video_title' => $s->video_title,
                    'video_duration_sec' => (int) $s->video_duration_sec,
                    'video_url' => $s->video_url,
                    'video_chapters' => json_decode($s->video_chapters, true) ?? [],
                    'time_per_question' => (int) $s->time_per_question,
                    'xp_per_correct' => (int) $s->xp_per_correct,
                    'coin_reward' => (int) $s->coin_reward,
                    'gradient' => $s->gradient,
                    'icon' => $s->icon,
                    'description' => $s->description,
                    'questions' => $qs,
                    'plays_count' => $atts->count(),
                    'my_attempts_count' => $myAtts->count(),
                    'my_best_score' => $bestScore,
                    'my_best_accuracy' => $bestAcc,
                    'leaderboard' => $leaderboard,
                ];
            })->values();

        $myTotalPlays = DB::table('game_attempts')->where('user_id', $user->id)->count();
        $myBestOverall = (int) (DB::table('game_attempts')->where('user_id', $user->id)->max('score') ?? 0);
        $myAvgAcc = (int) round((float) (DB::table('game_attempts')->where('user_id', $user->id)->avg('accuracy_pct') ?? 0));

        return response()->json([
            'sessions' => $sessions,
            'canCreate' => $user->canManagePrestasi(),
            'stats' => [
                'totalPlays' => $myTotalPlays,
                'bestScore' => $myBestOverall,
                'avgAccuracy' => $myAvgAcc,
            ],
        ]);
    }

    public function complete(Request $request, int $id): JsonResponse
    {
        $user = SparkApiController::currentUser($request);
        $session = DB::table('game_sessions')->where('id', $id)->first();
        if (! $session) {
            return response()->json(['message' => 'Sesi game tidak ditemukan.'], 404);
        }

        $data = $request->validate([
            'video_completed' => 'nullable|boolean',
            'answers' => 'required|array',
            'time_spent_sec' => 'nullable|integer|min:1|max:3600',
            'client_score' => 'nullable|integer|min:0|max:20000',
            'max_streak' => 'nullable|integer|min:0|max:50',
        ]);

        $questions = DB::table('game_questions')->where('session_id', $id)->orderBy('sort_order')->get();
        $totalQ = $questions->count();
        $correct = 0;
        $serverStreak = 0;
        $bestStreak = 0;
        $baseScore = 0;

        foreach ($questions as $idx => $q) {
            $chosen = $data['answers'][$idx] ?? null;
            if ($chosen !== null && (int) $chosen === (int) $q->correct_index) {
                $correct++;
                $serverStreak++;
                $bestStreak = max($bestStreak, $serverStreak);
                $mult = min(2.5, 1 + ($serverStreak - 1) * 0.25);
                $baseScore += (int) round((int) $q->points * $mult);
            } else {
                $serverStreak = 0;
            }
        }

        $accuracy = $totalQ > 0 ? (int) round(($correct / $totalQ) * 100) : 0;
        $finalScore = max($baseScore, min((int) ($data['client_score'] ?? 0), $baseScore + $totalQ * 500));
        $timeSpent = (int) ($data['time_spent_sec'] ?? 45);
        $videoDone = (bool) ($data['video_completed'] ?? true);

        $xpEarned = $correct * (int) $session->xp_per_correct + ($videoDone ? 20 : 0) + ($accuracy === 100 ? 40 : 0);
        $coinsEarned = (int) round((int) $session->coin_reward * max(0.3, $accuracy / 100)) + ($videoDone ? 5 : 0);

        DB::table('game_attempts')->insert([
            'session_id' => $id,
            'user_id' => $user->id,
            'video_completed' => $videoDone,
            'score' => $finalScore,
            'correct_count' => $correct,
            'total_questions' => $totalQ,
            'max_streak' => max($bestStreak, (int) ($data['max_streak'] ?? 0)),
            'accuracy_pct' => $accuracy,
            'time_spent_sec' => $timeSpent,
            'xp_earned' => $xpEarned,
            'coins_earned' => $coinsEarned,
            'completed_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Award real XP/Coins/Streak/Quests ONLY if not public (or award to everyone who plays!)
        $award = GamificationService::award(
            $user,
            $xpEarned,
            $coinsEarned,
            'game',
            "Selesai Video & Game: {$session->title} (Skor {$finalScore}, {$accuracy}%)",
            $accuracy >= 60 ? 'quiz' : null
        );
        AuditLog::record($user, 'PRESTASI', "Menyelesaikan Video & Game '{$session->code}' (skor {$finalScore}, akurasi {$accuracy}%, +{$xpEarned} XP).");

        // Compute rank
        $rank = DB::table('game_attempts')
            ->where('session_id', $id)
            ->select('user_id', DB::raw('MAX(score) as best'))
            ->groupBy('user_id')
            ->having('best', '>', $finalScore)
            ->get()
            ->count() + 1;

        return response()->json([
            'ok' => true,
            'result' => [
                'score' => $finalScore,
                'correct' => $correct,
                'total' => $totalQ,
                'accuracy' => $accuracy,
                'maxStreak' => max($bestStreak, (int) ($data['max_streak'] ?? 0)),
                'xpEarned' => $xpEarned,
                'coinsEarned' => $coinsEarned,
                'rank' => $rank,
            ],
            'award' => $award,
            'gamification' => GamificationService::payload($user),
        ], 201);
    }

    public function storeSession(Request $request): JsonResponse
    {
        $user = SparkApiController::currentUser($request);
        if (! $user->canManagePrestasi()) {
            return response()->json(['message' => 'Hanya Admin PRESTASI yang dapat membuat sesi game baru.'], 403);
        }
        $data = $request->validate([
            'title' => 'required|string|max:160',
            'category' => 'required|string|max:64',
            'difficulty' => 'required|in:Mudah,Menengah,Menantang',
            'video_title' => 'required|string|max:160',
            'time_per_question' => 'nullable|integer|min:10|max:60',
            'description' => 'nullable|string|max:500',
            'q1' => 'required|string',
            'q1_opts' => 'required|array|min:4',
            'q1_ans' => 'required|integer|min:0|max:3',
        ]);

        $code = 'PLAY-' . strtoupper(Str::random(5));
        $sid = DB::table('game_sessions')->insertGetId([
            'code' => $code,
            'title' => $data['title'],
            'category' => $data['category'],
            'difficulty' => $data['difficulty'],
            'video_title' => $data['video_title'],
            'video_duration_sec' => 24,
            'video_chapters' => json_encode([
                ['time_sec' => 0, 'emoji' => '🎬', 'title' => 'Pengantar Sesi', 'subtitle' => ($data['description'] ?? null) ?: $data['video_title'], 'key_point' => 'Simak poin inti sebelum bermain'],
                ['time_sec' => 12, 'emoji' => '🎯', 'title' => 'Siap Main Quizizz Game', 'subtitle' => 'Jawab cepat dan tepat untuk mengumpulkan streak bonus & XP maksimal!', 'key_point' => 'Gunakan power-up 50:50, +10 Dtk, dan 2× Poin'],
            ]),
            'time_per_question' => (int) ($data['time_per_question'] ?? 20),
            'xp_per_correct' => 25,
            'coin_reward' => 30,
            'gradient' => 'linear-gradient(135deg,#0F5FA6 0%,#7C3AED 100%)',
            'icon' => '🎮',
            'description' => ($data['description'] ?? null) ?: 'Sesi Video & Kuis Game interaktif baru.',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('game_questions')->insert([
            'session_id' => $sid,
            'sort_order' => 1,
            'question' => $data['q1'],
            'options' => json_encode(array_values(array_slice($data['q1_opts'], 0, 4))),
            'correct_index' => (int) $data['q1_ans'],
            'explanation' => 'Jawaban benar telah diverifikasi oleh pengelola kursus.',
            'points' => 1000,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        AuditLog::record($user, 'PRESTASI', "Membuat sesi Video & Game baru: {$data['title']} ({$code}).");
        return response()->json(['ok' => true, 'id' => $sid, 'code' => $code], 201);
    }
}
