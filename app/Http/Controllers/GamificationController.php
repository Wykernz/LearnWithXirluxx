<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Achievement;
use App\Models\User;
use App\Models\UserAchievement;
use App\Models\UserXp;
use App\Services\Gamification\DailyMissionService;
use App\Services\Gamification\XpService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class GamificationController extends Controller
{
    public function __construct(
        private readonly XpService $xpService,
        private readonly DailyMissionService $dailyMissionService,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user()->loadMissing('streak');

        $achievements = Achievement::query()
            ->where('is_published', true)
            ->orderBy('sort_order')
            ->get();

        $unlockedById = UserAchievement::query()
            ->where('user_id', $user->id)
            ->get()
            ->keyBy('achievement_id');

        $todayMissions = $this->dailyMissionService->getOrCreateTodayMissions($user);
        $levelProgress = $this->xpService->levelProgress($user->total_xp);

        $recentXp = UserXp::query()
            ->where('user_id', $user->id)
            ->orderByDesc('awarded_at')
            ->limit(10)
            ->get();

        $leaderboard = User::query()
            ->where('leaderboard_opt_in', true)
            ->orderByDesc('total_xp')
            ->orderBy('id')
            ->limit(10)
            ->get(['id', 'name', 'total_xp', 'current_level']);

        return view('achievements.index', [
            'user' => $user,
            'achievements' => $achievements,
            'unlockedById' => $unlockedById,
            'todayMissions' => $todayMissions,
            'levelProgress' => $levelProgress,
            'recentXp' => $recentXp,
            'leaderboard' => $leaderboard,
        ]);
    }
}
