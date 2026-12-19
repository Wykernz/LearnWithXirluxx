<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\UserAchievement;
use App\Models\UserXp;
use App\Services\Gamification\DailyMissionService;
use App\Services\Gamification\XpService;
use App\Services\Learning\RoadmapService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private readonly RoadmapService $roadmaps,
        private readonly XpService $xpService,
        private readonly DailyMissionService $dailyMissionService,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user()->loadMissing(['role', 'streak']);
        $activePath = $user->activeLearningPath();
        $roadmap = $activePath ? $this->roadmaps->getRoadmapForUser($user, $activePath) : null;

        $levelProgress = $this->xpService->levelProgress($user->total_xp);
        $weeklyActivity = $this->xpService->weeklyActivity($user);
        $todayMissions = $this->dailyMissionService->getOrCreateTodayMissions($user);

        $recentAchievements = UserAchievement::query()
            ->where('user_id', $user->id)
            ->with('achievement')
            ->orderByDesc('unlocked_at')
            ->limit(4)
            ->get();

        $tz = $user->timezone ?: 'UTC';
        $localNow = Carbon::now($tz);
        $monthStartUtc = $localNow->copy()->startOfMonth()->utc();

        $activeDaysInMonth = UserXp::query()
            ->where('user_id', $user->id)
            ->where('awarded_at', '>=', $monthStartUtc)
            ->get(['awarded_at'])
            ->map(fn (UserXp $entry): int => (int) $entry->awarded_at->copy()->setTimezone($tz)->day)
            ->unique()
            ->values()
            ->all();

        return view('dashboard.index', [
            'user' => $user,
            'activePath' => $activePath,
            'roadmap' => $roadmap,
            'levelProgress' => $levelProgress,
            'weeklyActivity' => $weeklyActivity,
            'todayMissions' => $todayMissions,
            'recentAchievements' => $recentAchievements,
            'calendarNow' => $localNow,
            'activeDaysInMonth' => $activeDaysInMonth,
        ]);
    }
}
