<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Services\GamificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class GamificationController extends Controller
{
    public function status(Request $request): JsonResponse
    {
        $user = SparkApiController::currentUser($request);
        return response()->json(GamificationService::payload($user));
    }

    public function dailyCheckIn(Request $request): JsonResponse
    {
        $user = SparkApiController::currentUser($request);
        $profile = GamificationService::ensureProfile($user);
        $today = now()->toDateString();

        if ($profile->daily_checked_in_date === $today) {
            return response()->json(['message' => 'Anda sudah melakukan check-in harian hari ini.'], 422);
        }

        $yesterday = now()->subDay()->toDateString();
        $newStreak = ($profile->last_activity_date === $yesterday || $profile->daily_checked_in_date === $yesterday)
            ? (int) $profile->streak_days + 1
            : 1;
        $bonusXp = $newStreak % 7 === 0 ? 50 : 0;

        DB::table('gamification_profiles')->where('user_id', $user->id)->update([
            'daily_checked_in_date' => $today,
            'streak_days' => $newStreak,
            'best_streak' => max((int) $profile->best_streak, $newStreak),
            'last_activity_date' => $today,
            'updated_at' => now(),
        ]);

        $res = GamificationService::award(
            $user,
            25 + $bonusXp,
            10 + ($bonusXp ? 20 : 0),
            'checkin',
            $bonusXp ? "Check-in harian + bonus streak {$newStreak} hari!" : "Check-in belajar harian (Streak {$newStreak} hari)",
            'checkin'
        );
        AuditLog::record($user, 'PRESTASI', "Check-in harian gamifikasi (streak {$newStreak} hari, +{$res['xpAwarded']} XP).");

        return response()->json(['ok' => true, 'award' => $res, 'gamification' => GamificationService::payload($user)]);
    }

    public function claimQuest(Request $request, int $id): JsonResponse
    {
        $user = SparkApiController::currentUser($request);
        $quest = DB::table('gamification_quests')->where('id', $id)->first();
        if (! $quest) {
            return response()->json(['message' => 'Misi tidak ditemukan.'], 404);
        }

        $period = $quest->quest_type === 'harian' ? now()->toDateString() : now()->startOfWeek()->toDateString();
        $uq = DB::table('user_quests')->where('user_id', $user->id)->where('quest_id', $id)->first();
        if (! $uq || $uq->period_date !== $period || ! $uq->completed) {
            return response()->json(['message' => 'Misi belum selesai.'], 422);
        }
        if ($uq->claimed) {
            return response()->json(['message' => 'Hadiah misi sudah diklaim.'], 422);
        }

        DB::table('user_quests')->where('id', $uq->id)->update(['claimed' => true, 'updated_at' => now()]);
        $res = GamificationService::award(
            $user,
            (int) $quest->xp_reward,
            (int) $quest->coin_reward,
            'quest',
            "Klaim misi: {$quest->title}"
        );
        AuditLog::record($user, 'PRESTASI', "Mengklaim misi '{$quest->title}' (+{$quest->xp_reward} XP, +{$quest->coin_reward} koin).");

        return response()->json(['ok' => true, 'award' => $res, 'gamification' => GamificationService::payload($user)]);
    }

    public function redeemReward(Request $request, int $id): JsonResponse
    {
        $user = SparkApiController::currentUser($request);
        $reward = DB::table('gamification_rewards')->where('id', $id)->first();
        if (! $reward) {
            return response()->json(['message' => 'Reward tidak ditemukan.'], 404);
        }

        $already = DB::table('user_rewards')->where('user_id', $user->id)->where('reward_id', $id)->exists();
        if ($already) {
            return response()->json(['message' => 'Reward ini sudah pernah Anda tukarkan.'], 422);
        }

        $profile = GamificationService::ensureProfile($user);
        if ((int) $profile->coins < (int) $reward->cost_coins) {
            return response()->json(['message' => 'Koin belajar belum mencukupi untuk reward ini.'], 422);
        }
        if ((int) $reward->stock <= 0) {
            return response()->json(['message' => 'Stok reward sedang habis.'], 422);
        }

        DB::table('gamification_profiles')->where('user_id', $user->id)->decrement('coins', (int) $reward->cost_coins);
        DB::table('gamification_rewards')->where('id', $id)->decrement('stock', 1);
        DB::table('user_rewards')->insert([
            'user_id' => $user->id,
            'reward_id' => $id,
            'redeemed_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        if ($reward->unlock_title) {
            DB::table('gamification_profiles')->where('user_id', $user->id)->update([
                'equipped_title' => $reward->unlock_title,
                'updated_at' => now(),
            ]);
        }

        DB::table('gamification_xp_logs')->insert([
            'user_id' => $user->id,
            'xp_amount' => 0,
            'coin_amount' => -(int) $reward->cost_coins,
            'source' => 'reward',
            'description' => "Menukar reward: {$reward->name}",
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $unlocked = GamificationService::checkBadges($user);
        AuditLog::record($user, 'PRESTASI', "Menukar koin untuk reward '{$reward->name}'.");

        return response()->json(['ok' => true, 'unlockedBadges' => $unlocked, 'gamification' => GamificationService::payload($user)]);
    }

    public function equipTitle(Request $request): JsonResponse
    {
        $user = SparkApiController::currentUser($request);
        $title = trim((string) $request->validate(['title' => 'required|string|max:80'])['title']);
        DB::table('gamification_profiles')->where('user_id', $user->id)->update([
            'equipped_title' => $title,
            'updated_at' => now(),
        ]);
        return response()->json(['ok' => true, 'gamification' => GamificationService::payload($user)]);
    }
}
