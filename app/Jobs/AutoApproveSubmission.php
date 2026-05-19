<?php
namespace App\Jobs;

use App\Models\QuestAssignment;
use App\Services\XpService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class AutoApproveSubmission implements ShouldQueue
{
    use Queueable;

    public function __construct(public QuestAssignment $assignment) {}

    public function handle(XpService $xpService): void
    {
        $this->assignment->refresh();
        if ($this->assignment->status !== 'submitted') return;

        $xp = $xpService->calculate($this->assignment);
        $xpService->awardBoardSplit($this->assignment, $xp);

        $this->assignment->update(['status' => 'approved', 'approved_at' => now()]);
        $this->assignment->quest->update(['status' => 'completed']);
    }
}
