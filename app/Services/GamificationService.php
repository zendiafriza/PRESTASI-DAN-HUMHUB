<?php

namespace App\Services;

use App\Models\CourseEnrollment;
use App\Models\User;
use App\Models\WebinarRegistration;
use Illuminate\Support\Facades\DB;

class GamificationService
{
    public static function levelThresholds(): array
    {
        return [
            1 => ['xp' => 0,    'title' => 'Pemula'],
            2 => ['xp' => 150,  'title' => 'Penjelajah'],
            3 => ['xp' => 350,  'title' => 'Pelajar Aktif'],
            4 => ['xp' => 650,  'title' => 'Praktisi Muda'],
            5 => ['xp' => 1050, 'title' => 'Praktisi'],
            6 => ['xp' => 1550, 'title' => 'Spesialis'],
            7 => ['xp' => 2200, 'title' => 'Ahli'],
            8 => ['xp' => 3000, 'title' => 'Mentor'],
            9 => ['xp' => 4000, 'title' => 'Juara PRESTASI'],
            10 => ['xp' => 5200, 'title' => 'Legenda Belajar'],
        ];
    }

    public static function levelInfo(int $xp): array
    {
        $levels = self::levelThresholds();
        $cur = 1;
        foreach ($levels as $lvl => $meta) {
            if ($xp >= $meta['xp']) {
                $cur = $lvl;
            }
        }
        $nextLvl = min(10, $cur + 1);
        $curMin = $levels[$cur]['xp'];
        $nextMin = $levels[$nextLvl]['xp'];
        $span = max(1, $nextMin - $curMin);
        $pct = $cur >= 10 ? 100 : (int) min(100, max(0, round((($xp - $curMin) / $span) * 100)));

        return [
            'level' => $cur,
            'title' => $levels[$cur]['title'],
            'nextLevel' => $nextLvl,
            'nextTitle' => $levels[$nextLvl]['title'],
            'currentMinXp' => $curMin,
            'nextLevelXp' => $nextMin,
            'xpToNext' => max(0, $nextMin - $xp),
            'progressPct' => $pct,
        ];
    }

