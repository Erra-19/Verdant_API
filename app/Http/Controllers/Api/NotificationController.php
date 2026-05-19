<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Quest;
use App\Models\QuestNotification;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function feed(Request $request)
    {
        $user = $request->user();

        $notifications = QuestNotification::where('user_id', $user->id)
            ->latest()
            ->take(5)
            ->get();

        $news = Quest::where('type', 'public')
            ->where('board_type', 'news')
            ->latest()
            ->take(3)
            ->get(['id', 'title', 'created_at']);

        $quests = Quest::where('type', 'public')
            ->where('board_type', 'quest')
            ->where('status', 'draft')
            ->where('creator_id', '!=', $user->id)
            ->latest()
            ->take(3)
            ->get(['id', 'title', 'rank', 'created_at']);

        $unreadCount = QuestNotification::where('user_id', $user->id)
            ->whereNull('read_at')
            ->count();

        return response()->json(['success' => true, 'data' => [
            'notifications' => $notifications,
            'news'          => $news,
            'quests'        => $quests,
            'unread_count'  => $unreadCount,
        ]]);
    }

    public function markRead(Request $request)
    {
        QuestNotification::where('user_id', $request->user()->id)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);
        return response()->json(['success' => true]);
    }

    public function unreadCount(Request $request)
    {
        $count = QuestNotification::where('user_id', $request->user()->id)
            ->whereNull('read_at')
            ->count();
        return response()->json(['success' => true, 'data' => ['count' => $count]]);
    }
}
