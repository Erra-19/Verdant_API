<?php
namespace App\Services;

use App\Models\User;
use Carbon\Carbon;

class StreakService
{
    public function update(User $user): void
    {
        $today      = Carbon::today();
        $lastActive = $user->last_active_date;

        if (!$lastActive) {
            $user->streak_current = 1;
        } elseif ($lastActive->isToday()) {
            return;
        } elseif ($lastActive->isYesterday()) {
            $user->streak_current += 1;
        } else {
            $user->streak_current = 1;
        }

        if ($user->streak_current > $user->streak_best) {
            $user->streak_best = $user->streak_current;
        }

        $user->last_active_date = $today;
        $user->save();
    }

    public function reset(User $user): void
    {
        $user->streak_current = 0;
        $user->save();
    }
}