    public static function ensureProfile(User $user): object
    {
        $profile = DB::table('gamification_profiles')->where('user_id', $user->id)->first();
        if (! $profile) {
            DB::table('gamification_profiles')->insert([
                'user_id' => $user->id,
                'xp' => 0,
                'coins' => 20,
                'level' => 1,
                'streak_days' => 0,
                'best_streak' => 0,
                'equipped_title' => 'Pemula',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $profile = DB::table('gamification_profiles')->where('user_id', $user->id)->first();
        }
        return $profile;
    }

    public static function award(User $user, int $xp, int $coins, string $source, string $description, ?string $questAction = null): array
    {
        $profile = self::ensureProfile($user);
        $today = now()->toDateString();
        $yesterday = now()->subDay()->toDateString();

        $streak = (int) $profile->streak_days;
        if ($profile->last_activity_date === $today) {
            // keep streak
        } elseif ($profile->last_activity_date === $yesterday) {
            $streak = max(1, $streak + 1);
        } else {
            $streak = 1;
        }
        $bestStreak = max((int) $profile->best_streak, $streak);

        $newXp = max(0, (int) $profile->xp + $xp);
        $newCoins = max(0, (int) $profile->coins + $coins);
        $lvl = self::levelInfo($newXp)['level'];
        $leveledUp = $lvl > (int) $profile->level;

        DB::table('gamification_profiles')->where('user_id', $user->id)->update([
            'xp' => $newXp,
            'coins' => $newCoins,
            'level' => $lvl,
            'streak_days' => $streak,
            'best_streak' => $bestStreak,
            'last_activity_date' => $today,
            'updated_at' => now(),
        ]);

        if ($xp !== 0 || $coins !== 0) {
            DB::table('gamification_xp_logs')->insert([
                'user_id' => $user->id,
                'xp_amount' => $xp,
                'coin_amount' => $coins,
                'source' => $source,
                'description' => $description,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        if ($questAction) {
            self::advanceQuest($user, $questAction, 1);
        }

        $unlocked = self::checkBadges($user);

        return [
            'xpAwarded' => $xp,
            'coinsAwarded' => $coins,
            'xp' => $newXp,
            'coins' => $newCoins,
            'level' => $lvl,
            'leveledUp' => $leveledUp,
            'streakDays' => $streak,
            'unlockedBadges' => $unlocked,
        ];
    }

    public static function advanceQuest(User $user, string $actionKey, int $step = 1): void
    {
        $today = now()->toDateString();
        $quests = DB::table('gamification_quests')->where('action_key', $actionKey)->get();
        foreach ($quests as $q) {
            $period = $q->quest_type === 'harian' ? $today : now()->startOfWeek()->toDateString();
            $uq = DB::table('user_quests')->where('user_id', $user->id)->where('quest_id', $q->id)->first();
            if (! $uq) {
                $prog = min((int) $q->target_count, $step);
                DB::table('user_quests')->insert([
                    'user_id' => $user->id,
                    'quest_id' => $q->id,
                    'progress' => $prog,
                    'completed' => $prog >= (int) $q->target_count,
                    'claimed' => false,
                    'period_date' => $period,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            } elseif ($uq->period_date !== $period) {
                $prog = min((int) $q->target_count, $step);
                DB::table('user_quests')->where('id', $uq->id)->update([
                    'progress' => $prog,
                    'completed' => $prog >= (int) $q->target_count,
                    'claimed' => false,
                    'period_date' => $period,
                    'updated_at' => now(),
                ]);
            } elseif (! $uq->completed) {
                $prog = min((int) $q->target_count, (int) $uq->progress + $step);
                DB::table('user_quests')->where('id', $uq->id)->update([
                    'progress' => $prog,
                    'completed' => $prog >= (int) $q->target_count,
                    'updated_at' => now(),
                ]);
            }
        }
    }

    public static function checkBadges(User $user): array
    {
        $profile = self::ensureProfile($user);
        $owned = DB::table('user_badges')->where('user_id', $user->id)->pluck('badge_id')->all();
        $badges = DB::table('gamification_badges')->get();

        $enrollments = CourseEnrollment::where('user_id', $user->id)->get();
        $modulesDone = $enrollments->sum(fn ($e) => count($e->completed_module_ids ?? []));
        $quizzesPassed = $enrollments->where('quiz_passed', true)->count();
        $perfectCount = $enrollments->where('quiz_score', 100)->count();
        $webinarsCount = WebinarRegistration::where('user_id', $user->id)->count();
        $rewardsCount = DB::table('user_rewards')->where('user_id', $user->id)->count();

        $unlocked = [];
        foreach ($badges as $b) {
            if (in_array($b->id, $owned, true)) {
                continue;
            }
            $val = match ($b->criteria_type) {
                'xp' => (int) $profile->xp,
                'modules' => (int) $modulesDone,
                'quizzes', 'certs' => (int) $quizzesPassed,
                'perfect' => (int) $perfectCount,
                'streak' => (int) max($profile->streak_days, $profile->best_streak),
                'webinars' => (int) $webinarsCount,
                'rewards' => (int) $rewardsCount,
                default => 0,
            };
            if ($val >= (int) $b->criteria_value) {
                DB::table('user_badges')->insert([
                    'user_id' => $user->id,
                    'badge_id' => $b->id,
                    'unlocked_at' => now(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                DB::table('gamification_profiles')->where('user_id', $user->id)->increment('xp', (int) $b->xp_reward);
                DB::table('gamification_xp_logs')->insert([
                    'user_id' => $user->id,
                    'xp_amount' => (int) $b->xp_reward,
                    'coin_amount' => 10,
                    'source' => 'badge',
                    'description' => "Lencana terbuka: {$b->name} (+{$b->xp_reward} XP)",
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                DB::table('gamification_profiles')->where('user_id', $user->id)->increment('coins', 10);
                $unlocked[] = ['name' => $b->name, 'icon' => $b->icon, 'xp' => (int) $b->xp_reward];
            }
        }
        return $unlocked;
    }

    public static function payload(User $user): array
    {
        $profile = self::ensureProfile($user);
        $lvlInfo = self::levelInfo((int) $profile->xp);
        $today = now()->toDateString();
        $weekStart = now()->startOfWeek()->toDateString();

        $ownedBadges = DB::table('user_badges')->where('user_id', $user->id)->get()->keyBy('badge_id');
        $badges = DB::table('gamification_badges')->orderBy('id')->get()->map(function ($b) use ($ownedBadges) {
            $ub = $ownedBadges->get($b->id);
            return [
                'id' => $b->id,
                'code' => $b->code,
                'name' => $b->name,
                'description' => $b->description,
                'icon' => $b->icon,
                'color' => $b->color,
                'category' => $b->category,
                'xpReward' => (int) $b->xp_reward,
                'unlocked' => $ub !== null,
                'unlockedAt' => $ub?->unlocked_at ? date('d M Y', strtotime($ub->unlocked_at)) : null,
            ];
        })->values();

        $userQuests = DB::table('user_quests')->where('user_id', $user->id)->get()->keyBy('quest_id');
        $quests = DB::table('gamification_quests')->orderBy('quest_type')->orderBy('id')->get()->map(function ($q) use ($userQuests, $today, $weekStart) {
            $period = $q->quest_type === 'harian' ? $today : $weekStart;
            $uq = $userQuests->get($q->id);
            $active = $uq && $uq->period_date === $period;
            return [
                'id' => $q->id,
                'code' => $q->code,
                'title' => $q->title,
                'description' => $q->description,
                'type' => $q->quest_type,
                'target' => (int) $q->target_count,
                'progress' => $active ? (int) $uq->progress : 0,
                'completed' => $active ? (bool) $uq->completed : false,
                'claimed' => $active ? (bool) $uq->claimed : false,
                'xpReward' => (int) $q->xp_reward,
                'coinReward' => (int) $q->coin_reward,
            ];
        })->values();

        $redeemedIds = DB::table('user_rewards')->where('user_id', $user->id)->pluck('reward_id')->all();
        $rewards = DB::table('gamification_rewards')->orderBy('cost_coins')->get()->map(fn ($r) => [
            'id' => $r->id,
            'code' => $r->code,
            'name' => $r->name,
            'description' => $r->description,
            'icon' => $r->icon,
            'category' => $r->category,
            'costCoins' => (int) $r->cost_coins,
            'stock' => (int) $r->stock,
            'unlockTitle' => $r->unlock_title,
            'redeemed' => in_array($r->id, $redeemedIds, true),
        ])->values();

        $leaderboard = DB::table('gamification_profiles as gp')
            ->join('users as u', 'u.id', '=', 'gp.user_id')
            ->select('u.id', 'u.name', 'u.initials', 'u.organization', 'u.role', 'gp.xp', 'gp.coins', 'gp.level', 'gp.streak_days', 'gp.equipped_title')
            ->orderByDesc('gp.xp')
            ->orderByDesc('gp.streak_days')
            ->get()
            ->map(function ($row, $idx) use ($user) {
                $badgeCount = DB::table('user_badges')->where('user_id', $row->id)->count();
                return [
                    'rank' => $idx + 1,
                    'userId' => $row->id,
                    'name' => $row->name,
                    'initials' => $row->initials ?: 'PR',
                    'org' => $row->organization,
                    'title' => $row->equipped_title ?: self::levelInfo((int) $row->xp)['title'],
                    'xp' => (int) $row->xp,
                    'level' => (int) $row->level,
                    'streak' => (int) $row->streak_days,
                    'badges' => $badgeCount,
                    'isMe' => (int) $row->id === (int) $user->id,
                ];
            })->values();

        $logs = DB::table('gamification_xp_logs')
            ->where('user_id', $user->id)
            ->orderByDesc('id')
            ->limit(12)
            ->get()
            ->map(fn ($l) => [
                'xp' => (int) $l->xp_amount,
                'coins' => (int) $l->coin_amount,
                'source' => $l->source,
                'description' => $l->description,
                'time' => date('d M Y • H:i', strtotime($l->created_at)),
            ])->values();

        $myRank = $leaderboard->firstWhere('isMe', true)['rank'] ?? null;

        return [
            'profile' => array_merge([
                'xp' => (int) $profile->xp,
                'coins' => (int) $profile->coins,
                'streakDays' => (int) $profile->streak_days,
                'bestStreak' => (int) $profile->best_streak,
                'checkedInToday' => $profile->daily_checked_in_date === $today,
                'equippedTitle' => $profile->equipped_title ?: $lvlInfo['title'],
                'rank' => $myRank,
                'unlockedBadgesCount' => $badges->where('unlocked', true)->count(),
                'totalBadgesCount' => $badges->count(),
            ], $lvlInfo),
            'badges' => $badges,
            'quests' => $quests,
            'rewards' => $rewards,
            'leaderboard' => $leaderboard,
            'recentLogs' => $logs,
        ];
    }
}
