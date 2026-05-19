<?php
namespace App\Services;

use App\Models\GuildTreasury;
use App\Models\Quest;
use App\Models\QuestAssignment;
use App\Models\QuestSummary;
use App\Models\User;
use App\Models\XpTransaction;

class XpService
{
    const BASE_XP = ['E' => 50, 'D' => 100, 'C' => 200, 'B' => 400, 'A' => 800, 'S' => 1500];
    const XP_PER_LEVEL = 1000;

    public function calculate(QuestAssignment $assignment, ?QuestSummary $summary = null, bool $isParty = false): int
    {
        $quest = $assignment->quest;
        $user  = $assignment->user;
        $base  = self::BASE_XP[$quest->rank];
        $multi = 1.0;

        if ($summary) {
            $multi += min(0.5, $this->sensorBonus($summary, $quest));
        }

        $multi += min(0.25, $user->streak_current / 100);

        if ($isParty) $multi += 0.10;

        if ($quest->deadline && now()->isAfter($quest->deadline)) $multi -= 0.10;

        return max(1, (int) round($base * $multi));
    }

    private function sensorBonus(QuestSummary $summary, Quest $quest): float
    {
        return match($quest->category?->stat_rewarded) {
            'STR' => $summary->total_distance_m > 0 ? min(0.5, $summary->total_distance_m / 10000) : 0,
            'INT', 'DEX' => $summary->focus_time_s > 0 ? min(0.5, $summary->focus_time_s / 3600) : 0,
            default => 0,
        };
    }

    public function award(User $user, int $amount, string $source, ?int $referenceId = null, ?string $note = null): void
    {
        XpTransaction::create(['user_id' => $user->id, 'amount' => $amount, 'source' => $source, 'reference_id' => $referenceId, 'note' => $note]);
        $user->increment('xp_total', $amount);
        $user->increment('xp_current', $amount);
        $this->checkLevelUp($user);
        $this->updateStat($user, $source, $amount);
    }

    private function checkLevelUp(User $user): void
    {
        $user->refresh();
        $needed = $user->level * self::XP_PER_LEVEL;
        while ($user->xp_current >= $needed) {
            $user->xp_current -= $needed;
            $user->level += 1;
            $needed = $user->level * self::XP_PER_LEVEL;
        }
        $user->save();
    }

    private function updateStat(User $user, string $source, int $amount): void
    {
        if (!str_starts_with($source, 'quest_')) return;
        $stat = strtoupper(substr($source, 6));
        $valid = ['STR','INT','DEX','WIS','CHA','VIT'];
        if (in_array($stat, $valid) && $user->stats) {
            $user->stats->increment($stat, max(1, (int)($amount / 100)));
        }
    }

    public function awardBoardSplit(QuestAssignment $takerAssignment, int $totalXp): void
    {
        $taker    = $takerAssignment->user;
        $quest    = $takerAssignment->quest;
        $takerXp  = (int) round($totalXp * 0.95);
        $posterXp = (int) round($totalXp * 0.02);
        $treasury = $totalXp - $takerXp - $posterXp;

        $stat = $quest->category?->stat_rewarded ?? 'VIT';
        $this->award($taker, $takerXp, "quest_{$stat}", $takerAssignment->id);
        $takerAssignment->update(['xp_awarded' => $takerXp]);

        $posterAssignment = $quest->assignments()->where('role', 'creator')->first();
        if ($posterAssignment) {
            $this->award($posterAssignment->user, $posterXp, 'quest_board_poster', $takerAssignment->id);
        }

        GuildTreasury::create(['quest_assignment_id' => $takerAssignment->id, 'xp_amount' => $treasury]);
    }
}
