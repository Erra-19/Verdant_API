<?php
namespace App\Jobs;

use App\Models\QuestAssignment;
use App\Services\XpService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class DistributeQuestXp implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public QuestAssignment $assignment,
        public bool $isBoardQuest = false,
    ) {}

    public function handle(XpService $xpService): void
    {
        $this->assignment->refresh();

        // Skip if already processed
        if ($this->assignment->xp_awarded > 0) return;

        $xp = $xpService->calculate($this->assignment, $this->assignment->summary);

        if ($this->isBoardQuest) {
            $xpService->awardBoardSplit($this->assignment, $xp);
        } else {
            $stat = $this->assignment->quest->category?->stat_rewarded ?? 'VIT';
            $xpService->award(
                $this->assignment->user,
                $xp,
                "quest_{$stat}",
                $this->assignment->id,
                "Completed: {$this->assignment->quest->title}"
            );
            $this->assignment->update(['xp_awarded' => $xp]);
        }
    }
}
