<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Achievement;
use App\Services\XpService;
use Illuminate\Http\Request;

class CharacterController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user()->load(['characterClass', 'stats', 'achievements']);
        return response()->json([
            'success' => true,
            'data' => [
                'user'         => $user,
                'xp_to_next'   => ($user->level * XpService::XP_PER_LEVEL) - $user->xp_current,
                'xp_needed'    => $user->level * XpService::XP_PER_LEVEL,
            ],
        ]);
    }

    public function stats(Request $request)
    {
        return response()->json(['success' => true, 'data' => $request->user()->stats]);
    }

    public function achievements(Request $request)
    {
        $user    = $request->user();
        $earned  = $user->achievements()->withPivot('earned_at')->get();
        $earnedIds = $earned->pluck('id');
        $locked  = Achievement::whereNotIn('id', $earnedIds)->get()->map(fn($a) => [
            'id'              => $a->id,
            'name'            => $a->name,
            'description'     => $a->description,
            'icon_url'        => $a->icon_url,
            'condition_type'  => $a->condition_type,
            'earned'          => false,
        ]);

        return response()->json([
            'success' => true,
            'data'    => [
                'earned' => $earned,
                'locked' => $locked,
            ],
        ]);
    }

    public function xpHistory(Request $request)
    {
        $transactions = $request->user()->xpTransactions()->latest('created_at')->paginate(20);
        return response()->json(['success' => true, 'data' => $transactions]);
    }

    public function streak(Request $request)
    {
        $user = $request->user();
        return response()->json([
            'success' => true,
            'data'    => [
                'current'         => $user->streak_current,
                'best'            => $user->streak_best,
                'last_active_date'=> $user->last_active_date,
            ],
        ]);
    }
}
