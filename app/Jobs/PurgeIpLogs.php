<?php
namespace App\Jobs;

use App\Models\IpLog;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class PurgeIpLogs implements ShouldQueue
{
    use Queueable;

    public function handle(): void
    {
        IpLog::where('created_at', '<=', now()->subDays(30))->delete();
    }
}
