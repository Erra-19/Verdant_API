<?php
namespace App\Jobs;

use App\Models\QuestProof;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Storage;

class PurgeProofMedia implements ShouldQueue
{
    use Queueable;

    public function handle(): void
    {
        QuestProof::whereNotNull('file_url')
            ->where('created_at', '<=', now()->subDays(30))
            ->whereNull('deleted_at')
            ->each(function (QuestProof $proof) {
                Storage::disk('local')->delete($proof->file_url);
                $proof->update(['file_url' => null, 'deleted_at' => now()]);
            });
    }
}
