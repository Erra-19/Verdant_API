<?php

use App\Jobs\PurgeIpLogs;
use App\Jobs\PurgeProofMedia;
use App\Models\QuestAssignment;
use App\Models\User;
use App\Services\XpService;
use Illuminate\Support\Facades\Schedule;

// Reset streak for users who missed yesterday
Schedule::call(function () {
    User::whereNotNull('last_active_date')
        ->where('streak_current', '>', 0)
        ->where('last_active_date', '<', now()->subDay()->toDateString())
        ->each(fn(User $user) => $user->update(['streak_current' => 0]));
})->dailyAt('00:05')->name('streak:reset')->withoutOverlapping();

// Fallback: auto-approve submissions older than 48h with no poster action
Schedule::call(function () {
    QuestAssignment::where('status', 'submitted')
        ->where('role', 'taker')
        ->where('submitted_at', '<=', now()->subHours(48))
        ->each(function (QuestAssignment $assignment) {
            $xpService = app(XpService::class);
            $xp = $xpService->calculate($assignment);
            $xpService->awardBoardSplit($assignment, $xp);
            $assignment->update(['status' => 'approved', 'approved_at' => now()]);
            $assignment->quest->update(['status' => 'completed']);
        });
})->hourly()->name('board:auto-approve')->withoutOverlapping();

// Purge proof media older than 30 days
Schedule::job(new PurgeProofMedia)->dailyAt('03:00')->name('purge:proof-media')->withoutOverlapping();

// Purge hashed IP logs older than 30 days
Schedule::job(new PurgeIpLogs)->dailyAt('03:30')->name('purge:ip-logs')->withoutOverlapping();
